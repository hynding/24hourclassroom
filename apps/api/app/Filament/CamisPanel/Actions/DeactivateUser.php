<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\User;
use App\Support\AdminMetrics;
use App\Support\AdminTarget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Reversible: the first stop for every case delete is reached for. */
final class DeactivateUser implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var User $record */
        /** @var User $user */
        // The policy's condition, asked again through the app's own rule (never yourself, never an admin).
        if (! AdminTarget::isActionable($user, $record)) {
            throw new ActionRefused('This account cannot be changed here.');
        }
        // forceFill: deactivated_at is deliberately not mass assignable.
        $record->forceFill(['deactivated_at' => now()])->save();
        Cache::forget(AdminMetrics::CACHE_KEY);

        return "{$record->name} is deactivated.";
    }
}
