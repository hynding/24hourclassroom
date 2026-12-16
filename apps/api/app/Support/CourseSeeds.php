<?php

namespace App\Support;

use App\Console\Commands\SeedCurriculum;
use App\Enums\CourseSeedStatus;
use App\Models\CourseSeedRun;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Yaml\Yaml;

/**
 * The seeded courses an admin can seed from /admin/seeded-courses: every
 * registered `course:seed-*` command (a SeedCurriculum), keyed by the part
 * after `course:seed-`, so the page never lists a course the shell can't seed.
 */
class CourseSeeds
{
    private const PREFIX = 'course:seed-';

    /** @var array<string, array{key: string, command: string, title: string, slug: string}>|null */
    private ?array $catalog = null;

    public function __construct(private readonly Kernel $artisan) {}

    /** @return array<string, array{key: string, command: string, title: string, slug: string}> */
    public function all(): array
    {
        if ($this->catalog !== null) {
            return $this->catalog;
        }

        $catalog = [];
        foreach ($this->artisan->all() as $name => $command) {
            if (! $command instanceof SeedCurriculum || ! str_starts_with($name, self::PREFIX)) {
                continue;
            }
            $seeder = $command->seederClass();
            $config = Yaml::parseFile($seeder::defaultDir().'/course.yaml');
            $key = substr($name, strlen(self::PREFIX));
            $catalog[$key] = [
                'key' => $key,
                'command' => $name,
                'title' => (string) ($config['title'] ?? $config['prefix'] ?? $key),
                'slug' => (string) $config['slug'],
            ];
        }
        uasort($catalog, fn ($a, $b) => strnatcasecmp($a['title'], $b['title']));

        return $this->catalog = $catalog;
    }

    public function find(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Mark live runs whose process is gone as failed, so a crash never
     * blocks the next seed. Returns the run still live, if any.
     */
    public function sweep(): ?CourseSeedRun
    {
        foreach (CourseSeedRun::live()->get() as $run) {
            $message = $this->deadReason($run);
            if ($message !== null) {
                $run->markFailed($message);
            }
        }

        return CourseSeedRun::live()->latest('id')->first();
    }

    private function deadReason(CourseSeedRun $run): ?string
    {
        if ($run->status === CourseSeedStatus::Queued) {
            return $run->created_at->lt(now()->subSeconds(config('course_seeds.start_grace_seconds')))
                ? 'The seed process never started. Check that the PHP binary shown on this page is right, or run the shell command instead.'
                : null;
        }

        $since = $run->started_at ?? $run->created_at;
        if ($since->lt(now()->subSeconds(config('course_seeds.max_run_seconds')))) {
            return 'The seed ran too long and was given up on. Run it again; a re-run updates in place.';
        }
        if ($run->pid !== null && function_exists('posix_kill') && ! posix_kill($run->pid, 0) && posix_get_last_error() === 3) {
            // ESRCH: no such process. EPERM would mean it exists under another user.
            return 'The seed process stopped without finishing. Run it again; a re-run updates in place.';
        }

        return null;
    }
}
