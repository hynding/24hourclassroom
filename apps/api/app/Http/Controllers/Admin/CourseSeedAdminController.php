<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseSeedStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSeedRun;
use App\Models\Material;
use App\Models\User;
use App\Support\CourseSeedLauncher;
use App\Support\CourseSeeds;
use App\Support\MaterialQuota;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Seed one of the seeded courses for a teacher, without a shell. Pressing
 * Seed starts `course:seed-<course> --teacher=… --no-student --force` as a
 * background process and returns; the page polls every 30 seconds. One seed
 * at a time, site-wide.
 */
class CourseSeedAdminController extends Controller
{
    public function __construct(
        private readonly CourseSeeds $seeds,
        private readonly CourseSeedLauncher $launcher,
    ) {}

    public function index(Request $request): Response
    {
        $live = $this->seeds->sweep();
        $catalog = $this->seeds->all();

        $rows = Course::query()
            ->whereIn('slug', array_column($catalog, 'slug'))
            ->with('author:id,name,email')
            ->withCount('items')
            ->get()
            ->keyBy('slug');

        $lastRuns = CourseSeedRun::query()
            ->with('teacher:id,email')
            ->whereIn('id', CourseSeedRun::query()->selectRaw('MAX(id)')->groupBy('course'))
            ->get()
            ->keyBy('course');

        $courses = array_values(array_map(function (array $course) use ($rows, $lastRuns) {
            $row = $rows->get($course['slug']);
            $run = $lastRuns->get($course['key']);

            return [
                'key' => $course['key'],
                'title' => $course['title'],
                'command' => $course['command'],
                'course' => $row === null ? null : [
                    'id' => $row->id,
                    'owner' => $row->author?->email,
                    'items' => $row->items_count,
                    'public' => $row->isPublic(),
                ],
                'last_run' => $run === null ? null : $this->runPayload($run, false),
            ];
        }, $catalog));

        $recent = CourseSeedRun::query()->with('teacher:id,email')->latest('id')->first();
        $teacher = $request->query('teacher') ?? $recent?->teacher?->email;

        return Inertia::render('admin/seeded-courses', [
            'courses' => $courses,
            'live' => $live === null ? null : $this->runPayload($live->load('teacher:id,email'), true),
            'latest' => $recent === null || $recent->is($live) ? null : $this->runPayload($recent, true),
            'teacher' => $teacher,
            'quota' => $this->quota($teacher),
            'launcher' => [
                'available' => $this->launcher->available(),
                'php' => $this->launcher->phpBinary(),
            ],
            'notice' => $request->session()->get('notice'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course' => ['required', 'string', Rule::in(array_keys($this->seeds->all()))],
            'teacher' => ['required', 'email', 'max:255'],
        ]);
        $course = $this->seeds->find($data['course']);
        $teacher = $this->teacher($data['teacher']);

        // The lock makes check-then-create atomic: two clicks can never start two seeds.
        $lock = Cache::lock('course-seed-launch', 15);
        if (! $lock->get()) {
            return back()->with('notice', 'Another seed is starting. Try again in a moment.');
        }

        try {
            if ($this->seeds->sweep() !== null) {
                return back()->with('notice', 'A seed is already running. Only one course can be seeded at a time.');
            }

            $run = CourseSeedRun::create([
                'course' => $course['key'],
                'teacher_id' => $teacher->id,
                'started_by' => $request->user()->id,
                'status' => CourseSeedStatus::Queued,
            ]);

            try {
                $this->launcher->launch($run, $course['command'], $teacher->email);
            } catch (RuntimeException $e) {
                $run->markFailed($e->getMessage());

                return back()->with('notice', $e->getMessage());
            }
        } finally {
            $lock->release();
        }

        return redirect()->route('admin.seeded-courses', ['teacher' => $teacher->email])
            ->with('notice', "Started seeding {$course['title']}. This page checks every 30 seconds.");
    }

    /** The account must be one the seeder accepts: the same rules, told up front. */
    private function teacher(string $email): User
    {
        $user = User::where('email', $email)->first();
        $error = match (true) {
            $user === null => 'No account uses that email.',
            $user->role !== Role::Teacher => "That account is a {$user->role->value}, not a teacher.",
            ! $user->isActive() => 'That account is deactivated.',
            $user->email_verified_at === null => 'That account has not verified its email.',
            default => null,
        };
        if ($error !== null) {
            throw ValidationException::withMessages(['teacher' => $error]);
        }

        return $user;
    }

    /** @return array{cap: int, used: int}|null */
    private function quota(?string $email): ?array
    {
        $user = $email === null ? null : User::where('email', $email)->first();
        if ($user === null) {
            return null;
        }

        return ['cap' => MaterialQuota::maxFiles(), 'used' => Material::where('user_id', $user->id)->count()];
    }

    private function runPayload(CourseSeedRun $run, bool $withLog): array
    {
        return [
            'id' => $run->id,
            'course' => $run->course,
            'title' => $this->seeds->find($run->course)['title'] ?? $run->course,
            'teacher' => $run->teacher?->email,
            'status' => $run->status->value,
            'message' => $run->message,
            'created_at' => $run->created_at?->toIso8601String(),
            'started_at' => $run->started_at?->toIso8601String(),
            'finished_at' => $run->finished_at?->toIso8601String(),
            'log' => $withLog ? $run->logTail() : null,
            'shell' => $withLog && $run->teacher !== null
                ? $this->launcher->shellCommand($this->seeds->find($run->course)['command'] ?? '', $run->teacher->email)
                : null,
        ];
    }
}
