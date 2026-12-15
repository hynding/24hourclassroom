<?php

use App\Enums\Palette;
use App\Models\User;

test('a signed-in person picks a look, sees it on /api/user, and can go back to the site look', function () {
    $user = User::factory()->create(['role' => 'student']);

    $this->actingAs($user)->putJson('/api/profile/look', ['look' => 'crayon'])
        ->assertOk()->assertExactJson(['look' => 'crayon']);
    expect($user->fresh()->look)->toBe(Palette::Crayon);
    $this->actingAs($user)->getJson('/api/user')->assertJsonPath('look', 'crayon');

    $this->actingAs($user)->putJson('/api/profile/look', ['look' => null])
        ->assertOk()->assertExactJson(['look' => null]);
    expect($user->fresh()->look)->toBeNull();
});

test('an unverified person may pick a look too: it only changes what they see', function () {
    $user = User::factory()->unverified()->create(['role' => 'teacher']);

    $this->actingAs($user)->putJson('/api/profile/look', ['look' => 'arcade'])->assertOk();
    expect($user->fresh()->look)->toBe(Palette::Arcade);
});

test('every role can pick every look', function () {
    foreach (\App\Enums\Role::cases() as $role) {
        $user = User::factory()->create(['role' => $role->value]);
        foreach (Palette::cases() as $look) {
            $this->actingAs($user)->putJson('/api/profile/look', ['look' => $look->value])->assertOk();
        }
        expect($user->fresh()->look)->toBe(Palette::cases()[count(Palette::cases()) - 1]);
    }
});

test('an unknown look or a missing field is a 422 and changes nothing', function () {
    $user = User::factory()->create(['role' => 'student', 'look' => 'night-sky']);

    $this->actingAs($user)->putJson('/api/profile/look', ['look' => 'neon'])->assertStatus(422);
    $this->actingAs($user)->putJson('/api/profile/look', [])->assertStatus(422);
    expect($user->fresh()->look)->toBe(Palette::NightSky);
});

test('a guest gets 401 and a deactivated person is signed out (401) and cannot change their look', function () {
    $this->putJson('/api/profile/look', ['look' => 'crayon'])->assertStatus(401);

    $user = User::factory()->create(['role' => 'student', 'deactivated_at' => now()]);
    $this->actingAs($user)->putJson('/api/profile/look', ['look' => 'crayon'])->assertStatus(401);
    expect($user->fresh()->look)->toBeNull();
});
