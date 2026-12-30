<?php

use App\Enums\Role;
use App\Models\Assignment;
use App\Models\Attempt;
use App\Models\Classroom;
use App\Models\Connection;
use App\Models\Test;
use App\Models\User;
use App\Notifications\ClassJoined;
use App\Notifications\CourseAssigned;
use App\Notifications\TestAssigned;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:3333');
});

function aClass(User $teacher, array $attrs = []): Classroom
{
    $c = new Classroom(['name' => 'Period 3', ...$attrs]);
    $c->user_id = $teacher->id;
    $c->join_code = Classroom::newJoinCode();
    $c->save();

    return $c;
}

function joinAs(User $student, Classroom $c): void
{
    test()->actingAs($student)->postJson('/api/classes/join', ['code' => $c->join_code])->assertOk();
}

function startedOn(Assignment $a): Attempt
{
    return Attempt::create(['test_id' => $a->test_id, 'student_id' => $a->student_id, 'assignment_id' => $a->id, 'started_at' => now()]);
}

function assignmentOf(Test $test, User $student): ?Assignment
{
    return Assignment::where('test_id', $test->id)->where('student_id', $student->id)->first();
}

test('a teacher makes a class and lists it with its code and counts', function () {
    $teacher = aTeacher();

    $res = $this->actingAs($teacher)->postJson('/api/classes', ['name' => 'Period 3 Biology', 'grade_level' => '9-12'])
        ->assertCreated()
        ->assertJsonPath('name', 'Period 3 Biology')
        ->assertJsonPath('grade_level', '9-12')
        ->assertJsonPath('join_open', true)
        ->assertJsonPath('students', [])
        ->assertJsonPath('assignments', []);
    expect($res->json('join_code'))->toMatch('/^[A-HJ-NP-Z2-9]{8}$/');

    $this->actingAs($teacher)->getJson('/api/classes')->assertOk()
        ->assertJsonPath('data.0.name', 'Period 3 Biology')
        ->assertJsonPath('data.0.student_count', 0)
        ->assertJsonPath('data.0.join_code', $res->json('join_code'));
});

test('only authors make classes, and only students join them', function () {
    foreach (Role::cases() as $role) {
        $user = User::factory()->create(['role' => $role->value]);
        $res = $this->actingAs($user)->postJson('/api/classes', ['name' => 'X']);
        $role->authors() ? $res->assertCreated() : $res->assertForbidden();
    }

    $open = aClass(aTeacher());
    foreach (Role::cases() as $role) {
        $user = User::factory()->create(['role' => $role->value]);
        $res = $this->actingAs($user)->postJson('/api/classes/join', ['code' => $open->join_code]);
        $role->joinsClasses() ? $res->assertOk() : $res->assertNotFound();
    }
});

test('a tutor teaches classes like a teacher', function () {
    $tutor = User::factory()->create(['role' => 'tutor']);
    $class = aClass($tutor);
    $student = aStudent();
    joinAs($student, $class);

    $this->actingAs($tutor)->getJson("/api/classes/{$class->id}")->assertOk()->assertJsonPath('students.0.id', $student->id);
});

