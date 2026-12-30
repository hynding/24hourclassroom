<?php

namespace App\Support;

use App\Enums\Role;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * COPPA: a role that screens age (Role::screensAge) asks birth month and year at sign-up and
 * refuses anyone who may be under 13. A month counts as its last day. The answer is checked
 * and never stored.
 */
final class AgeScreen
{
    public const MIN_AGE = 13;

    public const UNDER_AGE = 'You need to be 13 or older to make your own account. Ask your teacher or a parent about other ways to use the site.';

    public const ASK = 'Choose the month and year you were born.';

    /** The refusal, or null when the role may sign up with this answer. */
    public static function refusal(Role $role, ?int $month, ?int $year, ?CarbonImmutable $today = null): ?string
    {
        if (! $role->screensAge()) {
            return null;
        }
        $today ??= CarbonImmutable::now();
        if ($month === null || $month < 1 || $month > 12 || $year === null || $year < $today->year - 120 || $year > $today->year) {
            return self::ASK;
        }

        return self::oldEnough($year, $month, $today) ? null : self::UNDER_AGE;
    }

    /** The old API's request rules, kept for the code that still reads the form's snake_case keys. */
    public static function rules(): array
    {
        $year = (int) now()->year;

        return [
            'birth_month' => ['nullable', 'integer', 'between:1,12'],
            'birth_year' => ['nullable', 'integer', 'between:'.($year - 120).','.$year],
        ];
    }

    public static function assertAllowed(Request $request, Role $role): void
    {
        $refusal = self::refusal($role, $request->integer('birth_month') ?: null, $request->integer('birth_year') ?: null);
        if ($refusal !== null) {
            throw ValidationException::withMessages(['birth_year' => [$refusal]]);
        }
    }

    public static function oldEnough(int $year, int $month, ?CarbonImmutable $today = null): bool
    {
        $today ??= CarbonImmutable::now();
        $thirteenth = CarbonImmutable::create($year + self::MIN_AGE, $month, 1)->endOfMonth()->startOfDay();

        return $today->startOfDay()->greaterThanOrEqualTo($thirteenth);
    }
}
