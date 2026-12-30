<?php

use App\Models\Assignment;
use App\Models\Question;

beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:3333');
});

test('a teacher saves graph questions; the window goes to students, the key does not', function () {
    $teacher = aTeacher();
    $this->actingAs($teacher);
    $line = ['type' => 'graph', 'prompt' => 'Graph y = 2x + 1.', 'points' => 1,
        'graph' => ['kind' => 'line', 'x' => [-5, 5], 'y' => [-5, 5], 'step' => 1], 'answer' => [[0, 1], [1, 3]]];
    $res = $this->postJson('/api/tests', ['title' => 'Graphs', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [$line]])->assertCreated();
    expect($res->json('questions.0.graph.kind'))->toBe('line');

    foreach ([
        [...$line, 'graph' => null],
        [...$line, 'answer' => [[0, 1], [0, 1]]],
        [...$line, 'answer' => [[0, 1], [9, 3]]],
        ['type' => 'short_answer', 'prompt' => 'p', 'answer' => 'a', 'graph' => $line['graph']],
    ] as $bad) {
        $this->postJson('/api/tests', ['title' => 'Bad', 'subject' => 'math', 'grade_level' => '9-12', 'questions' => [$bad]])
            ->assertUnprocessable()->assertJsonValidationErrors('questions.0');
    }

    $test = \App\Models\Test::find($res->json('id'));
    $student = aStudent();
    connectAccepted($teacher, $student);
    Assignment::create(['test_id' => $test->id, 'student_id' => $student->id, 'teacher_id' => $teacher->id]);
    $this->actingAs($student);
    $attempt = $this->postJson("/api/tests/{$test->id}/attempts")->assertCreated();
    expect($attempt->json('questions.0.graph.x'))->toBe([-5, 5])->and($attempt->json('questions.0'))->not->toHaveKey('answer');

    // Two other points on the same line are right.
    $id = $attempt->json('id');
    $qid = $attempt->json('questions.0.id');
    $this->putJson("/api/attempts/{$id}", ['responses' => [$qid => [[-2, -3], [2, 5]]]])->assertOk();
    $done = $this->postJson("/api/attempts/{$id}/submit")->assertOk();
    expect((float) $done->json('questions.0.awarded'))->toBe(1.0);
});

test('number-line answers are graded and malformed responses refused', function () {
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, 0);
    $q = Question::factory()->for($test)->graph('number_line')->create();
    $student = aStudent();
    connectAccepted($teacher, $student);
    Assignment::create(['test_id' => $test->id, 'student_id' => $student->id, 'teacher_id' => $teacher->id]);
    $this->actingAs($student);
    $id = $this->postJson("/api/tests/{$test->id}/attempts")->json('id');

    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => [['from' => 'x', 'to' => null, 'from_closed' => false, 'to_closed' => false]]]])->assertUnprocessable();
    $this->putJson("/api/attempts/{$id}", ['responses' => [$q->id => [['from' => -1, 'to' => null, 'from_closed' => true, 'to_closed' => false]]]])->assertOk();
    $done = $this->postJson("/api/attempts/{$id}/submit")->assertOk();
    expect((float) $done->json('questions.0.awarded'))->toBe(0.0); // closed where the key is open
});