test('joining connects the student and gives them the class\'s current work; the teacher hears of it', function () {
    Notification::fake();
    $teacher = aTeacher();
    $class = aClass($teacher, ['grade_level' => 'grade-3']);
    $quiz = aTestWithQuestions($teacher);
    $ada = aStudent(['name' => 'Ada']);
    joinAs($ada, $class);
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id, 'due_at' => '2026-12-20'])
        ->assertCreated()->assertJson(['tests' => 1, 'students' => 1]);

    // Bo joins later, typing the code in lower case with a space.
    $bo = aStudent(['name' => 'Bo']);
    $typed = strtolower(substr($class->join_code, 0, 4).' '.substr($class->join_code, 4));
    $this->actingAs($bo)->postJson('/api/classes/join', ['code' => $typed])->assertOk()
        ->assertJsonPath('name', 'Period 3')
        ->assertJsonPath('grade_level', 'grade-3')
        ->assertJsonPath('teacher.name', $teacher->name)
        ->assertJsonPath('joined', true)
        ->assertJsonMissingPath('join_code')
        ->assertJsonMissingPath('students');

    expect(Connection::acceptedBetween($teacher, $bo))->toBeTrue();
    $a = assignmentOf($quiz, $bo);
    expect($a)->not->toBeNull()
        ->and($a->classroom_id)->toBe($class->id)
        ->and($a->teacher_id)->toBe($teacher->id)
        ->and($a->due_at->toDateString())->toBe('2026-12-20');
    Notification::assertSentTo($teacher, ClassJoined::class);
    // Joining sends no TestAssigned: the student just asked for the work.
    Notification::assertNotSentTo($bo, TestAssigned::class);

    // Up next and the results page see it through the ordinary routes.
    $this->actingAs($bo)->getJson('/api/assignments')->assertOk()->assertJsonPath('data.0.test.id', $quiz->id);
    $this->actingAs($teacher)->getJson("/api/tests/{$quiz->id}/assignments")->assertOk()->assertJsonCount(2, 'data');

    // Again: idempotent.
    $this->actingAs($bo)->postJson('/api/classes/join', ['code' => $class->join_code])->assertOk()->assertJsonPath('joined', false);
    expect(Assignment::where('student_id', $bo->id)->count())->toBe(1);
});

test('joining accepts a pending request either way and keeps work the student already had', function () {
    $teacher = aTeacher();
    $student = aStudent();
    Connection::create(['requester_id' => $teacher->id, 'addressee_id' => $student->id, 'status' => 'pending', 'pair_key' => Connection::pairKey($teacher->id, $student->id)]);
    $quiz = aTestWithQuestions($teacher);
    $own = Assignment::create(['test_id' => $quiz->id, 'student_id' => $student->id, 'teacher_id' => $teacher->id, 'due_at' => '2026-12-01']);
    $class = aClass($teacher);
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id, 'due_at' => '2026-12-30'])->assertCreated();

    joinAs($student, $class);

    expect(Connection::where('pair_key', Connection::pairKey($teacher->id, $student->id))->count())->toBe(1)
        ->and(Connection::acceptedBetween($teacher, $student))->toBeTrue();
    $own->refresh();
    expect(Assignment::where('student_id', $student->id)->count())->toBe(1)
        ->and($own->classroom_id)->toBeNull()
        ->and($own->due_at->toDateString())->toBe('2026-12-01');
});

test('every miss when joining is the same 404', function () {
    $teacher = aTeacher();
    $closed = aClass($teacher, ['join_open' => false]);
    $gone = aClass(aTeacher(['deactivated_at' => now()]));
    $student = aStudent();

    foreach (['ZZZZZZZZ', $closed->join_code, $gone->join_code] as $code) {
        $this->actingAs($student)->postJson('/api/classes/join', ['code' => $code])->assertNotFound();
    }
    expect(Connection::count())->toBe(0);
});

test('a rotated code stops working and members stay', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);
    $old = $class->join_code;
    $ada = aStudent();
    joinAs($ada, $class);

    $new = $this->actingAs($teacher)->putJson("/api/classes/{$class->id}/code")->assertOk()->json('join_code');
    expect($new)->not->toBe($old);
    $this->actingAs(aStudent())->postJson('/api/classes/join', ['code' => $old])->assertNotFound();
    $this->actingAs($teacher)->getJson("/api/classes/{$class->id}")->assertJsonCount(1, 'students');
});

test('a class is its owner\'s alone: everyone else gets 404', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);
    $student = aStudent();
    joinAs($student, $class);

    foreach ([aTeacher(), $student] as $other) {
        $this->actingAs($other)->getJson("/api/classes/{$class->id}")->assertNotFound();
        $this->actingAs($other)->putJson("/api/classes/{$class->id}", ['name' => 'Mine'])->assertNotFound();
        $this->actingAs($other)->putJson("/api/classes/{$class->id}/code")->assertNotFound();
        $this->actingAs($other)->getJson("/api/classes/{$class->id}/gradebook")->assertNotFound();
        $this->actingAs($other)->deleteJson("/api/classes/{$class->id}")->assertNotFound();
    }
    expect($class->fresh())->not->toBeNull();
});

