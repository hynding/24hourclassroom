<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Who an admin may act on. An allowlist, not `!== Admin` (CLAUDE.md, the
 * recurring defect class): a fourth role is refused by default. Admin
 * accounts are provisioned and demoted from the shell (user:promote,
 * user:demote), so a stolen admin session cannot remove or silence another
 * admin. The self clause is defence in depth -- the actor is always an
 * admin, so the allowlist already excludes them. The actor may also be an
 * admin account apart from the site's users (the API rebuilt on camis),
 * who is never one of the people acted on.
 */
final class AdminTarget
{
    public static function isActionable(Authenticatable $actor, User $target): bool
    {
        return ! ($actor instanceof User && $target->id === $actor->id)
            && in_array($target->role, Role::selfAssignable(), true);
    }

    public static function assertActionable(Authenticatable $actor, User $target): void
    {
        abort_if(! self::isActionable($actor, $target), 403);
    }
}
