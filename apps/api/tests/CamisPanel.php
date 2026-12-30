<?php

declare(strict_types=1);

// Helpers for camis's panel tests — hand-written. camis seeds this once and never overwrites it:
// make them build the users and records this app's own rules expect.

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

if (! function_exists('camisPanelUser')) {
    /** A user holding $role who passes every check the panel's middleware makes but the role's. */
    function camisPanelUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }
}

if (! function_exists('camisPanelRefusedAdmins')) {
    /**
     * Admins this app's middleware turns away (unverified, deactivated), each made by a closure.
     *
     * @return array<string, Closure(): User>
     */
    function camisPanelRefusedAdmins(): array
    {
        // The panel's middleware is the old admin's: verified, then active, then admin.
        return [
            'an unverified admin' => fn (): User => User::factory()->unverified()->create(['role' => 'admin']),
            'a deactivated admin' => function (): User {
                $admin = User::factory()->create(['role' => 'admin']);
                // forceFill: deactivated_at is not mass assignable.
                $admin->forceFill(['deactivated_at' => now()])->save();

                return $admin;
            },
        ];
    }
}

if (! function_exists('camisPanelRecord')) {
    /**
     * An entry of $model for an action to be refused on.
     *
     * @param  class-string<Model>  $model
     */
    function camisPanelRecord(string $model): Model
    {
        return $model::factory()->create();
    }
}
