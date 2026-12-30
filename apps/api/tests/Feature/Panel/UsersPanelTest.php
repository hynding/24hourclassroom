<?php

use App\Enums\GenerationStatus;
use App\Enums\Role;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\RelationManagers\ConnectionsMadeRelationManager;
use App\Filament\Resources\Users\RelationManagers\FollowsReceivedRelationManager;
use App\Filament\Resources\Users\UserResource;
use App\Models\Connection;
use App\Models\Follow;
use App\Models\Generation;
use App\Models\Profile;
use App\Models\User;
use App\Notifications\IntegrationModerated;
use App\Notifications\ProfileModerated;
use App\Support\AdminMessages;
use App\Support\AdminMetrics;
use Filament\Facades\Filament;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * The panel's twin of tests/Feature/Admin/UserAdminTest.php and
 * AdminUserDetailTest.php: the user list, the user page and its actions.
 */

beforeEach(function () {
    Storage::fake(config('materials.disk'));
    Storage::fake('public');
    $this->fake = fakeAnthropic();
    Filament::setCurrentPanel('panel');
    $this->admin = User::factory()->create(['role' => Role::Admin, 'name' => 'Ada Admin']);
    $this->actingAs($this->admin);
});

function userPage(User $user): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::test(ViewUser::class, ['record' => $user->getKey()]);
}

it('lists users by name and searches name or email', function () {
    $ann = aTeacher(['name' => 'Ann Archer', 'email' => 'ann@example.com']);
    $bob = aStudent(['name' => 'Bob Baker', 'email' => 'bob@school.test']);

    Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$this->admin, $ann, $bob], inOrder: true);
    Livewire::test(ListUsers::class)->searchTable('archer')->assertCanSeeTableRecords([$ann])->assertCanNotSeeTableRecords([$bob]);
    Livewire::test(ListUsers::class)->searchTable('school.test')->assertCanSeeTableRecords([$bob])->assertCanNotSeeTableRecords([$ann]);
});

it('filters by role, unverified and deactivated', function () {
    $teacher = aTeacher();
    $unverified = User::factory()->unverified()->create(['role' => Role::Student]);
    $gone = aStudent();
    $gone->forceFill(['deactivated_at' => now()])->save();

    Livewire::test(ListUsers::class)->filterTable('role', 'teacher')->assertCanSeeTableRecords([$teacher])->assertCanNotSeeTableRecords([$unverified, $gone]);
    Livewire::test(ListUsers::class)->filterTable('unverified')->assertCanSeeTableRecords([$unverified])->assertCanNotSeeTableRecords([$teacher]);
    Livewire::test(ListUsers::class)->filterTable('deactivated')->assertCanSeeTableRecords([$gone])->assertCanNotSeeTableRecords([$teacher]);
});

it('opens a user page with their account, profile and key hint, never the key', function () {
    $teacher = aTeacher(['name' => 'Tess Teacher']);
    Profile::factory()->for($teacher)->create(['school' => 'Lincoln High', 'bio' => 'Rocks and minerals']);
    $key = withAnthropicKey($teacher)->apiKey();

    $this->get(UserResource::getUrl('view', ['record' => $teacher], panel: 'panel'))
        ->assertOk()->assertSee('Tess Teacher')->assertSee('Lincoln High')->assertSee('Rocks and minerals')
        ->assertDontSee($key);
});

it('moves a user between every self-assignable role, and offers admin nowhere', function () {
    $user = aStudent();
    foreach (Role::selfAssignable() as $role) {
        userPage($user)->callAction('changeRole', ['role' => $role->value])->assertHasNoActionErrors();
        expect($user->fresh()->role)->toBe($role);
    }

    userPage($user)->callAction('changeRole', ['role' => 'admin'])->assertHasActionErrors(['role']);
    expect($user->fresh()->role)->not->toBe(Role::Admin);
});

it('drops the dashboard cache on a role change', function () {
    Cache::put(AdminMetrics::CACHE_KEY, ['stale' => true]);
    userPage(aStudent())->callAction('changeRole', ['role' => 'teacher']);
    expect(Cache::has(AdminMetrics::CACHE_KEY))->toBeFalse();
});

it('keeps follows and connections through a role change', function () {
    $student = aStudent();
    $teacher = aTeacher();
    Follow::create(['follower_id' => $student->id, 'followed_id' => $teacher->id]);
    connectAccepted($teacher, $student);

    userPage($student)->callAction('changeRole', ['role' => 'tutor']);
    expect(Follow::count())->toBe(1)->and(Connection::count())->toBe(1);
});

it('deactivates and reactivates a user', function () {
    $user = aTeacher();
    userPage($user)->callAction('deactivate');
    expect($user->fresh()->isActive())->toBeFalse();

    userPage($user->fresh())->assertActionHidden('deactivate')->callAction('reactivate');
    expect($user->fresh()->isActive())->toBeTrue();
});

