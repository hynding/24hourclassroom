<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Ai\GenerationCanceller;
use App\Ai\TeardownOutcome;
use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\Generation;
use App\Support\AdminMetrics;
use App\Support\GenerationMessages;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Cleans up a finished run's leftover session and files, as the old admin. */
final class RetryTeardown implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Generation $record */
        $outcome = app(GenerationCanceller::class)->retryTeardown($record);
        if ($outcome === TeardownOutcome::Busy) {
            throw new ActionRefused(GenerationMessages::BUSY);
        }
        if ($outcome === TeardownOutcome::NothingToDo) {
            return GenerationMessages::NO_LEFTOVERS;
        }
        Cache::forget(AdminMetrics::CACHE_KEY);

        return $record->refresh()->hasLeftovers() ? GenerationMessages::LEFTOVERS_REMAIN : 'Cleanup done.';
    }
}
