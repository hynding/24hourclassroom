<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Follow;
use App\Models\User;
use App\Filament\CamisPanel\PanelRole;

class FollowPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function delete(User $user, Follow $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, Follow $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, Follow $record): bool
    {
        return false;
    }

    public function removeAction(User $user, Follow $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }
}