test('a student sees their classes and teacher, never the roster or code', function () {
    $teacher = aTeacher(['name' => 'Ms K']);
    $class = aClass($teacher, ['grade_level' => '9-12']);
    $ada = aStudent();
    joinAs($ada, $class);
    joinAs(aStudent(), $class);

    $row = $this->actingAs($ada)->getJson('/api/classes')->assertOk()->assertJsonCount(1, 'data')->json('data.0');
    expect(array_keys($row))->toEqualCanonicalizing(['id', 'name', 'grade_level', 'look', 'teacher', 'joined_at'])
        ->and($row['teacher'])->toBe(['id' => $teacher->id, 'name' => 'Ms K']);
});

test('assigning a test notifies each student and refuses repeats, empty tests and other teachers\' tests', function () {
    Notification::fake();
    $teacher = aTeacher();
    $class = aClass($teacher);
    [$ada, $bo] = [aStudent(), aStudent()];
    joinAs($ada, $class);
    joinAs($bo, $class);
    $quiz = aTestWithQuestions($teacher);

    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id])->assertCreated();
    Notification::assertSentTo([$ada, $bo], TestAssigned::class);

    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id])->assertUnprocessable();
    $empty = Test::factory()->for($teacher, 'author')->create();
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $empty->id])->assertUnprocessable();
    $theirs = aTestWithQuestions(aTeacher());
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $theirs->id])->assertNotFound();
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id, 'course_id' => 1])->assertUnprocessable();
});

test('assigning a course gives its own tests in order with one notice per student, and again picks up only new tests', function () {
    Notification::fake();
    $teacher = aTeacher();
    $class = aClass($teacher);
    $ada = aStudent();
    joinAs($ada, $class);
    $w1 = aTestWithQuestions($teacher, 1, ['title' => 'Week 1']);
    $w2 = aTestWithQuestions($teacher, 1, ['title' => 'Week 2']);
    $blank = Test::factory()->for($teacher, 'author')->create();
    $course = aCourse($teacher, [$w2, $blank, $w1]);

    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['course_id' => $course->id])
        ->assertCreated()->assertJson(['tests' => 2, 'students' => 1]);
    Notification::assertSentToTimes($ada, CourseAssigned::class, 1);
    Notification::assertNotSentTo($ada, TestAssigned::class);

    $detail = $this->actingAs($teacher)->getJson("/api/classes/{$class->id}")->assertOk();
    expect(collect($detail->json('assignments'))->pluck('test.title')->all())->toBe(['Week 2', 'Week 1'])
        ->and($detail->json('assignments.0.course.id'))->toBe($course->id);

    $w3 = aTestWithQuestions($teacher, 1, ['title' => 'Week 3']);
    $course->items()->create(['position' => 3, 'test_id' => $w3->id]);
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['course_id' => $course->id])
        ->assertCreated()->assertJson(['tests' => 1, 'students' => 1]);
    expect(Assignment::where('student_id', $ada->id)->count())->toBe(3);

    $this->actingAs(aTeacher())->postJson("/api/classes/{$class->id}/assignments", ['course_id' => $course->id])->assertNotFound();
});

