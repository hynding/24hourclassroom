<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * legacy:import against a database built by the old API's own migrations (config/legacy.php):
 * every row and id arrives, renamed columns included, and the accounts sign in as before.
 */
class LegacyImportTest extends TestCase
{
    use RefreshDatabase;

    private const DATABASE = 'camis_legacy_import_test';

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('The old schema is MySQL.');
        }
        DB::connection()->statement('CREATE DATABASE IF NOT EXISTS '.self::DATABASE);
        config(['database.connections.legacy' => [...config('database.connections.mysql'), 'database' => self::DATABASE]]);
        DB::purge('legacy');
        Artisan::call('migrate:fresh', ['--database' => 'legacy', '--path' => config('legacy.migrations'), '--realpath' => true, '--force' => true]);
    }

    /** @param array<string, mixed> $row */
    private function old(string $table, array $row): int
    {
        return (int) DB::connection('legacy')->table($table)->insertGetId($row + ['created_at' => now(), 'updated_at' => now()]);
    }

    public function test_every_row_arrives_with_its_id_and_the_accounts_sign_in(): void
    {
        $old = DB::connection('legacy');
        $teacher = $this->old('users', ['id' => 41, 'name' => 'Ms Rivera', 'email' => 'Rivera@Example.test', 'role' => 'teacher', 'password' => Hash::make('old-secret-1'), 'email_verified_at' => now(), 'google_id' => 'g-1']);
        $student = $this->old('users', ['id' => 57, 'name' => 'Sam', 'email' => 'sam@example.test', 'role' => 'student', 'password' => Hash::make('old-secret-2'), 'deactivated_at' => now()]);
        $test = $this->old('tests', ['id' => 900, 'user_id' => $teacher, 'title' => 'Cells', 'subject' => 'science', 'grade_level' => '9-12', 'visibility' => 'public', 'published_at' => '2026-11-01 10:00:00']);
        $this->old('questions', ['id' => 9001, 'test_id' => $test, 'position' => 1, 'type' => 'short_answer', 'prompt' => 'Why?', 'answer' => '"cells"', 'points' => 1]);
        $this->old('assignments', ['id' => 77, 'test_id' => $test, 'student_id' => $student, 'teacher_id' => $teacher]);
        $old->table('site_settings')->updateOrInsert(['id' => 1], ['name' => 'Old name', 'created_at' => now(), 'updated_at' => now()]);
        $old->table('daily_metrics')->insert(['day' => '2026-12-01', 'metric' => 'view', 'dim' => '/', 'count' => 12]);
        $old->table('notifications')->insert(['id' => 'e3f2a1b0-0000-4000-8000-000000000001', 'type' => 'App\\Notifications\\TestAssigned', 'notifiable_type' => User::class, 'notifiable_id' => $student, 'data' => '{"test_id":900}', 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('legacy:import')->assertSuccessful();

        $this->assertSame([41, 57], User::query()->orderBy('id')->pluck('id')->all());
        $rivera = User::query()->findOrFail(41);
        $this->assertSame(['rivera@example.test', 'rivera@example.test', 'local'], [$rivera->email, $rivera->username, $rivera->provider]);
        $this->assertTrue((bool) $rivera->confirmed);
        $this->assertSame(['teacher'], $rivera->roles()->pluck('name')->all());
        $this->assertSame(Role::Teacher, $rivera->role);
        $sam = User::query()->findOrFail(57);
        $this->assertTrue((bool) $sam->blocked);
        $this->assertFalse((bool) $sam->confirmed);
        $this->assertStringStartsWith('2026-11-01 10:00:00', (string) DB::table('tests')->where('id', 900)->value('made_public_at'));
        $this->assertSame(9001, (int) DB::table('questions')->where('test_id', 900)->value('id'));
        $this->assertSame(77, (int) DB::table('assignments')->value('id'));
        $this->assertSame('Old name', DB::table('site_settings')->where('id', 1)->value('name'));
        $this->assertSame(12, (int) DB::table('daily_metrics')->value('count'));
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', 57)->count());

        $this->artisan('legacy:check')->expectsOutputToContain('Everything arrived.')->assertSuccessful();
        DB::table('daily_metrics')->delete();
        $this->artisan('legacy:check')->expectsOutputToContain('BAD daily_metrics')->assertFailed();

        // The old password signs in; a deactivated account is refused, as before.
        $this->postJson('/api/auth/local', ['identifier' => 'Rivera@example.test', 'password' => 'old-secret-1'])->assertOk();
        $this->postJson('/api/auth/local', ['identifier' => 'sam@example.test', 'password' => 'old-secret-2'])->assertStatus(400);
        // A new row takes the next id after the copied ones.
        $this->assertGreaterThan(900, (int) DB::table('tests')->insertGetId(['user_id' => 41, 'title' => 'New', 'subject' => 'science', 'grade_level' => '9-12', 'visibility' => 'private', 'created_at' => now(), 'updated_at' => now()]));
    }

    public function test_it_refuses_a_database_that_already_holds_rows(): void
    {
        $this->old('users', ['name' => 'A', 'email' => 'a@example.test', 'role' => 'teacher', 'password' => 'x']);
        User::factory()->create();

        $this->artisan('legacy:import')->expectsOutputToContain('already holds users')->assertFailed();
        $this->assertSame(1, User::query()->count());
    }
}
