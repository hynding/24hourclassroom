<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * After legacy:import and the file copy: every table holds what the old one does, and every file
 * a row names is on its disk. Read-only, so it can run as often as wanted, during a rehearsal and
 * after the cutover (rows made since, after the old ones, are not counted).
 */
final class LegacyCheck extends Command
{
    protected $signature = 'legacy:check {--connection=legacy : The old database\'s connection}';

    protected $description = 'Compare this database and its files with the old API\'s';

    /** Table => [column naming a file, its disk's config key or disk name]. */
    private const FILES = [
        'materials' => ['path', 'materials.disk'],
        'figures' => ['path', 'figures.disk'],
        'profiles' => ['avatar_path', 'public'],
    ];

    public function handle(): int
    {
        $name = (string) $this->option('connection');
        if ($name === 'legacy' && config('database.connections.legacy') === null) {
            config(['database.connections.legacy' => config('legacy.database')]);
        }
        $from = DB::connection($name);
        $problems = 0;
        foreach (LegacyImport::TABLES as $table) {
            // Rows made since the import (a sign-in's token, a new test) come after the old ones.
            $key = \Illuminate\Support\Facades\Schema::connection($from->getName())->hasColumn($table, 'sequence') ? 'sequence' : 'id';
            $last = $from->table($table)->max($key);
            $old = $from->table($table)->count();
            $new = $last === null ? 0 : DB::table($table)->where($key, '<=', $last)->count();
            $ok = $old === $new;
            $problems += $ok ? 0 : 1;
            $this->line(sprintf('%s %-24s old %d, new %d', $ok ? 'ok ' : 'BAD', $table, $old, $new));
        }
        foreach (self::FILES as $table => [$column, $diskKey]) {
            $disk = Storage::disk((string) (config($diskKey) ?? $diskKey));
            $missing = 0;
            DB::table($table)->whereNotNull($column)->orderBy('id')->chunk(500, function ($rows) use ($disk, $column, &$missing): void {
                foreach ($rows as $row) {
                    $missing += $disk->exists((string) $row->{$column}) ? 0 : 1;
                }
            });
            $problems += $missing > 0 ? 1 : 0;
            $this->line(sprintf('%s %-24s %d missing', $missing === 0 ? 'ok ' : 'BAD', "{$table} files", $missing));
        }
        if ($problems > 0) {
            $this->error("{$problems} problem(s).");

            return self::FAILURE;
        }
        $this->info('Everything arrived.');

        return self::SUCCESS;
    }
}
