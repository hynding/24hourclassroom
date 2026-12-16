<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Math\Params;
use App\Support\QuestionRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Three sample draws of a question with randomized numbers, for the editor's
 * preview: the author sees what students will see before saving. Writes
 * nothing; authors only.
 */
class QuestionPreviewController extends Controller
{
    public const SAMPLES = 3;

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->role->authors(), 403);

        // Reuse the save rules on a one-question list, so the messages match.
        $data = $request->validate(QuestionRules::rules() + ['questions' => ['required', 'array', 'size:1']]);
        $q = $data['questions'][0];
        if ($error = QuestionRules::shapeError($q)) {
            throw ValidationException::withMessages(['questions.0' => $error]);
        }
        if (empty($q['params'])) {
            return response()->json(['samples' => []]);
        }

        $samples = [];
        for ($i = 1; $i <= self::SAMPLES; $i++) {
            $values = Params::draw($q['params'], 'preview-'.$i.'-'.mt_rand());
            $drawn = Params::fillFields($q, $values);
            $samples[] = [
                'values' => array_map(fn ($v) => Params::format((float) $v), $values),
                'prompt' => $drawn['prompt'],
                'stimulus' => $drawn['stimulus'] ?? null,
                'options' => $drawn['options'] ?? null,
                'answer' => $drawn['answer'],
            ];
        }

        return response()->json(['samples' => $samples]);
    }
}