test('a new due date reaches the class\'s copies, not work assigned another way', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);
    $quiz = aTestWithQuestions($teacher);
    $ada = aStudent();
    $bo = aStudent();
    connectAccepted($teacher, $bo);
    Assignment::create(['test_id' => $quiz->id, 'student_id' => $bo->id, 'teacher_id' => $teacher->id, 'due_at' => '2026-12-01']);
    joinAs($ada, $class);
    joinAs($bo, $class);
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id])->assertCreated();
    $row = $class->classAssignments()->first();

    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}/assignments/{$row->id}", ['due_at' => '2027-01-15'])->assertNoContent();

    expect(assignmentOf($quiz, $ada)->due_at->toDateString())->toBe('2027-01-15')
        ->and(assignmentOf($quiz, $bo)->due_at->toDateString())->toBe('2026-12-01');

    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}/assignments/{$row->id}", ['due_at' => null])->assertNoContent();
    expect(assignmentOf($quiz, $ada)->due_at)->toBeNull();
});

test('taking a test off a class removes only unstarted copies, and hands one to another class that still gives it', function () {
    $teacher = aTeacher();
    $p1 = aClass($teacher, ['name' => 'P1']);
    $p2 = aClass($teacher, ['name' => 'P2']);
    $quiz = aTestWithQuestions($teacher);
    [$started, $idle, $both] = [aStudent(), aStudent(), aStudent()];
    foreach ([$started, $idle, $both] as $s) {
        joinAs($s, $p1);
    }
    joinAs($both, $p2);
    $this->actingAs($teacher)->postJson("/api/classes/{$p1->id}/assignments", ['test_id' => $quiz->id])->assertCreated();
    $this->actingAs($teacher)->postJson("/api/classes/{$p2->id}/assignments", ['test_id' => $quiz->id])->assertCreated();
    startedOn(assignmentOf($quiz, $started));
    $row = $p1->classAssignments()->first();

    $this->actingAs($teacher)->deleteJson("/api/classes/{$p1->id}/assignments/{$row->id}")->assertNoContent();

    expect(assignmentOf($quiz, $started))->not->toBeNull()
        ->and(assignmentOf($quiz, $idle))->toBeNull()
        ->and(assignmentOf($quiz, $both)->classroom_id)->toBe($p2->id);

    $course = aCourse($teacher, [aTestWithQuestions($teacher)]);
    $this->actingAs($teacher)->postJson("/api/classes/{$p1->id}/assignments", ['course_id' => $course->id])->assertCreated();
    $this->actingAs($teacher)->deleteJson("/api/classes/{$p1->id}/courses/{$course->id}")->assertNoContent();
    expect($p1->classAssignments()->count())->toBe(0);
    $this->actingAs($teacher)->deleteJson("/api/classes/{$p1->id}/courses/{$course->id}")->assertNotFound();
});

test('a student who leaves, or is removed, keeps started work and stays connected', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);
    [$q1, $q2] = [aTestWithQuestions($teacher), aTestWithQuestions($teacher)];
    [$ada, $bo] = [aStudent(), aStudent()];
    joinAs($ada, $class);
    joinAs($bo, $class);
    foreach ([$q1, $q2] as $q) {
        $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $q->id])->assertCreated();
    }
    startedOn(assignmentOf($q1, $ada));

    $this->actingAs($ada)->deleteJson("/api/classes/{$class->id}/membership")->assertNoContent();
    $this->actingAs($teacher)->deleteJson("/api/classes/{$class->id}/students/{$bo->id}")->assertNoContent();

    expect(assignmentOf($q1, $ada))->not->toBeNull()
        ->and(assignmentOf($q2, $ada))->toBeNull()
        ->and(Assignment::where('student_id', $bo->id)->count())->toBe(0)
        ->and(Connection::acceptedBetween($teacher, $ada))->toBeTrue()
        ->and($class->students()->count())->toBe(0);
    $this->actingAs($ada)->deleteJson("/api/classes/{$class->id}/membership")->assertNotFound();
    $this->actingAs($teacher)->deleteJson("/api/classes/{$class->id}/students/{$bo->id}")->assertNotFound();
});

test('disconnecting takes the student out of that teacher\'s classes', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);
    $ada = aStudent();
    joinAs($ada, $class);
    $connection = Connection::where('pair_key', Connection::pairKey($teacher->id, $ada->id))->first();

    $this->actingAs($ada)->deleteJson("/api/connections/{$connection->id}")->assertNoContent();

    expect($class->students()->count())->toBe(0);
});

