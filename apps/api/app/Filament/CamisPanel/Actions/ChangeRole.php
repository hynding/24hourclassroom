<?php

declare(strict_types=1);

namespace App\Filament\CamisPanel\Actions;

use App\Enums\Role;
use App\Filament\CamisPanel\ActionRefused;
use App\Filament\CamisPanel\Contracts\AdminAction;
use App\Models\User;
use App\Support\AdminMetrics;
use App\Support\AdminTarget;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

// Ring 2 action — hand-written. camis seeds this once and never overwrites it.
/** Any self-assignable role; admin is granted by hand only. */
final class ChangeRole implements AdminAction
{
    public function handle(Model $record, array $input, Authenticatable $user): ?string
    {
        /** @var User $record */
        /** @var User $user */
        // The policy's condition, asked again through the app's own rule (never yourself, never an admin).
        if (! AdminTarget::isActionable($user, $record)) {
            throw new ActionRefused('This account cannot be changed here.');
        }
        $role = Role::tryFrom((string) ($input['role'] ?? ''));
        if ($role === null || ! in_array($role, Role::selfAssignable(), true)) {
            throw new ActionRefused('Pick one of the roles offered.');
        }
        $record->update(['role' => $role]);
        Cache::forget(AdminMetrics::CACHE_KEY);

        return "{$record->name} is now a {$role->label()}.";
    }
}
