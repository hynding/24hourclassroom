<?php

use App\Enums\Role;
use App\Models\SiteSetting;
use App\Models\User;

function siteAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

test('only an admin can open or save site settings', function () {
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $this->actingAs(User::factory()->create(['role' => $role->value]));
        $this->get('/admin/site')->assertStatus(403);
        $this->patch('/admin/site', ['name' => 'X', 'registration_open' => true, 'banner_enabled' => false])->assertStatus(403);
    }
    $this->app['auth']->forgetGuards();
    $this->get('/admin/site')->assertRedirect('/login');

    expect(SiteSetting::current()->name)->toBe('24 Hour Classroom');
});

test('the edit page carries the raw columns, drafts included', function () {
    // A config()-based edit would null both drafts; the admin is editing them.
    SiteSetting::current()->update([
        'name' => 'Night School', 'tagline' => 'After dark',
        'registration_open' => true, 'registration_message' => 'Not yet.',
        'banner_enabled' => false, 'banner_text' => 'Soon',
    ]);
    $this->actingAs(siteAdmin());

    $this->get('/admin/site')->assertOk()->assertInertia(fn ($page) => $page
        ->component('admin/site')
        ->where('site.name', 'Night School')
        ->where('site.tagline', 'After dark')
        ->where('site.registration_open', true)
        ->where('site.registration_message', 'Not yet.')
        ->where('site.banner_enabled', false)
        ->where('site.banner_text', 'Soon')
        ->where('site.max_materials_per_teacher', null)
        ->where('defaults.max_materials_per_teacher', 100));
});

test('a round trip changes the public config', function () {
    $this->actingAs(siteAdmin());

    $this->patch('/admin/site', [
        'name' => 'Night School', 'tagline' => 'After dark',
        'registration_open' => false, 'registration_message' => 'Closed.',
        'banner_enabled' => true, 'banner_text' => 'Hello',
    ])->assertRedirect();

    $this->getJson('/api/site')
        ->assertJsonPath('identity.name', 'Night School')
        ->assertJsonPath('registration.message', 'Closed.')
        ->assertJsonPath('banner.text', 'Hello');
});

test('every rule', function (array $body, string $field) {
    $this->actingAs(siteAdmin());
    $valid = ['name' => 'Ok', 'tagline' => null, 'registration_open' => true, 'registration_message' => null, 'banner_enabled' => false, 'banner_text' => null];

    $this->patch('/admin/site', array_merge($valid, $body))->assertSessionHasErrors($field);
})->with([
    'name required' => [['name' => ''], 'name'],
    'name 60' => [['name' => str_repeat('a', 61)], 'name'],
    'tagline 160' => [['tagline' => str_repeat('a', 161)], 'tagline'],
    'registration_open boolean' => [['registration_open' => 'maybe'], 'registration_open'],
    'message 300' => [['registration_message' => str_repeat('a', 301)], 'registration_message'],
    'banner_enabled boolean' => [['banner_enabled' => 'maybe'], 'banner_enabled'],
    'banner text required when enabled' => [['banner_enabled' => true, 'banner_text' => null], 'banner_text'],
    'banner text required when enabled as a form value' => [['banner_enabled' => '1', 'banner_text' => ''], 'banner_text'],
    'banner text 300' => [['banner_enabled' => true, 'banner_text' => str_repeat('a', 301)], 'banner_text'],
    'file cap integer' => [['max_materials_per_teacher' => 'lots'], 'max_materials_per_teacher'],
    'file cap at least 1' => [['max_materials_per_teacher' => 0], 'max_materials_per_teacher'],
    'file cap at most 10000' => [['max_materials_per_teacher' => 10001], 'max_materials_per_teacher'],
    'file cap whole number' => [['max_materials_per_teacher' => 2.5], 'max_materials_per_teacher'],
    'contact email is an email' => [['contact_email' => 'not an address'], 'contact_email'],
    'contact email 191' => [['contact_email' => str_repeat('a', 180).'@example.org'], 'contact_email'],
]);

test('the contact email is public in the site config, and blank shows none', function () {
    $this->actingAs(siteAdmin());
    $base = ['name' => 'Ok', 'tagline' => null, 'registration_open' => true, 'registration_message' => null, 'banner_enabled' => false, 'banner_text' => null];

    $this->patch('/admin/site', $base + ['contact_email' => 'hello@example.org'])->assertRedirect()->assertSessionHasNoErrors();
    $this->get('/admin/site')->assertInertia(fn ($page) => $page->where('site.contact_email', 'hello@example.org'));
    $this->getJson('/api/site')->assertJsonPath('contact.email', 'hello@example.org');

    $this->patch('/admin/site', $base + ['contact_email' => ''])->assertRedirect();
    expect(SiteSetting::current()->contact_email)->toBeNull();
});

test('blank strings store null', function () {
    $this->actingAs(siteAdmin());

    $this->patch('/admin/site', ['name' => 'Ok', 'tagline' => '   ', 'registration_open' => true, 'registration_message' => '', 'banner_enabled' => false, 'banner_text' => ' '])
        ->assertRedirect()->assertSessionHasNoErrors();

    $row = SiteSetting::current();
    expect($row->tagline)->toBeNull()->and($row->registration_message)->toBeNull()->and($row->banner_text)->toBeNull();
});

test('the file cap set here governs uploads, and blank falls back to the server default', function () {
    $this->actingAs(siteAdmin());
    $base = ['name' => 'Ok', 'tagline' => null, 'registration_open' => true, 'registration_message' => null, 'banner_enabled' => false, 'banner_text' => null];

    $this->patch('/admin/site', $base + ['max_materials_per_teacher' => 250])->assertRedirect()->assertSessionHasNoErrors();
    expect(SiteSetting::current()->max_materials_per_teacher)->toBe(250)
        ->and(\App\Support\MaterialQuota::maxFiles())->toBe(250);

    $this->get('/admin/site')->assertInertia(fn ($page) => $page->where('site.max_materials_per_teacher', 250));

    $this->patch('/admin/site', $base + ['max_materials_per_teacher' => ''])->assertRedirect()->assertSessionHasNoErrors();
    expect(SiteSetting::current()->max_materials_per_teacher)->toBeNull()
        ->and(\App\Support\MaterialQuota::maxFiles())->toBe(100);
});

test('a rejected file cap is reported in the words the form uses', function () {
    $this->actingAs(siteAdmin());

    $this->patch('/admin/site', ['name' => 'Ok', 'registration_open' => true, 'banner_enabled' => false, 'max_materials_per_teacher' => 0])
        ->assertSessionHasErrors(['max_materials_per_teacher' => 'The files per teacher field must be at least 1.']);
});
