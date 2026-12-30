<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\User;
use App\Notifications\ProfileModerated;
use App\Support\AdminTarget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Clears the bio, specialties and avatar, and tells them. */
final class ClearProfile implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var User $record */
        /** @var User $user */
        // The policy's condition, asked again through the app's own rule (never yourself, never an admin).
        if (! AdminTarget::isActionable($user, $record)) {
            throw new ActionRefused('This account cannot be changed here.');
        }
        $profile = $record->profile;
        if ($profile !== null) {
            if ($profile->avatar_path) {
                Storage::disk('public')->delete($profile->avatar_path);
            }
            // forceFill: avatar_path is deliberately not mass assignable.
            $profile->forceFill(['bio' => null, 'specialties' => null, 'avatar_path' => null])->save();
        }
        $record->notify(new ProfileModerated);

        return 'Profile content cleared.';
    }
}
