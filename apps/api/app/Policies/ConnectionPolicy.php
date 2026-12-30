<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Connection;
use App\Models\User;
use App\Filament\CamisPanel\PanelRole;

class ConnectionPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function delete(User $user, Connection $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, Connection $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, Connection $record): bool
    {
        return false;
    }

    public function removeAction(User $user, Connection $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }
}
