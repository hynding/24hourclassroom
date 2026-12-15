<?php

namespace App\Http\Controllers\Api;

use App\Enums\GradeLevel;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ClassroomAssignment;
use App\Models\User;
use App\Support\Classrooms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Classes (App\Support\Classrooms). The owner manages a class; a student
 * joins with its code and sees only the class's name, grade and teacher,
 * never the roster.
 */
class ClassroomController extends Controller
{
    /** The caller's classes: the ones they teach, or the ones they joined. */
    public function index(Request $request): JsonResponse
    {
        $me = $request->user();

        if ($me->role->authors()) {
            $rows = Classroom::where('user_id', $me->id)
                ->withCount(['students' => fn ($q) => $q->whereNull('deactivated_at'), 'classAssignments'])
                ->orderBy('name')->orderBy('id')
                ->get()
                ->map(fn (Classroom $c) => [
                    ...$this->summary($c),
                    'join_code' => $c->join_code,
                    'join_open' => $c->join_open,
                    'student_count' => $c->students_count,
                    'assignment_count' => $c->class_assignments_count,
                ]);

            return response()->json(['data' => $rows->values()]);
        }

        if ($me->role->joinsClasses()) {
            $rows = $me->belongsToMany(Classroom::class, 'classroom_students')->withPivot('created_at')
                ->whereHas('teacher', fn ($q) => $q->whereNull('deactivated_at'))
                ->with('teacher')
                ->orderBy('classrooms.name')
                ->get()
                ->map(fn (Classroom $c) => [
                    ...$this->summary($c),
                    'teacher' => ['id' => $c->teacher->id, 'name' => $c->teacher->name],
                    'joined_at' => $c->pivot->created_at,
                ]);

            return response()->json(['data' => $rows->values()]);
        }

        return response()->json(['data' => []]);
    }

    public function store(Request $request): JsonResponse
    {
        $me = $request->user();
        abort_unless($me->role->authors(), 403);
        $data = $this->validated($request);
        if (Classroom::where('user_id', $me->id)->count() >= Classrooms::MAX_CLASSES) {
            throw ValidationException::withMessages(['name' => [sprintf('You can have at most %d classes. Delete one you no longer use.', Classrooms::MAX_CLASSES)]]);
        }

        $classroom = new Classroom($data);
        $classroom->user_id = $me->id;
        $classroom->join_code = Classroom::newJoinCode();
        $classroom->save();

        return response()->json($this->detail($classroom->refresh()), 201);
    }

    public function show(Request $request, Classroom $classroom): JsonResponse
    {
        Classrooms::assertOwner($request->user(), $classroom);

        return response()->json($this->detail($classroom));
    }

    public function update(Request $request, Classroom $classroom): JsonResponse
    {
        Classrooms::assertOwner($request->user(), $classroom);
        $data = $this->validated($request, partial: true);
        $classroom->update($data);

        return response()->json($this->detail($classroom));
    }

    public function destroy(Request $request, Classroom $classroom): Response
    {
        Classrooms::assertOwner($request->user(), $classroom);
        Classrooms::delete($classroom);

        return response()->noContent();
    }

    /** A fresh code; the old one stops working at once. Members stay. */
    public function rotateCode(Request $request, Classroom $classroom): JsonResponse
    {
        Classrooms::assertOwner($request->user(), $classroom);
        $classroom->join_code = Classroom::newJoinCode();
        $classroom->save();

        return response()->json(['join_code' => $classroom->join_code]);
    }

    /**
     * A student joins with a code. Every miss is the same 404: an unknown
     * code, a closed class, an inactive teacher, or a caller who is not a
     * student, so codes cannot be probed.
     */
    public function join(Request $request): JsonResponse
    {
        $me = $request->user();
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $classroom = Classroom::where('join_code', Classrooms::normalizeCode($data['code']))->first();

        abort_unless(
            $me->role->joinsClasses()
                && $classroom !== null
                && $classroom->join_open
                && $classroom->teacher->isActive()
                && $classroom->teacher->role->authors(),
            404,
        );

        $member = $classroom->students()->whereKey($me->id)->exists();
        if (! $member && $classroom->students()->count() >= Classrooms::MAX_STUDENTS) {
            throw ValidationException::withMessages(['code' => ['This class is full. Ask your teacher.']]);
        }
        $joined = Classrooms::join($me, $classroom);

        return response()->json([
            ...$this->summary($classroom),
            'teacher' => ['id' => $classroom->teacher->id, 'name' => $classroom->teacher->name],
            'joined' => $joined,
        ]);
    }

    /** A student leaves a class they are in. */
    public function leave(Request $request, Classroom $classroom): Response
    {
        $me = $request->user();
        abort_unless($classroom->students()->whereKey($me->id)->exists(), 404);
        Classrooms::removeStudent($classroom, $me);

        return response()->noContent();
    }

    /** The owner takes a student off the roster. Their connection stays. */
    public function removeStudent(Request $request, Classroom $classroom, User $user): Response
    {
        Classrooms::assertOwner($request->user(), $classroom);
        abort_unless($classroom->students()->whereKey($user->id)->exists(), 404);
        Classrooms::removeStudent($classroom, $user);

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:100', 'regex:/\S/'],
            'grade_level' => ['sometimes', 'nullable', Rule::enum(GradeLevel::class)],
            'join_open' => ['sometimes', 'boolean'],
            // The look the class's students see until they pick their own.
            'look' => ['sometimes', 'nullable', Rule::enum(\App\Enums\Palette::class)],
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(Classroom $c): array
    {
        return ['id' => $c->id, 'name' => $c->name, 'grade_level' => $c->grade_level, 'look' => $c->look?->value];
    }

    /** The owner's view: code, roster and assignments. @return array<string, mixed> */
    private function detail(Classroom $c): array
    {
        $roster = Classrooms::roster($c);
        $assignments = $c->classAssignments()
            ->with(['test' => fn ($q) => $q->withCount('questions'), 'course'])
            ->orderBy('id')
            ->get();
        $submitted = Classrooms::submittedCounts($assignments->pluck('test_id'), $roster->pluck('id'));

        return [
            ...$this->summary($c),
            'join_code' => $c->join_code,
            'join_open' => $c->join_open,
            'students' => $roster->map(fn (User $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'joined_at' => $s->pivot->created_at,
            ])->values(),
            'assignments' => $assignments->map(fn (ClassroomAssignment $a) => [
                'id' => $a->id,
                'test' => ['id' => $a->test->id, 'title' => $a->test->title, 'question_count' => $a->test->questions_count],
                'course' => $a->course ? ['id' => $a->course->id, 'title' => $a->course->title] : null,
                'due_at' => $a->due_at,
                'submitted_count' => $submitted[$a->test_id] ?? 0,
            ])->values(),
        ];
    }
}
