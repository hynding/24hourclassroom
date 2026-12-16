<?php

namespace App\Services;

use App\Enums\QuestionType;
use App\Models\Attempt;
use App\Models\Question;
use App\Support\Math\Equivalence;
use App\Support\Math\Graph;
use App\Support\Math\MathExpr;
use App\Support\Math\MathParseError;
use App\Support\Math\Params;
use Illuminate\Support\Facades\DB;

/**
 * Pure scoring per question type plus the two attempt-level passes.
 * Decision 9: a malformed response is WRONG (0), never an exception.
 */
final class AttemptGrader
{
    public static function score(Question $q, mixed $response): ?float
    {
        // A rubric means a person grades it: its partial credit is theirs to judge.
        if (! empty($q->rubric)) {
            return null;
        }
        $points = (float) $q->points;
        $answer = $q->answer;

        return match ($q->type) {
            QuestionType::MultipleChoice => (is_int($response) && $response === $answer) ? $points : 0.0,
            QuestionType::TrueFalse => (is_bool($response) && $response === $answer) ? $points : 0.0,
            QuestionType::MultiSelect => self::scoreMultiSelect($q, $response),
            QuestionType::Numeric => self::scoreNumeric($q, $response),
            QuestionType::FillBlank => $q->auto_grade ? self::scoreFillBlank($q, $response) : null,
            QuestionType::Expression => Equivalence::matches((array) $q->answer, $response) ? $points : 0.0,
            QuestionType::ProofOrder => self::scoreProofOrder($q, $response),
            QuestionType::ProofTable => null,
            QuestionType::Graph => Graph::matches((array) $q->graph, $answer, $response) ? $points : 0.0,
            QuestionType::ShortAnswer, QuestionType::LongAnswer => null,
        };
    }

    /**
     * Full points when the normalized response equals any normalized
     * accepted answer. Normalization is deliberately narrow -- case, outer
     * and repeated whitespace, one trailing full stop -- because on
     * biology terms one letter is the difference (ADP / ATP).
     */
    private static function scoreFillBlank(Question $q, mixed $response): float
    {
        if (! is_string($response)) {
            return 0.0;
        }

        $given = self::normalizeBlank($response);
        if ($given === '') {
            return 0.0;
        }

        foreach ((array) $q->answer as $accepted) {
            if (is_string($accepted) && self::normalizeBlank($accepted) === $given) {
                return (float) $q->points;
            }
        }

        return 0.0;
    }

    /**
     * Case-folded, inner whitespace collapsed, and ONE trailing full stop
     * removed together with any space before it ("polar ." == "polar").
     * Exactly one: "polar..." is not "polar".
     */
    public static function normalizeBlank(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        if (str_ends_with($text, '.')) {
            $text = rtrim(substr($text, 0, -1));
        }

        return $text;
    }

    private static function scoreMultiSelect(Question $q, mixed $response): float
    {
        if (! is_array($response) || ! array_is_list($response)) {
            return 0.0;
        }
        foreach ($response as $pick) {
            if (! is_int($pick)) {
                return 0.0;
            }
        }

        $correct = (array) $q->answer;
        $picks = array_values(array_unique($response));
        $right = count(array_intersect($picks, $correct));
        $wrong = count($picks) - $right;

        if (! $q->partial_credit) {
            return ($wrong === 0 && $right === count($correct)) ? (float) $q->points : 0.0;
        }

        $fraction = max(0, $right - $wrong) / max(1, count($correct));

        return round($fraction * $q->points, 2);
    }

    private static function scoreNumeric(Question $q, mixed $response): float
    {
        $number = self::numberFrom($response);
        if ($number === null) {
            return 0.0;
        }

        $answer = (array) $q->answer;
        $value = (float) ($answer['value'] ?? 0);
        $tolerance = (float) ($answer['tolerance'] ?? 0);

        // The float slack keeps 3/4 = 0.75 and 1/3 at tolerance 0.001 honest.
        return abs($number - $value) <= $tolerance + 1e-9 * max(1.0, abs($value)) ? (float) $q->points : 0.0;
    }

    /**
     * A numeric response as a number: a JSON number, or text a student
     * typed: 12, -2.5, 1,000, 3/4, 2 1/2 (a mixed number), 2/3 + 1. Text
     * with a variable in it, or that does not parse, is not a number.
     */
    public static function numberFrom(mixed $response): ?float
    {
        if (is_int($response) || is_float($response)) {
            return is_finite((float) $response) ? (float) $response : null;
        }
        if (! is_string($response) || trim($response) === '' || mb_strlen($response) > 100) {
            return null;
        }
        $text = trim($response);
        if (is_numeric($text)) {
            return (float) $text;
        }
        if (preg_match('/^([-−]?)\s*(\d+)\s+(\d+)\s*\/\s*(\d+)$/u', $text, $m) && (int) $m[4] !== 0) {
            $value = (int) $m[2] + (int) $m[3] / (int) $m[4];

            return $m[1] === '' ? $value : -$value;
        }
        try {
            $tree = MathExpr::parse($text);
        } catch (MathParseError) {
            return null;
        }
        if (! MathExpr::isConstant($tree)) {
            return null;
        }
        $value = MathExpr::evaluate($tree, []);

        return is_finite($value) ? $value : null;
    }

