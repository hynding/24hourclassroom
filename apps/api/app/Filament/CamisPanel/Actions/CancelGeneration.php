<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Ai\CancelOutcome;
use App\Ai\GenerationCanceller;
use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\Generation;
use App\Notifications\GenerationModerated;
use App\Support\AdminMetrics;
use App\Support\GenerationMessages;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** As the old admin: the canceller stops the run; only this notifies the owner. */
final class CancelGeneration implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var Generation $record */
        $outcome = app(GenerationCanceller::class)->cancel($record, GenerationMessages::CANCELLED_BY_ADMIN);
        if ($outcome === CancelOutcome::Busy) {
            throw new ActionRefused(GenerationMessages::BUSY);
        }
        if ($outcome === CancelOutcome::AlreadyTerminal) {
            return GenerationMessages::ALREADY_FINISHED;
        }
        $record->user->notify(new GenerationModerated($record));
        Cache::forget(AdminMetrics::CACHE_KEY);

        return 'Generation cancelled.';
    }
}
