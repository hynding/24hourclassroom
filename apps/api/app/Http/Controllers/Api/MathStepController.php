<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Math\Equivalence;
use App\Support\Math\MathExpr;
use App\Support\Math\MathParseError;
use App\Support\ResponseRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Is this step equal to the one before it?" for a student showing work.
 * It compares a student's two own steps and never the key, so it gives
 * nothing away and needs no question: guests use it in practice too.
 * Expressions must be equal; equations equivalent in the sense the grader
 * uses (one side minus the other changes only by a nonzero factor), which
 * covers adding to both sides and multiplying by a number.
 */
class MathStepController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'before' => ['required', 'string', 'max:'.ResponseRules::MATH_MAX],
            'after' => ['required', 'string', 'max:'.ResponseRules::MATH_MAX],
        ]);

        return response()->json(['verdict' => self::verdict($data['before'], $data['after'])]);
    }

    /** 'equal', 'different', or 'unknown' when either step does not read as math. */
    public static function verdict(string $before, string $after): string
    {
        $kinds = [];
        foreach ([$before, $after] as $text) {
            try {
                $chain = MathExpr::parseRelation($text);
            } catch (MathParseError) {
                return 'unknown';
            }
            $signs = $chain['signs'];
            $kinds[] = match (true) {
                $signs === [] => 'expression',
                $signs === ['='] => 'equation',
                default => null,
            };
        }
        if ($kinds[0] === null || $kinds[0] !== $kinds[1]) {
            return 'unknown';
        }

        return Equivalence::matches(['kind' => $kinds[0], 'value' => $before], $after) ? 'equal' : 'different';
    }
}
