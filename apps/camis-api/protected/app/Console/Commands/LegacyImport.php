<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies the old API's database (apps/api) into this one, row for row with their ids, at cutover.
 * The schemas match (LegacySchemaTest) bar the columns renamed here; accounts become camis's
 * password accounts. It refuses a database that already holds any of what it copies, so it runs
 * once, into a freshly migrated database, while the old site takes no writes.
 */
final class LegacyImport extends Command
{
    protected $signature = 'legacy:import
        {--connection=legacy : The old database\'s connection (config/legacy.php fills "legacy")}
        {--force : Run outside local and testing without asking}';

    protected $description = 'Copy the old API\'s database into this one, keeping every id';

    /** Every table copied, in an order that puts each row after what it points at. */
    public const TABLES = [
        'users', 'profiles', 'follows', 'connections', 'integrations', 'personal_access_tokens',
        'site_settings', 'tests', 'figures', 'questions', 'materials', 'material_shares', 'courses',
        'course_items', 'classrooms', 'classroom_students', 'classroom_assignments', 'assignments',
        'attempts', 'answers', 'comments', 'comment_reactions', 'study_progress', 'generations',
        'url_slugs', 'course_seed_runs', 'daily_metrics', 'notifications',
    ];

    /** Old column => new column. */
    private const RENAMED = [
        'tests' => ['published_at' => 'made_public_at'],
        'materials' => ['published_at' => 'made_public_at'],
        'courses' => ['published_at' => 'made_public_at'],
    ];

    /** The migration's own settings row, which the old one replaces. */
    private const SEEDED = ['site_settings'];

    public function handle(): int
    {
        if (! app()->environment('local', 'testing') && ! $this->option('force')
            && ! $this->confirm('Copy the old database into '.DB::connection()->getDatabaseName().'?')) {
            return self::FAILURE;
        }
        $name = (string) $this->option('connection');
        if ($name === 'legacy' && config('database.connections.legacy') === null) {
            config(['database.connections.legacy' => config('legacy.database')]);
        }
        $from = DB::connection($name);
        $to = DB::connection();

        $held = array_values(array_filter(self::TABLES, fn (string $t): bool => ! in_array($t, self::SEEDED, true) && $to->table($t)->exists()));
        if ($held !== []) {
            $this->error('This database already holds '.implode(', ', $held).': import into a freshly migrated one.');

            return self::FAILURE;
        }

        Schema::disableForeignKeyConstraints();
        try {
            $to->transaction(function () use ($from, $to): void {
                foreach (self::SEEDED as $table) {
                    $to->table($table)->delete();
                }
                foreach (self::TABLES as $table) {
                    $copied = $this->copy($from, $to, $table);
                    $this->line(sprintf('%-24s %d', $table, $copied));
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // camis's grants read the Spatie role; User keeps it in step with `role` (assignRole).
        User::query()->orderBy('id')->each(fn (User $user) => $user->syncRoles([$user->role->value]));
        $this->info('Imported. Every account signs in again, with its old password or Google.');

        return self::SUCCESS;
    }

    private function copy(Connection $from, Connection $to, string $table): int
    {
        $renamed = self::RENAMED[$table] ?? [];
        $target = array_flip(Schema::getColumnListing($table));
        // notifications' id is a uuid; its order is `sequence`.
        $key = Schema::connection($from->getName())->hasColumn($table, 'sequence') ? 'sequence' : 'id';
        $copied = 0;
        $from->table($table)->orderBy($key)->chunk(500, function ($rows) use ($to, $table, $renamed, $target, &$copied): void {
            $batch = [];
            foreach ($rows as $row) {
                $values = [];
                foreach ((array) $row as $column => $value) {
                    $column = $renamed[$column] ?? $column;
                    if (isset($target[$column])) {
                        $values[$column] = $value;
                    }
                }
                $batch[] = $table === 'users' ? $this->account($values) : $values;
            }
            $to->table($table)->insert($batch);
            $copied += count($batch);
        });
        $source = $from->table($table)->count();
        if ($copied !== $source) {
            throw new \RuntimeException("{$table}: copied {$copied} of {$source} rows");
        }

        return $copied;
    }

    /**
     * An old account as camis's: a password ("local") account whose username is its address, so
     * it signs in with it; Google signs it in by address too (CAMIS_LINK_BY_EMAIL=google). An
     * account made with Google has no password until it sets one through "Forgot password?".
     *
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private function account(array $values): array
    {
        $email = mb_strtolower((string) $values['email']);

        return [
            ...$values,
            'email' => $email,
            'username' => $email,
            'provider' => 'local',
            'confirmed' => $values['email_verified_at'] !== null,
            'blocked' => $values['deactivated_at'] !== null,
        ];
    }
}
