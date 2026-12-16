<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    /** @use HasFactory<\Database\Factories\QuestionFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['position', 'type', 'prompt', 'stimulus', 'figure_id', 'figure_alt', 'options', 'option_explanations', 'answer', 'points', 'partial_credit', 'auto_grade', 'explanation', 'slug', 'params', 'work', 'rubric', 'graph'];

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'option_explanations' => 'array',
            // `json`, not `array`: the answer is a scalar for most types.
            'answer' => 'json',
            'params' => 'array',
            'work' => 'array',
            'rubric' => 'array',
            'graph' => 'array',
            'points' => 'integer',
            'partial_credit' => 'boolean',
            'auto_grade' => 'boolean',
        ];
    }

    /**
     * A grader may set the points by hand: the types that need it (or may be
     * overruled), and any question with written steps or a rubric, whose
     * partial credit only a person can judge.
     */
    public function gradableByHand(): bool
    {
        return $this->type->allowsManualGrade() || ! empty($this->work) || ! empty($this->rubric);
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function figure(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Figure::class);
    }
}
