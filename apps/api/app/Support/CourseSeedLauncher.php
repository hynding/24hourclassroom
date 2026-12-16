<?php

namespace App\Support;

use App\Models\CourseSeedRun;
use RuntimeException;

/**
 * Starts a `course:seed-*` command as a detached command-line process and
 * returns at once: the web request never waits for a seed, and CLI PHP has
 * no execution time limit. The process reports back through --run.
 * Swapped for a fake in tests.
 */
class CourseSeedLauncher
{
    public function available(): bool
    {
        if (! function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return ! in_array('exec', $disabled, true);
    }

    /** The command-line PHP binary a run uses. */
    public function phpBinary(): string
    {
        $configured = config('course_seeds.php_binary');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }
        if (PHP_SAPI === 'cli' && PHP_BINARY !== '') {
            return PHP_BINARY;
        }
        foreach ([PHP_BINDIR.'/php', sprintf('/usr/local/php%d%d/bin/php', PHP_MAJOR_VERSION, PHP_MINOR_VERSION)] as $candidate) {
            if (@is_executable($candidate)) {
                return $candidate;
            }
        }

        return 'php';
    }

    /** The artisan command a run executes, as typed in a shell. */
    public function shellCommand(string $command, string $teacherEmail, ?int $runId = null): string
    {
        $parts = [
            escapeshellarg($this->phpBinary()),
            escapeshellarg(base_path('artisan')),
            escapeshellarg($command),
            escapeshellarg('--teacher='.$teacherEmail),
            '--no-student',
            '--force',
        ];
        if ($runId !== null) {
            $parts[] = '--run='.$runId;
        }

        return implode(' ', $parts);
    }

    public function launch(CourseSeedRun $run, string $command, string $teacherEmail): void
    {
        if (! $this->available()) {
            throw new RuntimeException('This server does not allow PHP to start processes (exec is disabled).');
        }

        $log = $run->logPath();
        if (! is_dir(dirname($log)) && ! @mkdir(dirname($log), 0775, true) && ! is_dir(dirname($log))) {
            throw new RuntimeException('Could not create '.dirname($log).'.');
        }

        // nohup + redirection + `&`: exec returns as soon as the shell has
        // forked, and the seed outlives this request.
        $line = sprintf(
            'cd %s && nohup %s > %s 2>&1 < /dev/null &',
            escapeshellarg(base_path()),
            $this->shellCommand($command, $teacherEmail, $run->id),
            escapeshellarg($log),
        );

        exec($line, $output, $code);
        if ($code !== 0) {
            throw new RuntimeException("Could not start the seed (shell exit code {$code}).");
        }
    }
}
