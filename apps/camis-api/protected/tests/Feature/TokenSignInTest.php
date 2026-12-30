<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The web app's token mode end to end: camis's sign-in answers a bearer token, and every old
 * route reads the signed-in person from it, those that also serve guests included. The old suite
 * signs in with actingAs, so it cannot see this.
 */
class TokenSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['camis.users_permissions.register.allowed_fields' => ['name']]);
    }

    private function signUp(string $email): string
    {
        return (string) $this->postJson('/api/auth/local/register', [
            'username' => $email, 'email' => $email, 'password' => 'Passw0rd!long', 'name' => 'Ms Rivera', 'role' => 'teacher',
        ])->assertOk()->json('jwt');
    }

    public function test_a_bearer_token_signs_in_the_routes_that_also_serve_guests(): void
    {
        $token = $this->signUp('rivera@example.test');
        $owner = User::query()->sole();
        $owner->forceFill(['email_verified_at' => now()])->save();
        $course = DB::table('courses')->insertGetId([
            'user_id' => $owner->id, 'title' => 'Draft', 'subject' => 'science', 'grade_level' => '9-12',
            'visibility' => 'private', 'comment_reactions' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->getJson("/api/courses/{$course}")->assertNotFound();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/courses/{$course}")->assertOk()->assertJsonPath('title', 'Draft');
        $this->app['auth']->forgetGuards();
        $me = $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('email', 'rivera@example.test');
        // The old payload: no camis account columns, never a reset or confirmation token.
        foreach (['username', 'document_id', 'provider', 'reset_password_token', 'confirmation_token', 'confirmed', 'blocked', 'roles', 'password'] as $hidden) {
            $this->assertArrayNotHasKey($hidden, $me->json(), $hidden);
        }
    }
}
