<?php

namespace App\Console\Commands;

use App\Enums\CourseSeedStatus;
use App\Models\CourseSeedRun;
use Database\Seeders\Curriculum\CurriculumSeeder;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use RuntimeException;
use Throwable;

/**
 * Seed (or re-seed in place) one seeded course, owned by an account of your
 * choosing. Each course's command names its seeder and its signature; the
 * options are the same for all of them:
 *
 *   {--teacher=} {--student=} {--no-student} {--force} {--run=}
 *
 * --run is for /admin/seeded-courses, which starts this command in the
 * background: it names the course_seed_runs row to keep up to date.
 *
 * `db:seed --class=<Seeder>` still works and uses the demo accounts from
 * the course's course.yaml.
 */
abstract class SeedCurriculum extends Command
{
    use ConfirmableTrait;

    protected const OPTIONS = '
        {--teacher= : Email of an existing, verified teacher who will own the course (default: the demo teacher)}
        {--student= : Email of an existing student to assign every test to (default: the demo student)}
        {--no-student : Create no student, no connection and no assignments}
        {--force : Run in production without asking}
        {--run= : The course_seed_runs id to report to (set by the admin page)}';

    /** @return class-string<CurriculumSeeder> */
    abstract protected function seeder(): string;

    /** @return class-string<CurriculumSeeder> */
    public function seederClass(): string
    {
        return $this->seeder();
    }

    public function handle(): int
    {
        $run = $this->option('run') ? CourseSeedRun::find((int) $this->option('run')) : null;
        if ($this->option('run') && $run === null) {
            $this->error('No seed run '.$this->option('run').'.');

            return self::FAILURE;
        }

        $run?->update(['status' => CourseSeedStatus::Running, 'pid' => getmypid() ?: null, 'started_at' => now()]);

        try {
            [$code, $message] = $this->seed();
        } catch (Throwable $e) {
            $run?->markFailed($e->getMessage());

            throw $e;
        }

        if ($run !== null) {
            $code === self::SUCCESS
                ? $run->update(['status' => CourseSeedStatus::Succeeded, 'message' => null, 'finished_at' => now()])
                : $run->markFailed($message ?? 'The seed failed.');
        }

        return $code;
    }

    /** @return array{0: int, 1: string|null} the exit code and, on failure, why */
    private function seed(): array
    {
        if ($this->option('student') && $this->option('no-student')) {
            $this->error('Pass --student or --no-student, not both.');

            return [self::FAILURE, 'Pass --student or --no-student, not both.'];
        }

        if (! $this->confirmToProceed()) {
            return [self::FAILURE, 'Not confirmed.'];
        }

        // From the container so tests can point it at the fixture course.
        $seeder = $this->laravel->make($this->seeder(), [
            'teacherEmail' => $this->option('teacher') ?: null,
            'studentEmail' => $this->option('student') ?: null,
            'withStudent' => ! $this->option('no-student'),
        ]);

        try {
            $seeder->setContainer($this->laravel)->setCommand($this)->__invoke();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return [self::FAILURE, $e->getMessage()];
        }

        return [self::SUCCESS, null];
    }
}
