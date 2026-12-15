<?php

namespace App\Http\Controllers\Api;

use App\Enums\Palette;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Looks;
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

    /**
     * The look a guardian chose for a connected student. Every reason a
     * caller may not see it is the same 404, as for the student's scores.
     */
    public function showForStudent(Request $request, User $user): JsonResponse
    {
        abort_unless(Looks::mayChooseFor($request->user(), $user), 404);

        return response()->json($this->forStudent($request->user(), $user));
    }

    /** Sets (or clears, with null) the look a guardian chose for a student. */
    public function updateForStudent(Request $request, User $user): JsonResponse
    {
        abort_unless(Looks::mayChooseFor($request->user(), $user), 404);
        $validated = $request->validate([
            'look' => ['present', 'nullable', Rule::enum(Palette::class)],
        ]);

        $user->guardian_look = $validated['look'];
        $user->guardian_look_by = $validated['look'] === null ? null : $request->user()->id;
        $user->save();

        return response()->json($this->forStudent($request->user(), $user));
    }

    /**
     * What the guardian page shows: the look a guardian chose (any of the
     * student's guardians: the latest choice stands), and whether the
     * student has picked their own, which wins over it.
     *
     * @return array{look: ?string, chosen_by_you: bool, student_has_own: bool}
     */
    private function forStudent(User $guardian, User $student): array
    {
        return [
            'look' => $student->guardian_look?->value,
            'chosen_by_you' => $student->guardian_look !== null && $student->guardian_look_by === $guardian->id,
            'student_has_own' => $student->look !== null,
        ];
    }
}
