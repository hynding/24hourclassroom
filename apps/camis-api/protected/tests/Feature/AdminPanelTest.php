<?php

declare(strict_types=1);

use App\Enums\Visibility;
use App\Filament\Pages\Analytics;
use App\Filament\Pages\CourseAddresses;
use App\Filament\Pages\SeededCourses;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Filament\Resources\Tests\Pages\ListTests;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\TestsRelationManager;
use App\Filament\Widgets\UserActivity;
use App\Models\AdminUser;
use App\Models\Comment;
use App\Models\User;
use App\Notifications\TestModerated;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
 * The old site's admin panel (apps/api's /panel, its IR ported into camis.json) as this app's
 * Content Manager serves it: an admin account apart from the site's people, holding the
 * super-admin role with the old admin role's grants, runs the same hand-written handlers.
 */

beforeEach(function () {
    Notification::fake();
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    $this->admin = AdminUser::forceCreate(['firstname' => 'Ada', 'email' => 'ada@example.test', 'is_active' => true]);
    $this->admin->assignRole('super-admin');
    $this->actingAs($this->admin, 'admin');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('lists people with their role and deactivates one, never another admin', function () {
    $teacher = aTeacher(['name' => 'Ann Archer']);
    $siteAdmin = User::factory()->create(['role' => 'admin', 'name' => 'Old Admin']);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$teacher, $siteAdmin])
        ->assertTableColumnExists('role')
        ->searchTable('archer')->assertCanSeeTableRecords([$teacher])->assertCanNotSeeTableRecords([$siteAdmin]);

    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('deactivate')->table($siteAdmin))
        ->callAction(TestAction::make('deactivate')->table($teacher));

    expect($teacher->fresh()->deactivated_at)->not->toBeNull()
        ->and($teacher->fresh()->blocked)->toBeTrue();
    Livewire::test(ListUsers::class)->filterTable('deactivated')
        ->assertCanSeeTableRecords([$teacher])->assertCanNotSeeTableRecords([$siteAdmin]);
});

it("opens a person's page with their activity and their tests", function () {
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher);

    Livewire::test(ViewUser::class, ['record' => $teacher->getKey()])->assertOk()->assertSee($teacher->email);
    Livewire::test(UserActivity::class, ['record' => $teacher])->assertOk();
    Livewire::test(TestsRelationManager::class, ['ownerRecord' => $teacher, 'pageClass' => ViewUser::class])
        ->assertCanSeeTableRecords([$test]);
});

it('unpublishes a public test from the content list and tells its author', function () {
    $teacher = aTeacher();
    $test = aTestWithQuestions($teacher, attrs: ['visibility' => Visibility::Public, 'published_at' => now()]);

    Livewire::test(ListTests::class)->callAction(TestAction::make('unpublish')->table($test));

    expect($test->fresh()->visibility)->toBe(Visibility::Private);
    Notification::assertSentTo($teacher, TestModerated::class);
});

it("approves a pending comment on a public course's discussion", function () {
    $teacher = aTeacher();
    $course = aCourse($teacher, attrs: ['visibility' => Visibility::Public]);
    $comment = Comment::query()->forceCreate([
        'user_id' => aStudent()->id, 'course_id' => $course->id, 'body' => 'When is the quiz?', 'status' => 'pending',
    ]);

    Livewire::test(ListComments::class)->callAction(TestAction::make('approve')->table($comment));

    expect($comment->fresh()->status->value)->toBe('approved');
});

it("opens the old admin's pages", function () {
    Livewire::test(SeededCourses::class)->assertOk();
    Livewire::test(Analytics::class)->assertOk();
    Livewire::test(CourseAddresses::class)->assertOk();
});

it('refuses the panel to an admin account without the role', function () {
    $other = AdminUser::forceCreate(['firstname' => 'Bo', 'email' => 'bo@example.test', 'is_active' => true]);
    $this->actingAs($other, 'admin');

    $this->get('/admin/users')->assertForbidden();
});
