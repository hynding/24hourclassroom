<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SiteSetting;
use App\Models\User;
use App\Filament\CamisPanel\PanelRole;

class SiteSettingPolicy
{
    public function create(User $user): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function delete(User $user, SiteSetting $record): bool
    {
        return false;
    }

    public function viewAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function view(User $user, SiteSetting $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function updateAny(User $user): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }

    public function update(User $user, SiteSetting $record): bool
    {
        return in_array(PanelRole::of($user), ['admin'], true);
    }
}
