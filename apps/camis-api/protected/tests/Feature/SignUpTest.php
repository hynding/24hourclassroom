<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Sign-up through camis's register, screened by App\Hooks\SignUpScreen (old RegisterController). */
class SignUpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        config(['camis.users_permissions.register.allowed_fields' => ['name']]);
    }

    /** @param array<string, mixed> $extra */
    private function register(array $extra): \Illuminate\Testing\TestResponse
    {
        $email = Str::lower(Str::random(10)).'@example.com';

        return $this->postJson('/api/auth/local/register', [
            'username' => $email,
            'email' => $email,
            'password' => 'Passw0rd!long',
            'name' => 'Ms Rivera',
            ...$extra,
        ]);
    }

    public function test_a_teacher_signs_up_with_a_name_and_gets_the_role_both_ways(): void
    {
        $this->register(['role' => 'teacher'])->assertOk()->assertJsonStructure(['jwt', 'user']);
        $user = User::query()->latest('id')->firstOrFail();
        $this->assertSame('Ms Rivera', $user->name);
        $this->assertSame(Role::Teacher, $user->role);
        $this->assertSame(['teacher'], $user->roles()->pluck('name')->all());
    }

    public function test_a_student_needs_a_birth_month_and_year_and_13_years(): void
    {
        $this->register(['role' => 'student'])->assertStatus(400)
            ->assertJsonPath('error.message', 'Choose the month and year you were born.');
        $year = (int) now()->year;
        $this->register(['role' => 'student', 'birthMonth' => 1, 'birthYear' => $year - 10])->assertStatus(400)
            ->assertJsonPath('error.message', \App\Support\AgeScreen::UNDER_AGE)
            // Beside the birth year on the form, as the old API's 422 put it.
            ->assertJsonPath('error.details.errors.0.path', ['birthYear']);
        $this->assertSame(0, User::query()->count());

        $this->register(['role' => 'student', 'birthMonth' => 1, 'birthYear' => $year - 20])->assertOk();
        $this->assertSame(Role::Student, User::query()->sole()->role);
        $this->assertSame(['student'], User::query()->sole()->roles()->pluck('name')->all());
    }

    public function test_nobody_signs_up_as_admin_or_without_a_role(): void
    {
        $this->register(['role' => 'admin'])->assertStatus(400)->assertJsonPath('error.details.errors.0.path', ['role']);
        $this->register([])->assertStatus(400);
        $this->assertSame(0, User::query()->count());
    }

    public function test_closed_registration_refuses_with_the_owners_message(): void
    {
        // The settings row exists from the first migration on.
        SiteSetting::query()->findOrFail(1)->update(['registration_open' => false, 'registration_message' => 'Back in January.']);
        // 403, as the old API answered: the forms show the closed notice for it.
        $this->register(['role' => 'teacher'])->assertStatus(403)
            ->assertJsonPath('error.name', 'ForbiddenError')->assertJsonPath('error.message', 'Back in January.');
    }

    public function test_deactivating_blocks_sign_in_and_verifying_confirms(): void
    {
        $this->register(['role' => 'teacher'])->assertOk();
        $user = User::query()->sole();
        $user->forceFill(['deactivated_at' => now(), 'email_verified_at' => now()])->save();
        $this->assertTrue($user->fresh()->blocked);
        $this->assertTrue($user->fresh()->confirmed);
        $this->postJson('/api/auth/local', ['identifier' => $user->email, 'password' => 'Passw0rd!long'])
            ->assertStatus(400);

        $user->forceFill(['deactivated_at' => null])->save();
        $this->postJson('/api/auth/local', ['identifier' => $user->email, 'password' => 'Passw0rd!long'])
            ->assertOk();
    }
}
