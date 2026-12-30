<?php

declare(strict_types=1);

// Helpers for camis's panel tests — hand-written. camis seeds this once and never overwrites it:
// make them build the users and records this app's own rules expect.

use App\Models\Comment;
use App\Models\Connection;
use App\Models\Follow;
use App\Models\UrlSlug;
use App\Models\User;
use Illuminate\Support\Str;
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
        // Comments, slugs, follows and connections have no factories: build them as the app does.
        return match ($model) {
            Comment::class => Comment::forceCreate(['user_id' => User::factory()->create(['role' => 'student'])->id, 'body' => 'A comment', 'status' => 'approved']),
            UrlSlug::class => UrlSlug::forceCreate(['kind' => 'teacher', 'scope_id' => 0, 'slug' => 'handle-'.Str::lower(Str::random(8)), 'user_id' => User::factory()->create(['role' => 'teacher'])->id, 'status' => 'pending']),
            Follow::class => Follow::create(['follower_id' => User::factory()->create()->id, 'followed_id' => User::factory()->create(['role' => 'teacher'])->id]),
            Connection::class => Connection::create(['requester_id' => ($a = User::factory()->create(['role' => 'teacher']))->id, 'addressee_id' => ($b = User::factory()->create(['role' => 'student']))->id, 'status' => 'accepted', 'pair_key' => Connection::pairKey($a->id, $b->id)]),
            default => $model::factory()->create(),
        };
    }
}
