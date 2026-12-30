<?php

use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Question;

beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:3333');
});

function workSetup(array $questionAttrs): array
{
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, 0);
    $q = Question::factory()->for($test)->expression(['kind' => 'equation', 'value' => 'x = 2'])->create(['prompt' => 'Solve 2x + 3 = 7.', ...$questionAttrs]);
    $student = aStudent();
    connectAccepted($teacher, $student);
    Assignment::create(['test_id' => $test->id, 'student_id' => $student->id, 'teacher_id' => $teacher->id]);

    return [$teacher, $test, $q, $student];
}

test('a teacher saves a question with shown work and a rubric whose points add up', function () {
    $this->actingAs(aTeacher());
    $base = ['type' => 'expression', 'prompt' => 'Solve 2x + 3 = 7.', 'points' => 3, 'answer' => ['kind' => 'equation', 'value' => 'x = 2']];
    $rubric = [['text' => 'Subtracts 3 from both sides', 'points' => 1], ['text' => 'Divides by 2', 'points' => 1], ['text' => 'x = 2', 'points' => 1]];

    $res = $this->postJson('/api/tests', ['title' => 'Solving', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [
        [...$base, 'work' => ['required' => true, 'check' => true], 'rubric' => $rubric],
    ]])->assertCreated();
    expect($res->json('questions.0.work'))->toEqual(['check' => true, 'required' => true])
        ->and($res->json('questions.0.rubric'))->toHaveCount(3);

    $this->postJson('/api/tests', ['title' => 'Bad', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [
        [...$base, 'rubric' => [['text' => 'All of it', 'points' => 2]]],
    ]])->assertUnprocessable()->assertJsonValidationErrors('questions.0');
});

test('a student saves steps with the answer; a question with work stays auto-graded and can be overruled', function () {
    [$teacher, $test, $q, $student] = workSetup(['work' => ['required' => false, 'check' => true], 'points' => 2]);
    $this->actingAs($student);
    $id = $this->postJson("/api/tests/{$test->id}/attempts")->assertCreated()->assertJsonPath('questions.0.work.check', true)->json('id');

    $steps = [['ascii' => '2x=4', 'latex' => '2x=4'], ['ascii' => 'x=2', 'latex' => 'x=2']];
    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => ['ascii' => 'x=2']], 'work' => [$q->id => $steps]])->assertOk()
        ->assertJsonPath('questions.0.steps.1.ascii', 'x=2');
    $this->putJson("/api/attempts/{$id}", ['responses' => [], 'work' => [$q->id => array_fill(0, 31, ['ascii' => 'x'])]])->assertUnprocessable();

    $done = $this->postJson("/api/attempts/{$id}/submit")->assertOk();
    expect((float) $done->json('questions.0.awarded'))->toBe(2.0)
        ->and($done->json('questions.0.steps'))->toHaveCount(2)
        ->and($done->json('questions.0.gradable_by_hand'))->toBeTrue();

    $answer = Answer::first();
    $this->actingAs($teacher)->putJson("/api/attempts/{$id}/answers/{$answer->id}", ['awarded' => 1])->assertOk()
        ->assertJsonPath('questions.0.awarded', '1.00');
});

test('a rubric question waits for the grader, who ticks rows', function () {
    $rubric = [['text' => 'Sets up', 'points' => 1], ['text' => 'Solves', 'points' => 2]];
    [$teacher, $test, $q, $student] = workSetup(['work' => ['required' => true, 'check' => false], 'rubric' => $rubric, 'points' => 3]);
    $this->actingAs($student);
    $id = $this->postJson("/api/tests/{$test->id}/attempts")->assertCreated();
    expect($id->json('questions.0'))->not->toHaveKey('rubric'); // not before submitting
    $id = $id->json('id');
    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => ['ascii' => 'x=2']]])->assertOk();
    $done = $this->postJson("/api/attempts/{$id}/submit")->assertOk();
    expect($done->json('questions.0.awarded'))->toBeNull()->and($done->json('ungraded_count'))->toBe(1);

    $answer = Answer::first();
    $this->actingAs($teacher);
    $this->putJson("/api/attempts/{$id}/answers/{$answer->id}", ['rubric_marks' => [1]])->assertOk()
        ->assertJsonPath('questions.0.awarded', '2.00')
        ->assertJsonPath('questions.0.rubric_marks', [1])
        ->assertJsonPath('questions.0.rubric.1.text', 'Solves');
    $this->putJson("/api/attempts/{$id}/answers/{$answer->id}", ['rubric_marks' => [2]])->assertUnprocessable();
    // Typed points win over ticks.
    $this->putJson("/api/attempts/{$id}/answers/{$answer->id}", ['rubric_marks' => [0, 1], 'awarded' => 2.5])->assertOk()
        ->assertJsonPath('questions.0.awarded', '2.50');
});

test('the step check compares two of the student\'s own steps', function () {
    $this->postJson('/api/math/step', ['before' => '2x + 3 = 7', 'after' => '2x = 4'])->assertOk()->assertJsonPath('verdict', 'equal');
    $this->postJson('/api/math/step', ['before' => '2x + 3 = 7', 'after' => 'x = 5'])->assertOk()->assertJsonPath('verdict', 'different');
    $this->postJson('/api/math/step', ['before' => 'x^2 - 9', 'after' => '(x - 3)(x + 3)'])->assertOk()->assertJsonPath('verdict', 'equal');
    $this->postJson('/api/math/step', ['before' => '2x +', 'after' => 'x'])->assertOk()->assertJsonPath('verdict', 'unknown');
});
