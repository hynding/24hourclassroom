<?php

use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Question;
use App\Models\Test;

beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:3333');
});

function randomizedParams(): array
{
    return ['vars' => ['a' => ['min' => 2, 'max' => 9], 'b' => ['min' => 2, 'max' => 9]], 'when' => ['a != b']];
}

test('the author saves params and sees the question as written; a student sees numbers', function () {
    $teacher = aTeacher();
    $this->actingAs($teacher);
    $id = $this->postJson('/api/tests', ['title' => 'Products', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [
        ['type' => 'numeric', 'prompt' => 'What is {a} times {b}?', 'answer' => ['value' => 'a*b', 'tolerance' => 0], 'params' => randomizedParams()],
    ]])->assertCreated()->assertJsonPath('questions.0.params.vars.a.max', 9)->json('id');

    $this->getJson("/api/tests/{$id}")->assertOk()
        ->assertJsonPath('questions.0.prompt', 'What is {a} times {b}?')
        ->assertJsonPath('questions.0.answer.value', 'a*b');

    // A print version: the same numbers every time, answer worked out.
    $b1 = $this->getJson("/api/tests/{$id}?version=B")->assertOk()->json('questions.0');
    expect($b1['prompt'])->toMatch('/^What is \d times \d\?$/')
        ->and($b1)->not->toHaveKey('params')
        ->and($this->getJson("/api/tests/{$id}?version=B")->json('questions.0.prompt'))->toBe($b1['prompt']);
    preg_match('/(\d) times (\d)/', $b1['prompt'], $m);
    expect((float) $b1['answer']['value'])->toBe((float) ($m[1] * $m[2]));

    // A broken formula is refused at save.
    $this->postJson('/api/tests', ['title' => 'Bad', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [
        ['type' => 'numeric', 'prompt' => 'x', 'answer' => ['value' => 'a*z', 'tolerance' => 0], 'params' => randomizedParams()],
    ]])->assertUnprocessable()->assertJsonValidationErrors('questions.0');
});

test('an attempt is graded against its own draw, which the review keeps after the author edits', function () {
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, 0);
    $q = Question::factory()->for($test)->numeric(0, 0)->create(['prompt' => 'What is {a} times {b}?', 'answer' => ['value' => 'a*b', 'tolerance' => 0], 'params' => randomizedParams()]);
    $student = aStudent();
    connectAccepted($teacher, $student);
    Assignment::create(['test_id' => $test->id, 'student_id' => $student->id, 'teacher_id' => $teacher->id]);
    $this->actingAs($student);

    $open = $this->postJson("/api/tests/{$test->id}/attempts")->assertCreated();
    $prompt = $open->json('questions.0.prompt');
    expect($prompt)->toMatch('/^What is \d times \d\?$/')->and($open->json('questions.0'))->not->toHaveKey('params');
    expect($this->postJson("/api/tests/{$test->id}/attempts")->json('questions.0.prompt'))->toBe($prompt);
    preg_match('/(\d) times (\d)/', $prompt, $m);
    $id = $open->json('id');

    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => (string) ($m[1] * $m[2])]])->assertOk();
    $done = $this->postJson("/api/attempts/{$id}/submit")->assertOk();
    expect((float) $done->json('score'))->toBe(1.0)
        ->and($done->json('questions.0.prompt'))->toBe($prompt)
        ->and((float) $done->json('questions.0.answer.value'))->toBe((float) ($m[1] * $m[2]));
    expect(Answer::first()->drawn)->toEqual(['a' => (int) $m[1], 'b' => (int) $m[2]]);

    // The author widens the range: this review still shows the old numbers.
    $q->update(['params' => ['vars' => ['a' => ['min' => 20, 'max' => 29], 'b' => ['min' => 20, 'max' => 29]]]]);
    $this->getJson("/api/attempts/{$id}")->assertOk()->assertJsonPath('questions.0.prompt', $prompt);
});

test('practice draws per run seed, and check grades the same draw', function () {
    $author = aTeacher();
    $test = Test::factory()->for($author, 'author')->published()->create();
    $q = Question::factory()->for($test)->numeric(0, 0)->create(['prompt' => 'What is {a} times {b}?', 'answer' => ['value' => 'a*b', 'tolerance' => 0], 'params' => randomizedParams()]);
    $course = aCourse($author, [$test], ['visibility' => 'public', 'published_at' => now()]);

    $run = $this->getJson("/api/courses/{$course->id}/tests/{$test->id}?seed=run-1")->assertOk()->json('questions.0');
    $right = (float) $run['answer']['value'];
    preg_match('/(\d) times (\d)/', $run['prompt'], $m);
    expect($right)->toBe((float) ($m[1] * $m[2]));

    $check = fn (string $seed) => $this->postJson("/api/courses/{$course->id}/tests/{$test->id}/check", ['seed' => $seed, 'responses' => [$q->id => $right]])->json('results.0.awarded');
    expect((float) $check('run-1'))->toBe(1.0);

    // Some other run's numbers differ, so the same answer is (almost always) wrong there.
    $other = collect(range(2, 30))->first(fn ($i) => $this->getJson("/api/courses/{$course->id}/tests/{$test->id}?seed=run-{$i}")->json('questions.0.answer.value') != $right);
    expect($other)->not->toBeNull()->and((float) $check("run-{$other}"))->toBe(0.0);
});

test('the preview draws three samples for an author only', function () {
    $this->actingAs(aTeacher());
    $res = $this->postJson('/api/questions/preview', ['questions' => [
        ['type' => 'numeric', 'prompt' => '{a} times {b}', 'answer' => ['value' => 'a*b', 'tolerance' => 0], 'params' => randomizedParams()],
    ]])->assertOk();
    expect($res->json('samples'))->toHaveCount(3);
    $s = $res->json('samples.0');
    expect((float) $s['answer']['value'])->toBe((float) $s['values']['a'] * (float) $s['values']['b']);

    $this->actingAs(aStudent())->postJson('/api/questions/preview', ['questions' => [
        ['type' => 'numeric', 'prompt' => 'x', 'answer' => ['value' => 1, 'tolerance' => 0]],
    ]])->assertForbidden();
});
