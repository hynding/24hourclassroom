<?php

namespace App\Support;

use App\Enums\CourseSeedStatus;
use App\Enums\Role;
use App\Models\Course;
use App\Models\CourseSeedRun;
use App\Models\Material;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Seeding a seeded course for a teacher without a shell, for /admin/seeded-courses
 * and the panel's Seeded courses page: what the page shows, and starting a run.
 * Pressing Seed starts `course:seed-<course> --teacher=… --no-student --force`
 * as a background process and returns. One seed at a time, site-wide.
 */
final class CourseSeedDesk
{
    public function __construct(
        private readonly CourseSeeds $seeds,
        private readonly CourseSeedLauncher $launcher,
    ) {}

    /** @return array<string, mixed> */
    public function overview(?string $teacherAsked): array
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
        $teacher = $teacherAsked ?? $recent?->teacher?->email;

        return [
            'courses' => $courses,
            'live' => $live === null ? null : $this->runPayload($live->load('teacher:id,email'), true),
            'latest' => $recent === null || $recent->is($live) ? null : $this->runPayload($recent, true),
            'teacher' => $teacher,
            'quota' => $this->quota($teacher),
            'launcher' => [
                'available' => $this->launcher->available(),
                'php' => $this->launcher->phpBinary(),
            ],
        ];
    }

    /**
     * Starts one seed and says what happened. A teacher the seeder would refuse
     * is a ValidationException on `teacher`, an unknown course one on `course`.
     *
     * @return array{started: bool, notice: string, teacher: string}
     */
    public function start(string $courseKey, string $teacherEmail, Authenticatable $admin): array
    {
        $course = $this->seeds->find($courseKey);
        if ($course === null) {
            throw ValidationException::withMessages(['course' => 'No seeded course has that key.']);
        }
        $teacher = $this->teacher($teacherEmail);

        // The lock makes check-then-create atomic: two clicks can never start two seeds.
        $lock = Cache::lock('course-seed-launch', 15);
        if (! $lock->get()) {
            return ['started' => false, 'notice' => 'Another seed is starting. Try again in a moment.', 'teacher' => $teacher->email];
        }

        try {
            if ($this->seeds->sweep() !== null) {
                return ['started' => false, 'notice' => 'A seed is already running. Only one course can be seeded at a time.', 'teacher' => $teacher->email];
            }

            $run = CourseSeedRun::create([
                'course' => $course['key'],
                'teacher_id' => $teacher->id,
                // An admin account apart from the site's users (the API on camis) is not a users row.
                'started_by' => $admin instanceof User ? $admin->id : null,
                'status' => CourseSeedStatus::Queued,
            ]);

            try {
                $this->launcher->launch($run, $course['command'], $teacher->email);
            } catch (RuntimeException $e) {
                $run->markFailed($e->getMessage());

                return ['started' => false, 'notice' => $e->getMessage(), 'teacher' => $teacher->email];
            }
        } finally {
            $lock->release();
        }

        return ['started' => true, 'notice' => "Started seeding {$course['title']}. This page checks every 30 seconds.", 'teacher' => $teacher->email];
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

    /** @return array<string, mixed> */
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
