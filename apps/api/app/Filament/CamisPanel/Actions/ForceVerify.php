<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\User;
use App\Support\AdminMessages;
use App\Support\AdminMetrics;
use App\Support\AdminTarget;
use Illuminate\Auth\Events\Verified;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Marks the address verified; deactivation is left alone (Reactivate is its own action). */
final class ForceVerify implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var User $record */
        /** @var User $user */
        // The policy's condition, asked again through the app's own rule (never yourself, never an admin).
        if (! AdminTarget::isActionable($user, $record)) {
            throw new ActionRefused('This account cannot be changed here.');
        }
        if ($record->hasVerifiedEmail()) {
            return AdminMessages::ALREADY_VERIFIED;
        }
        $record->markEmailAsVerified();
        event(new Verified($record));
        Log::info('Admin force-verified a user', ['admin_id' => $user->getAuthIdentifier(), 'user_id' => $record->id]);
        Cache::forget(AdminMetrics::CACHE_KEY);

        return 'Email marked verified.';
    }
}
