<?php

use App\Enums\CourseSeedStatus;
use App\Enums\Role;
use App\Models\CourseSeedRun;
use App\Models\Material;
use App\Models\User;
use App\Support\CourseSeedLauncher;
use App\Support\CourseSeeds;
use Database\Seeders\ApBiologySeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

/** Records launches instead of starting processes. */
class FakeCourseSeedLauncher extends CourseSeedLauncher
{
    /** @var list<array{run: int, command: string, teacher: string}> */
    public array $launched = [];

    public bool $exec = true;

    public ?string $fail = null;

    public function available(): bool
    {
        return $this->exec;
    }

    public function launch(CourseSeedRun $run, string $command, string $teacherEmail): void
    {
        if ($this->fail !== null) {
            throw new RuntimeException($this->fail);
        }
        $this->launched[] = ['run' => $run->id, 'command' => $command, 'teacher' => $teacherEmail];
    }
}

beforeEach(function () {
    $this->launcher = new FakeCourseSeedLauncher;
    app()->instance(CourseSeedLauncher::class, $this->launcher);
    $this->admin = User::factory()->create(['role' => 'admin']);
});

test('only an admin reaches the seeded courses page', function () {
    foreach (Role::cases() as $role) {
        if ($role === Role::Admin) {
            continue;
        }
        $this->actingAs(User::factory()->create(['role' => $role->value]));
        $this->get('/admin/seeded-courses')->assertStatus(403);
        $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'x@example.com'])->assertStatus(403);
    }
    $this->app['auth']->forgetGuards();
    $this->get('/admin/seeded-courses')->assertRedirect('/login');
    expect(CourseSeedRun::count())->toBe(0)->and($this->launcher->launched)->toBe([]);
});

test('the catalog lists every course:seed command with its course.yaml title and slug', function () {
    $catalog = app(CourseSeeds::class)->all();
    $commands = collect(Artisan::all())->keys()->filter(fn ($name) => str_starts_with($name, 'course:seed-'))->sort()->values()->all();

    expect(collect($catalog)->pluck('command')->sort()->values()->all())->toBe($commands)
        ->and($catalog['ap-biology'])->toMatchArray(['title' => 'AP Biology', 'slug' => 'apbio'])
        ->and($catalog['ap-calculus-bc']['slug'])->toBe('apcalcbc');
});

test('the page lists the courses with their seeded state and the teacher quota', function () {
    $teacher = aTeacher(['email' => 'me@example.com']);
    aCourse($teacher, [], ['slug' => 'apbio', 'title' => 'AP Biology']);
    $this->actingAs($this->admin);

    $props = $this->get('/admin/seeded-courses?teacher=me@example.com')->assertOk()->viewData('page')['props'];
    $bio = collect($props['courses'])->firstWhere('key', 'ap-biology');
    $geo = collect($props['courses'])->firstWhere('key', 'geometry');

    expect($bio['course'])->toMatchArray(['owner' => 'me@example.com', 'public' => false])
        ->and($geo['course'])->toBeNull()
        ->and($props['live'])->toBeNull()
        ->and($props['quota']['used'])->toBe(0)
        ->and($props['launcher']['available'])->toBeTrue();
});

test('seeding starts one background run for a valid teacher and returns at once', function () {
    aTeacher(['email' => 'me@example.com']);
    $this->actingAs($this->admin);

    $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'me@example.com'])
        ->assertRedirect('/admin/seeded-courses?teacher=me%40example.com');

    $run = CourseSeedRun::sole();
    expect($run->status)->toBe(CourseSeedStatus::Queued)
        ->and($run->started_by)->toBe($this->admin->id)
        ->and($this->launcher->launched)->toBe([['run' => $run->id, 'command' => 'course:seed-ap-biology', 'teacher' => 'me@example.com']]);

    $live = $this->get('/admin/seeded-courses')->viewData('page')['props']['live'];
    expect($live['id'])->toBe($run->id)->and($live['status'])->toBe('queued');
});

test('only one seed runs at a time', function () {
    aTeacher(['email' => 'me@example.com']);
    $this->actingAs($this->admin);

    $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'me@example.com']);
    $this->post('/admin/seeded-courses', ['course' => 'geometry', 'teacher' => 'me@example.com'])
        ->assertSessionHas('notice', 'A seed is already running. Only one course can be seeded at a time.');

    CourseSeedRun::sole()->update(['status' => CourseSeedStatus::Running, 'started_at' => now()]);
    $this->post('/admin/seeded-courses', ['course' => 'geometry', 'teacher' => 'me@example.com'])->assertSessionHas('notice');
    expect(CourseSeedRun::count())->toBe(1)->and($this->launcher->launched)->toHaveCount(1);

    CourseSeedRun::sole()->update(['status' => CourseSeedStatus::Succeeded, 'finished_at' => now()]);
    $this->post('/admin/seeded-courses', ['course' => 'geometry', 'teacher' => 'me@example.com']);
    expect(CourseSeedRun::count())->toBe(2)->and($this->launcher->launched)->toHaveCount(2);
});