    /**
     * Proof blocks: right when the response holds exactly the proof's blocks
     * and each comes after every block it needs. With partial credit, each
     * mistake (a distractor used, a needed block missing, a block placed
     * before one it needs) costs an equal share.
     */
    private static function scoreProofOrder(Question $q, mixed $response): float
    {
        $points = (float) $q->points;
        if (! is_array($response) || ! array_is_list($response) || count($response) !== count(array_unique($response, SORT_REGULAR))
            || array_filter($response, fn ($i) => ! is_int($i)) !== []) {
            return 0.0;
        }
        $after = [];
        foreach ((array) $q->answer as $row) {
            $after[(int) $row['block']] = array_map('intval', $row['after'] ?? []);
        }
        $position = array_flip($response);
        $mistakes = count(array_diff($response, array_keys($after))) + count(array_diff(array_keys($after), $response));
        foreach ($after as $block => $deps) {
            if (! isset($position[$block])) {
                continue;
            }
            foreach ($deps as $d) {
                if (! isset($position[$d]) || $position[$d] > $position[$block]) {
                    $mistakes++;
                    break;
                }
            }
        }
        if ($mistakes === 0) {
            return $points;
        }

        return $q->partial_credit ? round($points * max(0.0, 1 - $mistakes / count($after)), 2) : 0.0;
    }

    /** The seed of an attempt's randomized numbers for one question. */
    public static function seed(int $attemptId, int $questionId): string
    {
        return "attempt-{$attemptId}-q{$questionId}";
    }

    /** Submit-time pass. */
    public function grade(Attempt $attempt): void
    {
        // Idempotency guard: `max_score` is only ever set at the end of a
        // completed grade() run, so its presence means this attempt has
        // already been graded once. Without this, a second call (the submit
        // endpoint's own conditional update is the primary guard against
        // that, but this service must be safe to call on its own too) would
        // re-run score() over every row and stomp a teacher's manual
        // `awarded` on short-answer questions, since score() returns null
        // for that type. A transaction that rolled back on the first
        // attempt leaves max_score null, so a genuinely incomplete grade
        // stays retryable. Deliberately whole-attempt, not per-row: per-row
        // skipping on existing `awarded` would silently leave freshly
        // re-answered auto-graded questions ungraded.
        if ($attempt->max_score !== null) {
            return;
        }

        DB::transaction(function () use ($attempt) {
            $questions = $attempt->test->questions()->get();
            $liveIds = $questions->pluck('id')->all();

            // A response to a question removed between save and submit is
            // not gradable and must not count as "ungraded".
            $attempt->answers()->whereNotIn('question_id', $liveIds)->delete();
            $rows = $attempt->answers()->get()->keyBy('question_id');

            $max = 0.0;
            foreach ($questions as $q) {
                $max += $q->points;
                $row = $rows->get($q->id) ?? $attempt->answers()->create(['question_id' => $q->id, 'response' => null]);
                // Randomized numbers: grade against this attempt's own draw
                // and keep it, so the review shows the numbers the student had.
                $drawn = is_array($q->params) && $q->params !== [] ? Params::draw($q->params, self::seed($attempt->id, $q->id)) : null;
                $asked = Params::withValues($q, $drawn);
                $row->forceFill([
                    'awarded' => self::score($asked, $row->response),
                    'graded_answer' => ['answer' => $asked->answer, 'points' => $q->points] + ($q->rubric ? ['rubric' => $q->rubric] : []),
                    'drawn' => $drawn,
                ])->save();
            }

            $attempt->forceFill(['max_score' => $max])->save();
            $this->recompute($attempt);
        });
    }

    /** Re-sum after any change to `awarded`. */
    public function recompute(Attempt $attempt): void
    {
        $rows = $attempt->answers()->get();
        $ungraded = $rows->whereNull('awarded')->count();

        $attempt->forceFill([
            'score' => round((float) $rows->sum(fn ($r) => (float) ($r->awarded ?? 0)), 2),
            'graded_at' => $ungraded === 0 ? now() : null,
        ])->save();
    }

    public static function ungradedCount(Attempt $attempt): int
    {
        return $attempt->answers()->whereNull('awarded')->count();
    }
}
