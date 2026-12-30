<?php

namespace Database\Factories;

use App\Models\Test;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<\App\Models\Question> */
class QuestionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'test_id' => Test::factory(),
            'position' => 0,
            'type' => 'multiple_choice',
            'prompt' => fake()->sentence().'?',
            'options' => ['Alpha', 'Beta', 'Gamma', 'Delta'],
            'answer' => 0,
            'points' => 1,
            'partial_credit' => false,
            'explanation' => null,
        ];
    }

    public function multiSelect(bool $partial = false): static
    {
        return $this->state(fn () => ['type' => 'multi_select', 'options' => ['A', 'B', 'C', 'D'], 'answer' => [0, 2], 'partial_credit' => $partial]);
    }

    public function trueFalse(): static
    {
        return $this->state(fn () => ['type' => 'true_false', 'options' => null, 'answer' => true]);
    }

    public function shortAnswer(): static
    {
        return $this->state(fn () => ['type' => 'short_answer', 'options' => null, 'answer' => 'photosynthesis']);
    }

    public function fillBlank(array $answers = ['polar'], bool $autoGrade = true): static
    {
        return $this->state(fn () => ['type' => 'fill_blank', 'prompt' => 'Water is a ____ molecule.', 'options' => null, 'answer' => $answers, 'auto_grade' => $autoGrade]);
    }

    public function longAnswer(int $points = 6): static
    {
        return $this->state(fn () => ['type' => 'long_answer', 'options' => null, 'answer' => 'A model answer.', 'points' => $points]);
    }

    /** @param array<string, mixed> $answer */
    public function proofOrder(bool $partial = false): static
    {
        return $this->state(fn () => [
            'type' => 'proof_order', 'prompt' => 'Order the proof.', 'partial_credit' => $partial,
            'options' => ['Given', 'Step one', 'Step two', 'Conclusion', 'Distractor'],
            'answer' => [['block' => 0, 'after' => []], ['block' => 1, 'after' => [0]], ['block' => 2, 'after' => [0]], ['block' => 3, 'after' => [1, 2]]],
        ]);
    }

    public function proofTable(): static
    {
        return $this->state(fn () => [
            'type' => 'proof_table', 'prompt' => 'Prove AM = MB.', 'options' => ['Given', 'Definition of midpoint'],
            'answer' => [['statement' => 'M is the midpoint of AB', 'reason' => 'Given'], ['statement' => 'AM = MB', 'reason' => 'Definition of midpoint']],
        ]);
    }

    public function graph(string $kind = 'points'): static
    {
        return $this->state(fn () => match ($kind) {
            'number_line' => ['type' => 'graph', 'prompt' => 'Graph x > -1.', 'options' => null,
                'graph' => ['kind' => 'number_line', 'x' => [-5, 5], 'step' => 1],
                'answer' => [['from' => -1, 'to' => null, 'from_closed' => false, 'to_closed' => false]]],
            'line' => ['type' => 'graph', 'prompt' => 'Graph y = 2x + 1.', 'options' => null,
                'graph' => ['kind' => 'line', 'x' => [-5, 5], 'y' => [-5, 5], 'step' => 1],
                'answer' => [[0, 1], [1, 3]]],
            default => ['type' => 'graph', 'prompt' => 'Plot (2, 3) and (-1, 4).', 'options' => null,
                'graph' => ['kind' => 'points', 'x' => [-5, 5], 'y' => [-5, 5], 'step' => 1],
                'answer' => [[2, 3], [-1, 4]]],
        });
    }

    public function expression(array $answer = ['kind' => 'expression', 'value' => '2x + 6']): static
    {
        return $this->state(fn () => ['type' => 'expression', 'prompt' => 'Expand \\(2(x + 3)\\).', 'options' => null, 'answer' => $answer]);
    }

    public function numeric(float $value = 42, float $tolerance = 0): static
    {
        return $this->state(fn () => ['type' => 'numeric', 'options' => null, 'answer' => ['value' => $value, 'tolerance' => $tolerance]]);
    }
}
