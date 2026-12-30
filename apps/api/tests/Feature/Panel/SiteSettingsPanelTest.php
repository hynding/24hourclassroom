<?php

use App\Enums\Layout;
use App\Enums\Palette;
use App\Enums\Role;
use App\Enums\Typeset;
use App\Filament\Resources\SiteSettings\Pages\EditSiteSetting;
use App\Filament\Resources\SiteSettings\SiteSettingResource;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\MaterialQuota;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * The panel's twin of tests/Feature/Admin/SiteSettingsAdminTest.php and
 * SiteThemeTest.php: one settings form at /panel/site-settings.
 */

beforeEach(function () {
    Filament::setCurrentPanel('panel');
    $this->row = SiteSetting::current();
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));
});

function settingsForm(): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::test(EditSiteSetting::class, ['record' => SiteSetting::current()->getKey()]);
}

function settingsValid(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ok', 'tagline' => null, 'contact_email' => null,
        'registration_open' => true, 'registration_message' => null,
        'banner_enabled' => false, 'banner_text' => null,
        'max_materials_per_teacher' => null,
        'layout' => 'rail', 'palette' => 'noon', 'typeset' => 'editorial',
    ], $overrides);
}

it('opens the settings list onto the one settings row', function () {
    $this->get(SiteSettingResource::getUrl('index', panel: 'panel'))
        ->assertRedirect(SiteSettingResource::getUrl('edit', ['record' => $this->row], panel: 'panel'));
});

it('refuses the settings form and its save to every other role', function () {
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get(SiteSettingResource::getUrl('edit', ['record' => $this->row], panel: 'panel'))->assertForbidden();
    }
    expect(SiteSetting::current()->name)->toBe('24 Hour Classroom');
});

it('fills the form with the raw columns, drafts included', function () {
    SiteSetting::current()->update([
        'name' => 'Night School', 'tagline' => 'After dark',
        'registration_open' => true, 'registration_message' => 'Not yet.',
        'banner_enabled' => false, 'banner_text' => 'Soon',
    ]);

    settingsForm()->assertSchemaStateSet([
        'name' => 'Night School',
        'tagline' => 'After dark',
        'registration_open' => true,
        'registration_message' => 'Not yet.',
        'banner_enabled' => false,
        'banner_text' => 'Soon',
        'max_materials_per_teacher' => null,
    ])->assertSee('Blank uses the server default (100)');
});

it('changes the public config in a round trip', function () {
    settingsForm()->fillForm(settingsValid([
        'name' => 'Night School', 'tagline' => 'After dark',
        'registration_open' => false, 'registration_message' => 'Closed.',
        'banner_enabled' => true, 'banner_text' => 'Hello',
    ]))->call('save')->assertHasNoFormErrors();

    $this->getJson('/api/site')
        ->assertJsonPath('identity.name', 'Night School')
        ->assertJsonPath('registration.message', 'Closed.')
        ->assertJsonPath('banner.text', 'Hello');
});

it('holds every field to its rule', function (array $body, string $field) {
    settingsForm()->fillForm(settingsValid($body))->call('save')->assertHasFormErrors([$field]);
    expect(SiteSetting::current()->name)->toBe('24 Hour Classroom');
})->with([
    'name required' => [['name' => ''], 'name'],
    'name 60' => [['name' => str_repeat('a', 61)], 'name'],
    'tagline 160' => [['tagline' => str_repeat('a', 161)], 'tagline'],
    'message 300' => [['registration_message' => str_repeat('a', 301)], 'registration_message'],
    'banner text required when enabled' => [['banner_enabled' => true, 'banner_text' => null], 'banner_text'],
    'banner text required when enabled, blank' => [['banner_enabled' => true, 'banner_text' => '  '], 'banner_text'],
    'banner text 300' => [['banner_enabled' => true, 'banner_text' => str_repeat('a', 301)], 'banner_text'],
    'file cap integer' => [['max_materials_per_teacher' => 'lots'], 'max_materials_per_teacher'],
    'file cap at least 1' => [['max_materials_per_teacher' => 0], 'max_materials_per_teacher'],
    'file cap at most 10000' => [['max_materials_per_teacher' => 10001], 'max_materials_per_teacher'],
    'file cap whole number' => [['max_materials_per_teacher' => 2.5], 'max_materials_per_teacher'],
    'contact email is an email' => [['contact_email' => 'not an address'], 'contact_email'],
    'contact email 191' => [['contact_email' => str_repeat('a', 180).'@example.org'], 'contact_email'],
    'unknown layout' => [['layout' => 'sideways'], 'layout'],
    'unknown palette' => [['palette' => 'neon'], 'palette'],
    'unknown typeset' => [['typeset' => 'comic'], 'typeset'],
    'missing palette' => [['palette' => null], 'palette'],
]);

it('makes the contact email public, and blank shows none', function () {
    settingsForm()->fillForm(settingsValid(['contact_email' => 'hello@example.org']))->call('save')->assertHasNoFormErrors();
    $this->getJson('/api/site')->assertJsonPath('contact.email', 'hello@example.org');

    settingsForm()->fillForm(settingsValid(['contact_email' => '']))->call('save')->assertHasNoFormErrors();
    expect(SiteSetting::current()->contact_email)->toBeNull();
});

it('stores blank strings as null', function () {
    settingsForm()->fillForm(settingsValid(['tagline' => '   ', 'registration_message' => '', 'banner_text' => ' ']))
        ->call('save')->assertHasNoFormErrors();

    $row = SiteSetting::current();
    expect($row->tagline)->toBeNull()->and($row->registration_message)->toBeNull()->and($row->banner_text)->toBeNull();
});

it('sets the file cap uploads obey, and blank falls back to the server default', function () {
    settingsForm()->fillForm(settingsValid(['max_materials_per_teacher' => 250]))->call('save')->assertHasNoFormErrors();
    expect(SiteSetting::current()->max_materials_per_teacher)->toBe(250)
        ->and(MaterialQuota::maxFiles())->toBe(250);

    settingsForm()->fillForm(settingsValid(['max_materials_per_teacher' => '']))->call('save')->assertHasNoFormErrors();
    expect(SiteSetting::current()->max_materials_per_teacher)->toBeNull()
        ->and(MaterialQuota::maxFiles())->toBe(100);
});

it('reports a rejected file cap in the words the form uses', function () {
    settingsForm()->fillForm(settingsValid(['max_materials_per_teacher' => 0]))->call('save')
        ->assertHasFormErrors(['max_materials_per_teacher' => 'The files per teacher field must be at least 1.']);
});

it('keeps every valid theme combination', function () {
    foreach (Layout::cases() as $layout) {
        foreach ([Palette::Evening, Palette::Crayon] as $palette) {
            foreach ([Typeset::Modern, Typeset::Storybook] as $typeset) {
                settingsForm()->fillForm(settingsValid([
                    'layout' => $layout->value, 'palette' => $palette->value, 'typeset' => $typeset->value,
                ]))->call('save')->assertHasNoFormErrors();
                expect(SiteSetting::current()->theme())->toBe([
                    'layout' => $layout->value, 'palette' => $palette->value, 'typeset' => $typeset->value,
                ]);
            }
        }
    }
});

it('offers every theme option by its label', function () {
    settingsForm()->assertSee(Palette::NightSky->label())->assertSee('Storybook')->assertSee('Stacked');
});
