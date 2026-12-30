<?php

use App\Enums\Role;
use App\Filament\CamisPanel\Choices\SeedableCourses;
use App\Filament\CamisPanel\Choices\SiteAddressCourses;
use App\Filament\CamisPanel\Widgets\DailyTrafficData;
use App\Filament\Pages\CourseAddresses;
use App\Filament\Resources\Tests\Pages\ListTests;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Widgets\DailyTraffic;
use App\Filament\Widgets\UserActivity;
use App\Filament\Widgets\UserNotifications;
use App\Models\User;
use App\Support\Metrics;
use App\Support\Slugs;
use Filament\Facades\Filament;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
 * What the panel does that its first version left to the old admin: the user page's counts and
 * notifications, a limit on resending verification, courses picked from a list, the daily chart.
 */

beforeEach(function () {
    Filament::setCurrentPanel('panel');
    $this->admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($this->admin);
});

it('resends verification at most six times a minute per admin, as the old admin', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create(['role' => Role::Teacher]);
    $page = Livewire::test(ViewUser::class, ['record' => $user->getKey()]);

    for ($i = 0; $i < 6; $i++) {
        $page->callAction('resendVerification')->assertNotified('Verification email sent.');
    }
    $page->callAction('resendVerification');
    Notification::assertSentToTimes($user, VerifyEmail::class, 6);

    $this->travel(61)->seconds();
    Livewire::test(ViewUser::class, ['record' => $user->getKey()])->callAction('resendVerification')->assertNotified('Verification email sent.');
    Notification::assertSentToTimes($user, VerifyEmail::class, 7);
});

it('shows a user\'s activity counts and the notifications they received on their page', function () {
    $author = aTeacher();
    $public = aTestWithQuestions($author, 1, ['visibility' => 'public', 'published_at' => now()]);
    aTestWithQuestions($author, 1);
    Livewire::test(ListTests::class)->callTableAction('unpublish', $public);

    Livewire::test(ViewUser::class, ['record' => $author->getKey()])
        ->assertSeeLivewire(UserActivity::class)
        ->assertSeeLivewire(UserNotifications::class);

    Livewire::test(UserActivity::class, ['record' => $author])
        ->assertSee('Tests, private')->assertSee('Attempts received')->assertSee('MCP tokens');
    expect(collect(app(\App\Filament\CamisPanel\Widgets\UserActivityData::class)->stats($author))
        ->firstWhere('label', 'Tests, private')['value'])->toBe(2);

    Livewire::test(UserNotifications::class, ['record' => $author])
        ->assertSee('TestModerated')->assertSee('Unread');
});

it('picks a seeded course by its title and a course by its title and author', function () {
    expect(app(SeedableCourses::class)->options())->toHaveKey('ap-biology', 'AP Biology');

    $author = aTeacher(['name' => 'Rhea Rock']);
    $course = aCourse($author, [], ['title' => 'Volcanology']);
    expect(app(SiteAddressCourses::class)->options())
        ->toHaveKey($course->id, "Volcanology (Rhea Rock, #{$course->id})");

    Livewire::test(CourseAddresses::class)
        ->callAction('setSiteAddress', ['courseId' => $course->id, 'slug' => 'volcanology'])
        ->assertNotified('Volcanology is at /courses/volcanology.');
    expect(Slugs::siteSlug($course))->toBe('volcanology');

    Livewire::test(CourseAddresses::class)
        ->callAction('setSiteAddress', ['courseId' => $course->id + 1000, 'slug' => 'nowhere'])
        ->assertHasActionErrors(['courseId']);
});

it('draws daily views, visits and sign-ups over the range picked', function () {
    DB::table('daily_metrics')->insert([
        ['day' => today()->toDateString(), 'metric' => Metrics::VIEW, 'dim' => '/', 'count' => 5],
        ['day' => today()->toDateString(), 'metric' => Metrics::VISIT, 'dim' => '', 'count' => 2],
    ]);
    aTeacher();

    $week = app(DailyTrafficData::class)->chart('7');
    expect($week['labels'])->toHaveCount(7)->and(end($week['labels']))->toBe(today()->toDateString())
        ->and(array_column($week['datasets'], 'label'))->toBe(['Page views', 'Visits', 'Sign-ups'])
        ->and(end($week['datasets'][0]['data']))->toBe(5)
        ->and(end($week['datasets'][1]['data']))->toBe(2)
        ->and(end($week['datasets'][2]['data']))->toBe(1);
    expect(app(DailyTrafficData::class)->chart('90')['labels'])->toHaveCount(90)
        ->and(app(DailyTrafficData::class)->chart('nonsense')['labels'])->toHaveCount(30);

    Livewire::test(DailyTraffic::class)->assertSuccessful()->assertSee('Daily traffic');
});

it('shows none of these widgets to anyone but an admin', function () {
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $this->actingAs(User::factory()->create(['role' => $role]));
        expect(UserActivity::canView())->toBeFalse()
            ->and(UserNotifications::canView())->toBeFalse()
            ->and(DailyTraffic::canView())->toBeFalse();
    }
});
