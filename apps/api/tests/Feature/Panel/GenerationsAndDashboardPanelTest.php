<?php

use App\Enums\CommentStatus;
use App\Enums\GenerationStatus;
use App\Enums\Role;
use App\Filament\Resources\Generations\GenerationResource;
use App\Filament\Resources\Generations\Pages\ListGenerations;
use App\Filament\Resources\Generations\Pages\ViewGeneration;
use App\Filament\Widgets\ContentStats;
use App\Filament\Widgets\GenerationStats;
use App\Filament\Widgets\PeopleStats;
use App\Filament\Widgets\RecentUsers;
use App\Models\Comment;
use App\Models\Generation;
use App\Models\User;
use App\Notifications\GenerationModerated;
use App\Support\AdminMetrics;
use App\Support\GenerationMessages;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

/*
 * The panel's twin of tests/Feature/Admin/AdminGenerationsTest.php and of
 * the admin dashboard's numbers (DashboardController + AdminMetrics).
 */

beforeEach(function () {
    $this->fake = fakeAnthropic();
    Filament::setCurrentPanel('panel');
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));
});

it('lists runs newest first and filters by status, live and leftovers', function () {
    $owner = aTeacher();
    $old = Generation::factory()->for($owner)->done()->create(['created_at' => now()->subDay()]);
    $live = Generation::factory()->for($owner)->create();
    $leftover = Generation::factory()->for($owner)->create(['status' => 'failed', 'session_id' => 'sesn_9', 'archived_at' => null, 'finished_at' => now()]);

    Livewire::test(ListGenerations::class)->assertCanSeeTableRecords([$leftover, $live, $old], inOrder: true);
    Livewire::test(ListGenerations::class)->filterTable('status', 'done')->assertCanSeeTableRecords([$old])->assertCountTableRecords(1);
    Livewire::test(ListGenerations::class)->filterTable('live')->assertCanSeeTableRecords([$live])->assertCountTableRecords(1);
    Livewire::test(ListGenerations::class)->filterTable('leftovers')->assertCanSeeTableRecords([$leftover])->assertCountTableRecords(1);
});

it('opens a run with its owner and instructions, never the key', function () {
    $owner = aTeacher(['email' => 'owner@example.com']);
    $key = withAnthropicKey($owner)->apiKey();
    $generation = Generation::factory()->for($owner)->create(['instructions' => 'Ten questions on plate tectonics']);

    $this->get(GenerationResource::getUrl('view', ['record' => $generation], panel: 'panel'))
        ->assertOk()->assertSee('owner@example.com')->assertSee('Ten questions on plate tectonics')->assertDontSee($key);
});

it('cancels a live run, records the admin reason and tells the owner', function () {
    $owner = aTeacher();
    $key = withAnthropicKey($owner)->apiKey();
    $generation = Generation::factory()->for($owner)->create(['session_id' => 'sesn_1', 'file_ids' => ['file_1'], 'title' => 'Volcanoes']);
    Cache::put(AdminMetrics::CACHE_KEY, ['stale' => true]);

    Livewire::test(ViewGeneration::class, ['record' => $generation->getKey()])->callAction('cancel');

    $fresh = $generation->fresh();
    expect($fresh->status)->toBe(GenerationStatus::Cancelled)
        ->and($fresh->error)->toBe(GenerationMessages::CANCELLED_BY_ADMIN)
        ->and($this->fake->calls['interrupt'][0])->toBe([$key, 'sesn_1'])
        ->and($owner->notifications()->first()->type)->toBe(GenerationModerated::class)
        ->and(Cache::has(AdminMetrics::CACHE_KEY))->toBeFalse();
});

it('offers no cancel on a finished run, and the handler refuses one that finished meanwhile', function () {
    $owner = aTeacher();
    withAnthropicKey($owner);
    $done = Generation::factory()->for($owner)->done()->create(['session_id' => 'sesn_1']);

    expect(Gate::allows('cancelAction', $done))->toBeFalse();
    expect(app(\App\Filament\CamisPanel\Actions\CancelGeneration::class)->handle($done, [], auth()->user()))
        ->toBe(GenerationMessages::ALREADY_FINISHED);
    expect($this->fake->calls)->toBe([])->and($owner->notifications()->count())->toBe(0);
});

it('retries the cleanup of a finished run with leftovers', function () {
    $owner = aTeacher();
    $key = withAnthropicKey($owner)->apiKey();
    $generation = Generation::factory()->for($owner)->create([
        'status' => 'failed', 'session_id' => 'sesn_9', 'file_ids' => ['file_7'],
        'archived_at' => null, 'teardown_attempts' => 1, 'finished_at' => now(),
    ]);

    Livewire::test(ListGenerations::class)->callTableAction('retryTeardown', $generation)->assertNotified('Cleanup done.');

    $generation->refresh();
    expect($this->fake->calls['archiveSession'][0])->toBe([$key, 'sesn_9'])
        ->and($generation->archived_at)->not->toBeNull()
        ->and($generation->teardown_attempts)->toBe(2)
        ->and($owner->notifications()->count())->toBe(0);

    Livewire::test(ListGenerations::class)->callTableAction('retryTeardown', $generation)->assertNotified(GenerationMessages::NO_LEFTOVERS);
});

it('refuses runs and their actions to every other role', function () {
    $generation = Generation::factory()->for(aTeacher())->create();
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $user = User::factory()->create(['role' => $role]);
        expect(Gate::forUser($user)->allows('cancelAction', $generation))->toBeFalse()
            ->and(Gate::forUser($user)->allows('retryTeardownAction', $generation))->toBeFalse();
        $this->actingAs($user)->get(GenerationResource::getUrl('view', ['record' => $generation], panel: 'panel'))->assertForbidden();
    }
});

it('shows the dashboard numbers the old dashboard shows', function () {
    aTeacher();
    aStudent(['name' => 'Newest Student']);
    aTestWithQuestions(aTeacher(), 1, ['visibility' => 'public', 'published_at' => now()]);
    Comment::forceCreate(['user_id' => aStudent()->id, 'course_id' => aCourse(aTeacher(), [], ['visibility' => 'public'])->id, 'body' => 'Hi', 'status' => CommentStatus::Pending]);
    Generation::factory()->for(aTeacher())->create(['list_cost_cents' => 250]);

    Livewire::test(PeopleStats::class)->assertSee('Accounts')->assertSee('Registration')->assertSee('Open');
    Livewire::test(ContentStats::class)->assertSee('Public tests')->assertSee('Comments awaiting approval');
    Livewire::test(GenerationStats::class)->assertSee('Live generations')->assertSee('$2.50');
    Livewire::test(RecentUsers::class)->assertSee('Newest Student');

    $this->get('/panel')->assertOk()->assertSeeLivewire(PeopleStats::class)->assertSeeLivewire(RecentUsers::class);
});

it('shows no dashboard widget to anyone but an admin', function () {
    $this->actingAs(aTeacher());
    expect(PeopleStats::canView())->toBeFalse()
        ->and(ContentStats::canView())->toBeFalse()
        ->and(GenerationStats::canView())->toBeFalse()
        ->and(RecentUsers::canView())->toBeFalse();
});
