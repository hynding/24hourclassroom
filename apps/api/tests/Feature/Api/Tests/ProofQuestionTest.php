<?php

use App\Models\Answer;
use App\Models\Assignment;
use App\Models\Question;

beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:3333');
});

function proofSetup(callable $make): array
{
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, 0);
    $q = $make(Question::factory()->for($test))->create(['points' => 4]);
    $student = aStudent();
    connectAccepted($teacher, $student);
    Assignment::create(['test_id' => $test->id, 'student_id' => $student->id, 'teacher_id' => $teacher->id]);

    return [$teacher, $test, $q, $student];
}

test('a teacher saves proof questions, and bad rules are refused', function () {
    $this->actingAs(aTeacher());
    $order = ['type' => 'proof_order', 'prompt' => 'Prove it.', 'points' => 4, 'partial_credit' => true,
        'options' => ['Given', 'Step', 'Done', 'Distractor'],
        'answer' => [['block' => 0, 'after' => []], ['block' => 1, 'after' => [0]], ['block' => 2, 'after' => [1]]]];
    $table = ['type' => 'proof_table', 'prompt' => 'Prove it.', 'points' => 4, 'options' => ['Given', 'Reflexive property'],
        'answer' => [['statement' => 'AB = CD', 'reason' => 'Given']]];

    $res = $this->postJson('/api/tests', ['title' => 'Proofs', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [$order, $table]])->assertCreated();
    expect($res->json('questions.0.answer'))->toHaveCount(3)->and($res->json('questions.0.partial_credit'))->toBeTrue()
        ->and($res->json('questions.1.answer.0.reason'))->toBe('Given');

    $cycle = [...$order, 'answer' => [['block' => 0, 'after' => [1]], ['block' => 1, 'after' => [0]]]];
    $stray = [...$order, 'answer' => [['block' => 0, 'after' => []], ['block' => 1, 'after' => [3]]]];
    $empty = [...$table, 'answer' => []];
    foreach ([$cycle, $stray, $empty] as $bad) {
        $this->postJson('/api/tests', ['title' => 'Bad', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [$bad]])
            ->assertUnprocessable()->assertJsonValidationErrors('questions.0');
    }
});

test('a proof in any order that keeps the rules gets full marks; partial credit counts mistakes', function () {
    [$teacher, $test, $q, $student] = proofSetup(fn ($f) => $f->proofOrder(true));
    $this->actingAs($student);
    $id = $this->postJson("/api/tests/{$test->id}/attempts")->assertCreated();
    expect($id->json('questions.0'))->not->toHaveKey('answer');
    $id = $id->json('id');

    // Step two before step one is allowed: both only need the given.
    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => [0, 2, 1, 3]]])->assertOk();
    expect((float) $this->postJson("/api/attempts/{$id}/submit")->assertOk()->json('questions.0.awarded'))->toBe(4.0);

    [$teacher2, $test2, $q2, $student2] = proofSetup(fn ($f) => $f->proofOrder(true));
    $this->actingAs($student2);
    $id2 = $this->postJson("/api/tests/{$test2->id}/attempts")->json('id');
    // A distractor in, and the conclusion missing: two mistakes out of four blocks.
    $this->putJson("/api/attempts/{$id2}", ['responses' => [$q2->id => [0, 1, 2, 4]]])->assertOk();
    expect((float) $this->postJson("/api/attempts/{$id2}/submit")->json('questions.0.awarded'))->toBe(2.0);
});

test('a two-column proof waits for the teacher, who sees the model proof', function () {
    [$teacher, $test, $q, $student] = proofSetup(fn ($f) => $f->proofTable());
    $this->actingAs($student);
    $id = $this->postJson("/api/tests/{$test->id}/attempts")->assertCreated()->json('id');
    $rows = [['statement' => 'M is the midpoint of AB', 'reason' => 'Given'], ['statement' => 'AM = MB', 'reason' => 'Definition of midpoint']];
    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => $rows]])->assertOk();
    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => [['statement' => 'x', 'note' => 'y']]]])->assertUnprocessable();
    $done = $this->postJson("/api/attempts/{$id}/submit")->assertOk();
    expect($done->json('questions.0.awarded'))->toBeNull()
        ->and($done->json('questions.0.response.1.reason'))->toBe('Definition of midpoint');

    $answer = Answer::first();
    $this->actingAs($teacher)->putJson("/api/attempts/{$id}/answers/{$answer->id}", ['awarded' => 4])->assertOk()
        ->assertJsonPath('questions.0.awarded', '4.00');
});
