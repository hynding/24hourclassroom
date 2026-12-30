<?php

use App\Enums\CourseSeedStatus;
use App\Enums\Role;
use App\Filament\Pages\Analytics;
use App\Filament\Pages\SeededCourses;
use App\Models\CourseSeedRun;
use App\Models\User;
use App\Support\CourseSeedLauncher;
use App\Support\Metrics;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * The panel's twin of the admin half of tests/Feature/Api/AnalyticsTest.php
 * and of tests/Feature/Admin/CourseSeedAdminTest.php.
 */

/** Records launches instead of starting processes (the panel's own, beside the old test's). */
class PanelFakeSeedLauncher extends CourseSeedLauncher
{
    /** @var list<array{run: int, command: string, teacher: string}> */
    public array $launched = [];

    public function available(): bool
    {
        return true;
    }

    public function launch(CourseSeedRun $run, string $command, string $teacherEmail): void
    {
        $this->launched[] = ['run' => $run->id, 'command' => $command, 'teacher' => $teacherEmail];
    }
}

beforeEach(function () {
    $this->launcher = new PanelFakeSeedLauncher;
    app()->instance(CourseSeedLauncher::class, $this->launcher);
    Filament::setCurrentPanel('panel');
    $this->admin = User::factory()->create(['role' => Role::Admin]);
    $this->actingAs($this->admin);
});

it('shows the analytics totals and tables over the range asked for', function () {
    $course = aCourse(aTeacher(), [], ['visibility' => 'public', 'published_at' => now(), 'title' => 'Volcanology']);
    DB::table('daily_metrics')->insert([
        ['day' => today()->toDateString(), 'metric' => Metrics::VIEW, 'dim' => '/library', 'count' => 12],
        ['day' => today()->toDateString(), 'metric' => Metrics::VISIT, 'dim' => '', 'count' => 5],
        ['day' => today()->toDateString(), 'metric' => Metrics::COURSE_VIEW, 'dim' => (string) $course->id, 'count' => 4],
        ['day' => today()->subDays(20)->toDateString(), 'metric' => Metrics::VIEW, 'dim' => '/about', 'count' => 3],
    ]);

    $this->get(Analytics::getUrl(panel: 'panel'))->assertOk()
        ->assertSee('/library')->assertSee('Volcanology')->assertSee('/about');
    $this->get(Analytics::getUrl(panel: 'panel').'?days=7')->assertOk()
        ->assertSee('/library')->assertDontSee('/about');
});

it('lists every seeded course with its key', function () {
    $this->get(SeededCourses::getUrl(panel: 'panel'))->assertOk()
        ->assertSee('AP Biology')->assertSee('ap-biology')->assertSee('not seeded');
});

it('starts one background seed for a valid teacher, and shows it running', function () {
    aTeacher(['email' => 'me@example.com']);

    Livewire::test(SeededCourses::class)
        ->callAction('seed', ['course' => 'ap-biology', 'teacher' => 'me@example.com'])
        ->assertNotified()
        ->assertSee('Running now');

    $run = CourseSeedRun::sole();
    expect($run->status)->toBe(CourseSeedStatus::Queued)
        ->and($run->started_by)->toBe($this->admin->id)
        ->and($this->launcher->launched)->toBe([['run' => $run->id, 'command' => 'course:seed-ap-biology', 'teacher' => 'me@example.com']]);
});

it('runs one seed at a time', function () {
    aTeacher(['email' => 'me@example.com']);

    Livewire::test(SeededCourses::class)->callAction('seed', ['course' => 'ap-biology', 'teacher' => 'me@example.com']);
    Livewire::test(SeededCourses::class)->callAction('seed', ['course' => 'geometry', 'teacher' => 'me@example.com'])
        ->assertNotified('A seed is already running. Only one course can be seeded at a time.');

    expect(CourseSeedRun::count())->toBe(1)->and($this->launcher->launched)->toHaveCount(1);
});

it('refuses a teacher the seeder would refuse, and a course it does not offer', function () {
    foreach (Role::cases() as $role) {
        if ($role === Role::Teacher) {
            continue;
        }
        User::factory()->create(['email' => "{$role->value}@example.com", 'role' => $role]);
        Livewire::test(SeededCourses::class)->callAction('seed', ['course' => 'ap-biology', 'teacher' => "{$role->value}@example.com"])
            ->assertNotified("That account is a {$role->value}, not a teacher.");
    }
    aTeacher(['email' => 'unverified@example.com', 'email_verified_at' => null]);
    aTeacher(['email' => 'gone@example.com', 'deactivated_at' => now()]);
    aTeacher(['email' => 'me@example.com']);

    Livewire::test(SeededCourses::class)->callAction('seed', ['course' => 'ap-biology', 'teacher' => 'nobody@example.com'])->assertNotified('No account uses that email.');
    Livewire::test(SeededCourses::class)->callAction('seed', ['course' => 'ap-biology', 'teacher' => 'unverified@example.com'])->assertNotified('That account has not verified its email.');
    Livewire::test(SeededCourses::class)->callAction('seed', ['course' => 'ap-biology', 'teacher' => 'gone@example.com'])->assertNotified('That account is deactivated.');
    // The course is picked from the seedable courses, so a key that is none of them is refused by the form.
    Livewire::test(SeededCourses::class)->callAction('seed', ['course' => 'db', 'teacher' => 'me@example.com'])->assertHasActionErrors(['course']);

    expect(CourseSeedRun::count())->toBe(0)->and($this->launcher->launched)->toBe([]);
});

it('refuses both pages and the seed to every other role', function () {
    aTeacher(['email' => 'me@example.com']);
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get(Analytics::getUrl(panel: 'panel'))->assertForbidden();
        $this->get(SeededCourses::getUrl(panel: 'panel'))->assertForbidden();
    }
    expect(CourseSeedRun::count())->toBe(0);
});
