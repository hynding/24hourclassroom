<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ClassroomAssignment;
use App\Models\Course;
use App\Models\Test;
use App\Support\Classrooms;
use App\Support\CourseAccess;
use App\Support\Gradebook;
use App\Support\TestAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/** Tests assigned to a whole class (App\Support\Classrooms). Owner only. */
class ClassroomAssignmentController extends Controller
{
    /**
     * Assign one test (`test_id`, with an optional `due_at`) or every test in
     * a course (`course_id`, in course order, no due date: set those per
     * test afterwards). Only the teacher's own tests with questions.
     */
    public function store(Request $request, Classroom $classroom): JsonResponse
    {
        $me = $request->user();
        Classrooms::assertOwner($me, $classroom);
        $data = $request->validate([
            'test_id' => ['required_without:course_id', 'prohibits:course_id', 'integer'],
            'course_id' => ['required_without:test_id', 'integer'],
            'due_at' => ['nullable', 'date', 'prohibits:course_id'],
        ]);

        if (isset($data['test_id'])) {
            $test = Test::findOrFail($data['test_id']);
            TestAccess::assertAuthor($me, $test);
            if ($test->questions()->count() === 0) {
                throw ValidationException::withMessages(['test_id' => ['Add at least one question before assigning.']]);
            }
            if ($classroom->classAssignments()->where('test_id', $test->id)->exists()) {
                throw ValidationException::withMessages(['test_id' => ['This class already has this test.']]);
            }
            $result = Classrooms::assign($classroom, collect([$test]), null, $data['due_at'] ?? null);
        } else {
            $course = Course::findOrFail($data['course_id']);
            CourseAccess::assertAuthor($me, $course);
            $tests = $course->items()->whereNotNull('test_id')->orderBy('position')
                ->with(['test' => fn ($q) => $q->withCount('questions')])
                ->get()
                ->pluck('test')
                ->filter(fn (?Test $t) => $t !== null && $t->user_id === $me->id && $t->questions_count > 0)
                ->unique('id')
                ->values();
            if ($tests->isEmpty()) {
                throw ValidationException::withMessages(['course_id' => ['This course has no tests with questions to assign.']]);
            }
            $result = Classrooms::assign($classroom, $tests, $course, null);
        }

        return response()->json($result, 201);
    }

    /** A new due date for the class, and for every student's copy the class made. */
    public function update(Request $request, Classroom $classroom, ClassroomAssignment $classAssignment): Response
    {
        Classrooms::assertOwner($request->user(), $classroom);
        abort_unless($classAssignment->classroom_id === $classroom->id, 404);
        $data = $request->validate(['due_at' => ['present', 'nullable', 'date']]);
        Classrooms::setDue($classAssignment, $data['due_at']);

        return response()->noContent();
    }

    public function destroy(Request $request, Classroom $classroom, ClassroomAssignment $classAssignment): Response
    {
        Classrooms::assertOwner($request->user(), $classroom);
        abort_unless($classAssignment->classroom_id === $classroom->id, 404);
        Classrooms::unassign($classroom, collect([$classAssignment]));

        return response()->noContent();
    }

    /** Every test the class got through this course. */
    public function destroyCourse(Request $request, Classroom $classroom, Course $course): Response
    {
        Classrooms::assertOwner($request->user(), $classroom);
        $rows = $classroom->classAssignments()->where('course_id', $course->id)->get();
        abort_if($rows->isEmpty(), 404);
        Classrooms::unassign($classroom, $rows);

        return response()->noContent();
    }

    public function gradebook(Request $request, Classroom $classroom): JsonResponse
    {
        Classrooms::assertOwner($request->user(), $classroom);

        return response()->json(Gradebook::forClass($request->user(), $classroom));
    }
}