test('deleting a class keeps started work', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);
    [$q1, $q2] = [aTestWithQuestions($teacher), aTestWithQuestions($teacher)];
    $ada = aStudent();
    joinAs($ada, $class);
    foreach ([$q1, $q2] as $q) {
        $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $q->id])->assertCreated();
    }
    startedOn(assignmentOf($q1, $ada));

    $this->actingAs($teacher)->deleteJson("/api/classes/{$class->id}")->assertNoContent();

    expect(Classroom::count())->toBe(0)
        ->and(assignmentOf($q1, $ada)->classroom_id)->toBeNull()
        ->and(assignmentOf($q2, $ada))->toBeNull();
});

test('deactivated students leave the roster and get no new work', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);
    [$ada, $bo] = [aStudent(), aStudent()];
    joinAs($ada, $class);
    joinAs($bo, $class);
    $bo->forceFill(['deactivated_at' => now()])->save();
    $quiz = aTestWithQuestions($teacher);

    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id])
        ->assertCreated()->assertJson(['students' => 1]);
    $this->actingAs($teacher)->getJson("/api/classes/{$class->id}")->assertJsonCount(1, 'students');
    expect(assignmentOf($quiz, $bo))->toBeNull();
});

test('the class gradebook lists the whole roster against the class\'s tests', function () {
    $teacher = aTeacher();
    $class = aClass($teacher, ['name' => 'Period 3']);
    $quiz = aTestWithQuestions($teacher, 1, ['title' => 'Quiz']);
    [$zed, $ada] = [aStudent(['name' => 'zed']), aStudent(['name' => 'Ada'])];
    joinAs($zed, $class);
    joinAs($ada, $class);
    $this->actingAs($teacher)->postJson("/api/classes/{$class->id}/assignments", ['test_id' => $quiz->id])->assertCreated();
    $attempt = startedOn(assignmentOf($quiz, $ada));
    $attempt->forceFill(['submitted_at' => now(), 'score' => 1, 'max_score' => 1, 'graded_at' => now()])->save();
    $points = (int) $quiz->questions()->sum('points');

    $res = $this->actingAs($teacher)->getJson("/api/classes/{$class->id}/gradebook")->assertOk()
        ->assertJsonPath('title', 'Period 3')
        ->assertJsonPath('columns', ['Student', "Quiz (out of {$points})", 'Tests submitted', 'Points', 'Possible', 'Percent']);
    expect($res->json('rows'))->toEqual([
        ['Ada', 1, 1, 1, 1, 100],
        ['zed', null, 0, 0, 0, null],
    ]);

    $detail = $this->actingAs($teacher)->getJson("/api/classes/{$class->id}")->json('assignments.0');
    expect($detail['submitted_count'])->toBe(1);
});

test('settings update, and closing joining shuts the code', function () {
    $teacher = aTeacher();
    $class = aClass($teacher);

    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}", ['name' => 'Homeroom', 'grade_level' => 'grade-2', 'join_open' => false])
        ->assertOk()->assertJsonPath('name', 'Homeroom')->assertJsonPath('grade_level', 'grade-2')->assertJsonPath('join_open', false);
    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}", ['name' => '   '])->assertUnprocessable();
    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}", ['grade_level' => 'grade-13'])->assertUnprocessable();
    $this->actingAs(aStudent())->postJson('/api/classes/join', ['code' => $class->join_code])->assertNotFound();
});

test('code guesses have their own small limit', function () {
    $student = aStudent();
    foreach (range(1, 10) as $i) {
        $this->actingAs($student)->postJson('/api/classes/join', ['code' => "WRONG{$i}"])->assertNotFound();
    }
    $this->actingAs($student)->postJson('/api/classes/join', ['code' => 'WRONG11'])->assertTooManyRequests();
    // Its own bucket: the rest of the API is untouched.
    $this->actingAs($student)->getJson('/api/classes')->assertOk();
});
