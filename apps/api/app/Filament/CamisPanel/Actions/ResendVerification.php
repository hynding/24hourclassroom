<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\User;
use App\Support\AdminMessages;
use App\Support\AdminTarget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Sends the verification email again, unless the address is verified. */
final class ResendVerification implements AdminAction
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
        $record->sendEmailVerificationNotification();

        return 'Verification email sent.';
    }
}
