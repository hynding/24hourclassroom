<?php

use App\Enums\GradeLevel;
use App\Enums\Palette;
use App\Enums\Role;
use App\Models\Classroom;
use App\Models\Connection;
use App\Models\Course;
use App\Models\User;
use App\Support\Looks;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:3333');
});

function looksConnect(User $a, User $b, string $status = 'accepted'): void
{
    Connection::create([
        'requester_id' => $a->id, 'addressee_id' => $b->id,
        'status' => $status, 'pair_key' => Connection::pairKey($a->id, $b->id),
    ]);
}

function looksClass(User $teacher, ?string $look, string $name = 'Period 1'): Classroom
{
    $c = new Classroom(['name' => $name, 'look' => $look]);
    $c->user_id = $teacher->id;
    $c->join_code = Classroom::newJoinCode();
    $c->save();

    return $c;
}

function looksJoin(User $student, Classroom $c, string $at): void
{
    DB::table('classroom_students')->insert(['classroom_id' => $c->id, 'user_id' => $student->id, 'created_at' => $at, 'updated_at' => $at]);
}

test('a connected guardian chooses a look for a student, who sees it until they pick their own', function () {
    $guardian = User::factory()->create(['role' => 'guardian', 'name' => 'Pat']);
    $student = User::factory()->create(['role' => 'student']);
    looksConnect($guardian, $student);

    $this->actingAs($guardian)->getJson("/api/students/{$student->id}/look")
        ->assertOk()->assertExactJson(['look' => null, 'chosen_by_you' => false, 'student_has_own' => false]);
    $this->actingAs($guardian)->putJson("/api/students/{$student->id}/look", ['look' => 'crayon'])
        ->assertOk()->assertExactJson(['look' => 'crayon', 'chosen_by_you' => true, 'student_has_own' => false]);

    $this->actingAs($student->fresh())->getJson('/api/user')
        ->assertJsonPath('look', null)
        ->assertJsonPath('assigned_look', ['look' => 'crayon', 'from' => 'guardian', 'name' => 'Pat'])
        // Who chose it is never sent as raw columns.
        ->assertJsonMissingPath('guardian_look')
        ->assertJsonMissingPath('guardian_look_by');

    // The student's own pick wins, and the guardian is told so.
    $student->forceFill(['look' => 'arcade'])->save();
    $this->actingAs($guardian)->getJson("/api/students/{$student->id}/look")->assertJsonPath('student_has_own', true);

    $this->actingAs($guardian)->putJson("/api/students/{$student->id}/look", ['look' => null])
        ->assertOk()->assertJsonPath('look', null);
    expect($student->fresh()->guardian_look_by)->toBeNull();
});

test('only a guardian with an accepted connection to an active student may choose, and every refusal is one 404', function () {
    $student = User::factory()->create(['role' => 'student']);
    $pending = User::factory()->create(['role' => 'guardian']);
    looksConnect($pending, $student, 'pending');
    $stranger = User::factory()->create(['role' => 'guardian']);

    foreach ([$pending, $stranger] as $who) {
        $this->actingAs($who)->getJson("/api/students/{$student->id}/look")->assertNotFound();
        $this->actingAs($who)->putJson("/api/students/{$student->id}/look", ['look' => 'crayon'])->assertNotFound();
    }

    // Every connected role that is not a look setter: allowlist, not denylist.
    foreach (Role::cases() as $role) {
        if ($role->setsLooksForStudents() || ! Role::canConnect($role, Role::Student)) {
            continue;
        }
        $other = User::factory()->create(['role' => $role->value]);
        looksConnect($other, $student);
        $this->actingAs($other)->putJson("/api/students/{$student->id}/look", ['look' => 'crayon'])->assertNotFound();
    }

    $guardian = User::factory()->create(['role' => 'guardian']);
    $inactive = User::factory()->create(['role' => 'student', 'deactivated_at' => now()]);
    looksConnect($guardian, $inactive);
    $this->actingAs($guardian)->putJson("/api/students/{$inactive->id}/look", ['look' => 'crayon'])->assertNotFound();

    expect($student->fresh()->guardian_look)->toBeNull();
});

