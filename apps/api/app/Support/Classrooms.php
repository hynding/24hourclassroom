<?php

namespace App\Support;

use App\Enums\ConnectionStatus;
use App\Models\Assignment;
use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\ClassroomAssignment;
use App\Models\Connection;
use App\Models\Course;
use App\Models\Test;
use App\Models\User;
use App\Notifications\ClassJoined;
use App\Notifications\CourseAssigned;
use App\Notifications\TestAssigned;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every rule about classes. A class belongs to an author (Role::authors());
 * students (Role::joinsClasses()) join it with its code.
 *
 * Classes sit on top of what already exists rather than beside it:
 *
 * - Joining is consent from both sides (the teacher handed out the code, the
 *   student typed it), so it makes an ACCEPTED connection between student and
 *   teacher. Results, grading, the gradebook, guardians and Up next all key on
 *   that connection and keep working unchanged.
 * - A class assignment fans out to one ordinary `assignments` row per student,
 *   tagged with the class (`classroom_id`). A student who joins later gets the
 *   class's current assignments the same way. A test the student already had
 *   (assigned to them alone, or by another class) is left as it is.
 * - Taking work away never destroys work: removing a class assignment, a
 *   student or the whole class deletes only that class's assignments nobody
 *   has started, and an assignment another of the teacher's classes still
 *   gives the student moves to that class instead.
 */
final class Classrooms
{
    public const MAX_CLASSES = 100;

    public const MAX_STUDENTS = 300;

    public static function owns(User $user, Classroom $classroom): bool
    {
        return $user->role->authors() && $classroom->user_id === $user->id;
    }

    /** 404, never 403: a class id is not an oracle. */
    public static function assertOwner(User $user, Classroom $classroom): void
    {
        abort_unless(self::owns($user, $classroom), 404);
    }

    /** The class's active students, by name. @return Collection<int, User> */
    public static function roster(Classroom $classroom): Collection
    {
        return $classroom->students()->whereNull('deactivated_at')->orderBy('name')->orderBy('users.id')->get();
    }

