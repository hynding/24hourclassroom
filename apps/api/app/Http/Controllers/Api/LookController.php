<?php

namespace App\Http\Controllers\Api;

use App\Enums\Palette;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A person's own look. Every signed-in, active person may choose one,
 * verified or not: it only changes what they see.
 */
class LookController extends Controller
{
    public function updateOwn(Request $request): JsonResponse
    {
        // Rule::enum is safe here, as for the site theme: no look is privileged.
        $validated = $request->validate([
            'look' => ['present', 'nullable', Rule::enum(Palette::class)],
        ]);

        $user = $request->user();
        $user->look = $validated['look'];
        $user->save();

        return response()->json(['look' => $user->look?->value]);
    }
}