test("a guardian's look lapses when the connection does", function () {
    $guardian = User::factory()->create(['role' => 'guardian']);
    $student = User::factory()->create(['role' => 'student']);
    looksConnect($guardian, $student);
    $this->actingAs($guardian)->putJson("/api/students/{$student->id}/look", ['look' => 'night-sky'])->assertOk();

    Connection::query()->delete();

    expect(Looks::assignedFor($student->fresh()))->toBeNull();
});

test("a student with no guardian pick sees the look of the latest class they joined that has one", function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $student = User::factory()->create(['role' => 'student']);
    looksJoin($student, looksClass($teacher, 'field-trip', 'Science'), '2026-09-01 08:00:00');
    looksJoin($student, looksClass($teacher, 'coral-reef', 'Reading'), '2026-09-02 08:00:00');
    looksJoin($student, looksClass($teacher, null, 'Art'), '2026-09-03 08:00:00');

    expect(Looks::assignedFor($student))->toBe(['look' => 'coral-reef', 'from' => 'class', 'name' => 'Reading']);

    // A guardian's pick comes first.
    $guardian = User::factory()->create(['role' => 'guardian', 'name' => 'Sam']);
    looksConnect($guardian, $student);
    $student->forceFill(['guardian_look' => 'crayon', 'guardian_look_by' => $guardian->id])->save();
    expect(Looks::assignedFor($student->fresh())['from'])->toBe('guardian');

    // A deactivated teacher's classes no longer dress anyone.
    $student->forceFill(['guardian_look' => null, 'guardian_look_by' => null])->save();
    $teacher->forceFill(['deactivated_at' => now()])->save();
    expect(Looks::assignedFor($student->fresh()))->toBeNull();
});

test('a teacher sets and clears a class look; anyone else gets 404', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $class = looksClass($teacher, null);

    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}", ['look' => 'graph-paper'])
        ->assertOk()->assertJsonPath('look', 'graph-paper');
    expect($class->fresh()->look)->toBe(Palette::GraphPaper);
    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}", ['look' => 'neon'])->assertStatus(422);
    $this->actingAs($teacher)->putJson("/api/classes/{$class->id}", ['look' => null])->assertOk()->assertJsonPath('look', null);

    $other = User::factory()->create(['role' => 'teacher']);
    $this->actingAs($other)->putJson("/api/classes/{$class->id}", ['look' => 'arcade'])->assertNotFound();
});

test("a course's look is saved by its author and sent with the course", function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $course = new Course(['title' => 'Shapes', 'subject' => 'math', 'grade_level' => 'grade-1', 'visibility' => 'public', 'published_at' => now()]);
    $course->user_id = $teacher->id;
    $course->save();

    $this->actingAs($teacher)->putJson("/api/courses/{$course->id}", [
        'title' => 'Shapes', 'subject' => 'math', 'grade_level' => 'grade-1', 'look' => 'crayon', 'items' => [],
    ])->assertOk();
    expect($course->fresh()->look)->toBe(Palette::Crayon);

    auth()->forgetGuards();
    $this->getJson("/api/courses/{$course->id}")->assertOk()->assertJsonPath('look', 'crayon');

    // Left out, the look stays.
    $this->actingAs($teacher)->putJson("/api/courses/{$course->id}", [
        'title' => 'Shapes', 'subject' => 'math', 'grade_level' => 'grade-1', 'items' => [],
    ])->assertOk();
    expect($course->fresh()->look)->toBe(Palette::Crayon);
});

test('a new seeded course starts in its grade band look', function () {
    expect(Looks::forGrade(GradeLevel::Kindergarten))->toBe(Palette::Crayon)
        ->and(Looks::forGrade(GradeLevel::K2))->toBe(Palette::Crayon)
        ->and(Looks::forGrade(GradeLevel::Grade4))->toBe(Palette::FieldTrip)
        ->and(Looks::forGrade(GradeLevel::G6_8))->toBe(Palette::GraphPaper)
        ->and(Looks::forGrade(GradeLevel::G9_12))->toBeNull()
        ->and(Looks::forGrade(null))->toBeNull();
});