    /** A typed code as stored: case and spaces or dashes do not matter. */
    public static function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/[\s-]+/', '', $code) ?? '');
    }

    /**
     * Put the student in the class: connect them with the teacher and give
     * them the class's assignments. Idempotent; returns whether they were new.
     */
    public static function join(User $student, Classroom $classroom): bool
    {
        $joined = DB::transaction(function () use ($student, $classroom) {
            if ($classroom->students()->whereKey($student->id)->exists()) {
                return false;
            }
            $classroom->students()->attach($student->id);
            self::connect($classroom->teacher, $student);
            self::give($classroom, $classroom->classAssignments()->orderBy('id')->get(), collect([$student]));

            return true;
        });

        if ($joined) {
            $classroom->teacher->notify(new ClassJoined($classroom, $student));
        }

        return $joined;
    }

    /** An accepted connection, whatever was there before (nothing, or a pending request either way). */
    private static function connect(User $teacher, User $student): void
    {
        $key = Connection::pairKey($teacher->id, $student->id);
        $row = Connection::where('pair_key', $key)->first();
        if ($row === null) {
            try {
                Connection::create([
                    'requester_id' => $student->id,
                    'addressee_id' => $teacher->id,
                    'status' => ConnectionStatus::Accepted,
                    'pair_key' => $key,
                ]);

                return;
            } catch (QueryException) {
                // A request raced in from the other side: accept it below.
                $row = Connection::where('pair_key', $key)->firstOrFail();
            }
        }
        if ($row->status !== ConnectionStatus::Accepted) {
            $row->update(['status' => ConnectionStatus::Accepted]);
        }
    }

    /**
     * Assign tests to the whole class. Tests already assigned to the class
     * are left alone (their due date changes through setDue), so assigning a
     * course again picks up only the tests added to it since.
     *
     * @param  Collection<int, Test>  $tests  the teacher's own, in order
     * @return array{tests: int, students: int}
     */
    public static function assign(Classroom $classroom, Collection $tests, ?Course $course, ?string $dueAt): array
    {
        $taken = $classroom->classAssignments()->pluck('test_id')->all();
        $tests = $tests->reject(fn (Test $t) => in_array($t->id, $taken, true))->values();
        if ($tests->isEmpty()) {
            return ['tests' => 0, 'students' => 0];
        }

        $roster = self::roster($classroom);
        $made = DB::transaction(function () use ($classroom, $tests, $course, $dueAt, $roster) {
            $rows = $tests->map(fn (Test $t) => ClassroomAssignment::create([
                'classroom_id' => $classroom->id,
                'test_id' => $t->id,
                'course_id' => $course?->id,
                'due_at' => $dueAt,
            ]));

            return self::give($classroom, $rows, $roster);
        });

        // One notice per new assignment for a single test, as assigning one
        // student does; one notice per student for a course, which can hold
        // forty tests.
        $students = $made->groupBy('student_id');
        if ($course !== null) {
            foreach ($roster as $student) {
                $count = $students->get($student->id)?->count() ?? 0;
                if ($count > 0) {
                    $student->notify(new CourseAssigned($classroom, $course, $count));
                }
            }
        } else {
            Assignment::whereIn('id', $made->pluck('id'))->with(['test', 'teacher', 'student'])->get()
                ->each(fn (Assignment $a) => $a->student->notify(new TestAssigned($a)));
        }

        return ['tests' => $tests->count(), 'students' => $students->count()];
    }

    /**
     * Fan class assignments out to students, skipping any test a student
     * already has. Bulk, because a course is ~40 tests and a class can be
     * hundreds of students.
     *
     * @param  Collection<int, ClassroomAssignment>  $classAssignments
     * @param  Collection<int, User>  $students
     * @return Collection<int, Assignment> the rows created
     */
    private static function give(Classroom $classroom, Collection $classAssignments, Collection $students): Collection
    {
        $students = $students->filter(fn (User $s) => $s->isActive() && $s->role->joinsClasses());
        if ($classAssignments->isEmpty() || $students->isEmpty()) {
            return collect();
        }

        $testIds = $classAssignments->pluck('test_id');
        $studentIds = $students->pluck('id');
        $have = Assignment::whereIn('test_id', $testIds)->whereIn('student_id', $studentIds)
            ->get(['test_id', 'student_id'])
            ->map(fn (Assignment $a) => $a->test_id.'-'.$a->student_id)
            ->flip();

        $now = now();
        $insert = [];
        foreach ($classAssignments as $ca) {
            foreach ($studentIds as $sid) {
                if (! $have->has($ca->test_id.'-'.$sid)) {
                    $insert[] = [
                        'test_id' => $ca->test_id,
                        'student_id' => $sid,
                        'teacher_id' => $classroom->user_id,
                        'classroom_id' => $classroom->id,
                        'due_at' => $ca->due_at,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }
        foreach (array_chunk($insert, 500) as $chunk) {
            Assignment::insert($chunk);
        }
        if ($insert === []) {
            return collect();
        }

        return Assignment::where('classroom_id', $classroom->id)
            ->whereIn('test_id', $testIds)->whereIn('student_id', $studentIds)
            ->where('created_at', '>=', $now)
            ->get();
    }

    /** A new due date for a class assignment and every student's copy the class made. */
    public static function setDue(ClassroomAssignment $ca, ?string $dueAt): void
    {
        DB::transaction(function () use ($ca, $dueAt) {
            $ca->update(['due_at' => $dueAt]);
            Assignment::where('classroom_id', $ca->classroom_id)->where('test_id', $ca->test_id)
                ->update(['due_at' => $ca->due_at]);
        });
    }

    /** @param  Collection<int, ClassroomAssignment>  $classAssignments */
    public static function unassign(Classroom $classroom, Collection $classAssignments): void
    {
        if ($classAssignments->isEmpty()) {
            return;
        }
        DB::transaction(function () use ($classroom, $classAssignments) {
            ClassroomAssignment::whereIn('id', $classAssignments->pluck('id'))->delete();
            self::release($classroom, Assignment::where('classroom_id', $classroom->id)
                ->whereIn('test_id', $classAssignments->pluck('test_id')));
        });
    }

    public static function removeStudent(Classroom $classroom, User $student): void
    {
        DB::transaction(function () use ($classroom, $student) {
            $classroom->students()->detach($student->id);
            self::release($classroom, Assignment::where('classroom_id', $classroom->id)->where('student_id', $student->id));
        });
    }

    public static function delete(Classroom $classroom): void
    {
        DB::transaction(function () use ($classroom) {
            $classroom->classAssignments()->delete();
            $classroom->students()->detach();
            self::release($classroom, Assignment::where('classroom_id', $classroom->id));
            // Assignments with work keep their rows; the FK clears their class.
            $classroom->delete();
        });
    }

    /**
     * Disconnecting a teacher and a student takes the student out of that
     * teacher's classes: a class roster is a set of connections.
     */
    public static function disconnected(User $a, User $b): void
    {
        foreach ([[$a, $b], [$b, $a]] as [$teacher, $student]) {
            Classroom::where('user_id', $teacher->id)
                ->whereHas('students', fn ($q) => $q->whereKey($student->id))
                ->get()
                ->each(fn (Classroom $c) => self::removeStudent($c, $student));
        }
    }

    /**
     * The class no longer gives these assignments. Each one nobody has
     * started moves to another of the teacher's classes that still gives the
     * student that test, or is deleted. Started ones stay as they are.
     *
     * @param  Builder<Assignment>  $query
     */
    private static function release(Classroom $classroom, Builder $query): void
    {
        $rows = $query->whereDoesntHave('attempts')->get(['id', 'test_id', 'student_id']);
        if ($rows->isEmpty()) {
            return;
        }

        $others = ClassroomAssignment::whereIn('test_id', $rows->pluck('test_id')->unique())
            ->where('classroom_id', '!=', $classroom->id)
            ->whereHas('classroom', fn ($q) => $q->where('user_id', $classroom->user_id))
            ->get(['classroom_id', 'test_id']);
        $members = $others->isEmpty() ? collect() : DB::table('classroom_students')
            ->whereIn('classroom_id', $others->pluck('classroom_id')->unique())
            ->whereIn('user_id', $rows->pluck('student_id')->unique())
            ->get(['classroom_id', 'user_id'])
            ->map(fn ($m) => $m->classroom_id.'-'.$m->user_id)
            ->flip();

        $delete = [];
        foreach ($rows as $row) {
            $home = $others->first(fn (ClassroomAssignment $o) => $o->test_id === $row->test_id
                && $members->has($o->classroom_id.'-'.$row->student_id));
            if ($home !== null) {
                Assignment::whereKey($row->id)->update(['classroom_id' => $home->classroom_id]);
            } else {
                $delete[] = $row->id;
            }
        }
        foreach (array_chunk($delete, 500) as $chunk) {
            Assignment::whereIn('id', $chunk)->delete();
        }
    }

    /**
     * How many of the class's active students have submitted each test.
     *
     * @param  Collection<int, int>  $testIds
     * @param  Collection<int, int>  $studentIds
     * @return array<int, int> test id => students submitted
     */
    public static function submittedCounts(Collection $testIds, Collection $studentIds): array
    {
        if ($testIds->isEmpty() || $studentIds->isEmpty()) {
            return [];
        }

        return Attempt::whereIn('test_id', $testIds)->whereIn('student_id', $studentIds)
            ->whereNotNull('submitted_at')->whereNotNull('assignment_id')
            ->groupBy('test_id')
            ->selectRaw('test_id, COUNT(DISTINCT student_id) as n')
            ->pluck('n', 'test_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }
}
