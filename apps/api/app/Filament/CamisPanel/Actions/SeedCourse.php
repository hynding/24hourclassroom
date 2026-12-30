<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\PageAction;
use App\Models\User;
use App\Support\CourseSeedDesk;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Validation\ValidationException;

// Ring 2 page action — hand-written. camis seeds this once and never overwrites it.
/** Starts one background seed for a teacher, by the same rules as the old admin. */
final class SeedCourse implements PageAction
{
    public function handle(array $input, Authenticatable $user): ?string
    {
        /** @var User $user */
        try {
            $result = app(CourseSeedDesk::class)->start(trim((string) ($input['course'] ?? '')), trim((string) ($input['teacher'] ?? '')), $user);
        } catch (ValidationException $invalid) {
            throw new ActionRefused(collect($invalid->errors())->flatten()->first() ?? 'That seed cannot start.');
        }
        if (! $result['started']) {
            throw new ActionRefused($result['notice']);
        }

        return $result['notice'];
    }
}
