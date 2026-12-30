<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\User;
use App\Services\AccountDeleter;
use App\Support\AdminMessages;
use App\Support\AdminMetrics;
use App\Support\AdminTarget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Only a deactivated account, once its email is typed (the form checks it). */
final class DeleteAccount implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var User $record */
        /** @var User $user */
        // The policy's condition, asked again through the app's own rule (never yourself, never an admin).
        if (! AdminTarget::isActionable($user, $record)) {
            throw new ActionRefused('This account cannot be changed here.');
        }
        if ($record->isActive()) {
            throw new ActionRefused(AdminMessages::DEACTIVATE_FIRST);
        }
        if (! AccountDeleter::delete($record)) {
            throw new ActionRefused(AdminMessages::ALREADY_DELETING);
        }
        Log::info('Admin deleted an account', ['admin_id' => $user->getAuthIdentifier(), 'user_id' => $record->id, 'email' => $record->email]);
        Cache::forget(AdminMetrics::CACHE_KEY);

        return 'Account deleted.';
    }
}