it('clears profile content and tells the user', function () {
    $user = aTeacher();
    $profile = Profile::factory()->for($user)->create(['bio' => 'Old bio', 'specialties' => 'Rocks']);
    $profile->forceFill(['avatar_path' => 'avatars/a.jpg'])->save();
    Storage::disk('public')->put('avatars/a.jpg', 'bytes');

    userPage($user)->callAction('clearProfile');

    expect($profile->fresh()->bio)->toBeNull()
        ->and($profile->fresh()->specialties)->toBeNull()
        ->and($profile->fresh()->avatar_path)->toBeNull()
        ->and($user->notifications()->first()->type)->toBe(ProfileModerated::class);
    Storage::disk('public')->assertMissing('avatars/a.jpg');
});

it('resends verification once and stops offering it to a verified user', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create(['role' => Role::Teacher]);

    userPage($user)->callAction('resendVerification')->assertNotified('Verification email sent.');
    Notification::assertSentToTimes($user, VerifyEmail::class, 1);

    $verified = aTeacher();
    userPage($verified)->assertActionHidden('resendVerification')->assertActionHidden('forceVerify');
});

it('force-verifies, fires Verified, leaves deactivation alone and drops the cache', function () {
    Event::fake([Verified::class]);
    $user = User::factory()->unverified()->create(['role' => Role::Student]);
    $user->forceFill(['deactivated_at' => now()])->save();
    Cache::put(AdminMetrics::CACHE_KEY, ['stale' => true]);

    userPage($user)->callAction('forceVerify');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($user->fresh()->isActive())->toBeFalse()
        ->and(Cache::has(AdminMetrics::CACHE_KEY))->toBeFalse();
    Event::assertDispatched(Verified::class);
});

it('removes an Anthropic key, cancelling live runs, and refuses a keyless account before any teardown', function () {
    $teacher = aTeacher();
    $key = withAnthropicKey($teacher)->apiKey();
    $live = Generation::factory()->for($teacher)->create(['session_id' => 'sesn_1']);

    userPage($teacher)->callAction('clearAnthropicKey')->assertNotified('Key removed. 1 live generation was cancelled.');
    expect($live->fresh()->status)->toBe(GenerationStatus::Cancelled)
        ->and($this->fake->calls['interrupt'][0])->toBe([$key, 'sesn_1'])
        ->and($teacher->notifications()->where('type', IntegrationModerated::class)->count())->toBe(1);

    $stillLive = Generation::factory()->for($teacher)->create(['session_id' => 'sesn_2']);
    $this->fake = fakeAnthropic();
    userPage($teacher)->callAction('clearAnthropicKey')->assertNotified(AdminMessages::NO_KEY);
    expect($this->fake->calls)->toBe([])
        ->and($stillLive->fresh()->status)->toBe(GenerationStatus::Running);
});

it('deletes only a deactivated account, once its email is typed', function () {
    $user = aTeacher(['email' => 'k@example.com']);
    userPage($user)->assertActionHidden('deleteAccount');

    $user->forceFill(['deactivated_at' => now()])->save();
    userPage($user)->callAction('deleteAccount', ['confirmation' => 'wrong@example.com'])->assertHasActionErrors(['confirmation']);
    expect(User::find($user->id))->not->toBeNull();

    userPage($user)->callAction('deleteAccount', ['confirmation' => '  k@example.com '])->assertHasNoActionErrors();
    expect(User::find($user->id))->toBeNull();
});

it('refuses every account action on an admin and on yourself', function () {
    $otherAdmin = User::factory()->create(['role' => Role::Admin]);
    $otherAdmin->forceFill(['deactivated_at' => now()])->save();
    $abilities = ['changeRoleAction', 'deactivateAction', 'reactivateAction', 'resendVerificationAction', 'forceVerifyAction', 'clearProfileAction', 'clearAnthropicKeyAction', 'deleteAccountAction'];

    foreach ([$otherAdmin, $this->admin] as $target) {
        foreach ($abilities as $ability) {
            expect(Gate::allows($ability, $target))->toBeFalse("{$ability} on {$target->email}");
        }
        userPage($target)->assertActionHidden('deactivate')->assertActionHidden('changeRole');
    }
});

it('refuses the user page and its actions to every other role', function () {
    $target = aStudent();
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get(UserResource::getUrl('view', ['record' => $target], panel: 'panel'))->assertForbidden();
        expect(Gate::forUser($user)->allows('deactivateAction', $target))->toBeFalse();
    }
});

it('removes a follow or a connection, silently, even when one party is an admin', function () {
    $teacher = aTeacher();
    $follow = Follow::create(['follower_id' => $this->admin->id, 'followed_id' => $teacher->id]);
    $other = Follow::create(['follower_id' => aStudent()->id, 'followed_id' => $teacher->id]);
    $connection = connectAccepted($teacher, aStudent());

    Livewire::test(FollowsReceivedRelationManager::class, ['ownerRecord' => $teacher, 'pageClass' => ViewUser::class])
        ->assertCanSeeTableRecords([$follow, $other])
        ->callTableAction('remove', $follow);
    Livewire::test(ConnectionsMadeRelationManager::class, ['ownerRecord' => $teacher, 'pageClass' => ViewUser::class])
        ->callTableAction('remove', $connection);

    expect(Follow::find($follow->id))->toBeNull()
        ->and(Follow::find($other->id))->not->toBeNull()
        ->and(Connection::find($connection->id))->toBeNull()
        ->and($teacher->notifications()->count())->toBe(0);
});
