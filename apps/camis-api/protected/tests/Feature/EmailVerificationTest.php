<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

// As on the old API: a new account may sign in before it verifies its address, a sign-up mails the
// verification link, and the link marks the address verified (and camis's confirmed with it).
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // As deployed (README, Accounts).
        config(['camis.users_permissions.register.allowed_fields' => ['name']]);
    }

    public function test_a_sign_up_mails_the_link_and_the_link_verifies(): void
    {
        Notification::fake();
        $this->postJson('/api/auth/local/register', [
            'username' => 'ann@example.test', 'email' => 'ann@example.test', 'password' => 'secret-pass-1',
            'name' => 'Ann', 'role' => 'teacher',
        ])->assertOk()->assertJsonStructure(['jwt']);
        $user = User::query()->where('email', 'ann@example.test')->sole();
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);

        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($link)->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue((bool) $user->confirmed);
    }

    public function test_an_unverified_account_signs_in(): void
    {
        $this->postJson('/api/auth/local/register', [
            'username' => 'bo@example.test', 'email' => 'bo@example.test', 'password' => 'secret-pass-1', 'role' => 'teacher',
        ])->assertOk();
        $this->postJson('/api/auth/local', ['identifier' => 'bo@example.test', 'password' => 'secret-pass-1'])
            ->assertOk()->assertJsonStructure(['jwt', 'user']);
    }
}