test('the teacher must be an existing, verified, active teacher and the course a known one', function () {
    $this->actingAs($this->admin);
    foreach (Role::cases() as $role) {
        if ($role === Role::Teacher) {
            continue;
        }
        User::factory()->create(['email' => "{$role->value}@example.com", 'role' => $role->value]);
        $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => "{$role->value}@example.com"])->assertSessionHasErrors('teacher');
    }
    aTeacher(['email' => 'unverified@example.com', 'email_verified_at' => null]);
    aTeacher(['email' => 'gone@example.com', 'deactivated_at' => now()]);
    aTeacher(['email' => 'me@example.com']);

    $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'nobody@example.com'])->assertSessionHasErrors('teacher');
    $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'unverified@example.com'])->assertSessionHasErrors('teacher');
    $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'gone@example.com'])->assertSessionHasErrors('teacher');
    $this->post('/admin/seeded-courses', ['course' => 'db', 'teacher' => 'me@example.com'])->assertSessionHasErrors('course');

    expect(CourseSeedRun::count())->toBe(0)->and($this->launcher->launched)->toBe([]);
});

test('a launch that cannot start is recorded as failed and does not block the next one', function () {
    aTeacher(['email' => 'me@example.com']);
    $this->actingAs($this->admin);
    $this->launcher->fail = 'This server does not allow PHP to start processes (exec is disabled).';

    $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'me@example.com'])
        ->assertSessionHas('notice', 'This server does not allow PHP to start processes (exec is disabled).');
    expect(CourseSeedRun::sole()->status)->toBe(CourseSeedStatus::Failed);

    $this->launcher->fail = null;
    $this->post('/admin/seeded-courses', ['course' => 'ap-biology', 'teacher' => 'me@example.com']);
    expect($this->launcher->launched)->toHaveCount(1);
});

test('a run that never started or whose process is gone is marked failed', function () {
    $teacher = aTeacher();
    $never = CourseSeedRun::create(['course' => 'ap-biology', 'teacher_id' => $teacher->id, 'status' => CourseSeedStatus::Queued]);
    $never->forceFill(['created_at' => now()->subMinutes(5)])->save();
    $stale = CourseSeedRun::create(['course' => 'geometry', 'teacher_id' => $teacher->id, 'status' => CourseSeedStatus::Running, 'started_at' => now()->subHours(4)]);
    $fresh = CourseSeedRun::create(['course' => 'algebra-1', 'teacher_id' => $teacher->id, 'status' => CourseSeedStatus::Running, 'started_at' => now(), 'pid' => getmypid()]);

    expect(app(CourseSeeds::class)->sweep()?->id)->toBe($fresh->id)
        ->and($never->fresh()->status)->toBe(CourseSeedStatus::Failed)
        ->and($never->fresh()->message)->toContain('never started')
        ->and($stale->fresh()->status)->toBe(CourseSeedStatus::Failed);

    if (function_exists('posix_kill')) {
        // A pid far above any real one: no such process.
        $fresh->update(['pid' => 4_000_000]);
        expect(app(CourseSeeds::class)->sweep())->toBeNull()
            ->and($fresh->fresh()->message)->toContain('stopped without finishing');
    }
});

test('the command reports its progress to the run it is given', function () {
    Storage::fake(config('materials.disk'));
    app()->bind(ApBiologySeeder::class, fn ($app, array $p) => new ApBiologySeeder(
        base_path('tests/Fixtures/course'),
        $p['teacherEmail'] ?? null,
        $p['studentEmail'] ?? null,
        $p['withStudent'] ?? true,
    ));
    $me = aTeacher(['email' => 'me@example.com']);
    $run = CourseSeedRun::create(['course' => 'ap-biology', 'teacher_id' => $me->id, 'status' => CourseSeedStatus::Queued]);

    $this->artisan('course:seed-ap-biology', ['--teacher' => 'me@example.com', '--no-student' => true, '--force' => true, '--run' => $run->id])
        ->assertSuccessful();
    $run->refresh();
    expect($run->status)->toBe(CourseSeedStatus::Succeeded)
        ->and($run->pid)->toBe(getmypid())
        ->and($run->started_at)->not->toBeNull()
        ->and($run->finished_at)->not->toBeNull()
        ->and(Material::where('user_id', $me->id)->count())->toBeGreaterThan(0);

    $failing = CourseSeedRun::create(['course' => 'ap-biology', 'teacher_id' => $me->id, 'status' => CourseSeedStatus::Queued]);
    $this->artisan('course:seed-ap-biology', ['--teacher' => 'nobody@example.com', '--no-student' => true, '--force' => true, '--run' => $failing->id])
        ->assertFailed();
    expect($failing->fresh()->status)->toBe(CourseSeedStatus::Failed)
        ->and($failing->fresh()->message)->toContain('No account uses nobody@example.com');
});

test('the real launcher builds a quoted command line and finds a command-line php', function () {
    $launcher = new CourseSeedLauncher;
    config(['course_seeds.php_binary' => '/opt/php/bin/php']);

    expect($launcher->phpBinary())->toBe('/opt/php/bin/php')
        ->and($launcher->shellCommand('course:seed-ap-biology', "o'neil@example.com", 7))
        ->toBe("'/opt/php/bin/php' '".base_path('artisan')."' 'course:seed-ap-biology' '--teacher=o'\\''neil@example.com' --no-student --force --run=7");

    config(['course_seeds.php_binary' => null]);
    expect($launcher->phpBinary())->toBe(PHP_BINARY);
});
