<?php

use App\Http\Middleware\SeparateAdminSession;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Cookie;

// The SPA signs in with a Sanctum session on the API host, and the admin
// panel is served by the same host: without SeparateAdminSession one sign-in
// opened both. These tests send the cookies by hand and start each request
// with fresh guards and session stores (sessions in files, so they outlive
// the store), the way a new PHP process would.

// A directory of their own, and no garbage-collection lottery: collecting
// walks the whole directory, and on a CI runner the system temp directory
// holds folders it may not read, which failed a request about 2% of the time.
beforeEach(function () {
    $dir = storage_path('framework/testing/sessions');
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    config(['session.driver' => 'file', 'session.files' => $dir, 'session.lottery' => [0, 100]]);
});

function freshRequest(): void
{
    app('auth')->forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');
}

function cookieNames($response): array
{
    return array_map(fn (Cookie $c) => $c->getName(), $response->headers->getCookies());
}

function cookieNamed($response, string $name): ?Cookie
{
    foreach ($response->headers->getCookies() as $cookie) {
        if ($cookie->getName() === $name) {
            return $cookie;
        }
    }

    return null;
}

test('the panel\'s pages use their own session and XSRF cookies, host-only', function () {
    config(['session.domain' => '.example.com']);

    $response = $this->get('/login')->assertOk();

    $names = cookieNames($response);
    expect($names)->toContain(SeparateAdminSession::cookieName(), SeparateAdminSession::XSRF_COOKIE)
        ->and($names)->not->toContain(config('session.cookie'), 'XSRF-TOKEN')
        ->and(cookieNamed($response, SeparateAdminSession::cookieName())->getDomain())->toBeNull()
        ->and(cookieNamed($response, SeparateAdminSession::XSRF_COOKIE)->getDomain())->toBeNull()
        // Put back for whatever the process serves next.
        ->and(config('session.domain'))->toBe('.example.com');
});

test('the SPA keeps the default cookies, on the configured domain', function () {
    config(['session.domain' => '.example.com']);

    $response = $this->withHeader('Referer', 'http://localhost:3333')->get('/sanctum/csrf-cookie');

    $names = cookieNames($response);
    expect($names)->toContain(config('session.cookie'), 'XSRF-TOKEN')
        ->and($names)->not->toContain(SeparateAdminSession::cookieName(), SeparateAdminSession::XSRF_COOKIE)
        ->and(cookieNamed($response, config('session.cookie'))->getDomain())->toBe('.example.com');
});

test('a sign-in on the SPA does not open the admin panel', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $login = $this->withHeader('Referer', 'http://localhost:3333')
        ->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'password'])
        ->assertNoContent();
    $spaCookie = cookieNamed($login, config('session.cookie'));
    expect($spaCookie)->not->toBeNull();

    freshRequest();

    $this->withUnencryptedCookies([config('session.cookie') => $spaCookie->getValue()])
        ->get('/admin/users')
        ->assertRedirect('/login');
});

test('a sign-in on the panel does not sign the SPA in, but does open the panel', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);

    $login = $this->post('/login', ['email' => $teacher->email, 'password' => 'password']);
    $login->assertRedirect();
    $adminCookie = cookieNamed($login, SeparateAdminSession::cookieName());
    expect($adminCookie)->not->toBeNull()
        ->and(cookieNames($login))->not->toContain(config('session.cookie'));

    freshRequest();

    $this->withHeader('Referer', 'http://localhost:3333')
        ->withUnencryptedCookies([SeparateAdminSession::cookieName() => $adminCookie->getValue()])
        ->getJson('/api/user')
        ->assertUnauthorized();

    freshRequest();

    $this->withUnencryptedCookies([SeparateAdminSession::cookieName() => $adminCookie->getValue()])
        ->get('/dashboard')
        ->assertOk();
});

test('the verification link works with no session at all', function () {
    $user = User::factory()->unverified()->create();
    Event::fake();

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->get($url)->assertRedirect(App\Support\FrontendRedirect::spaOrigin().'/?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
});

test('the verification link refuses a wrong hash, a tampered link and a deactivated account', function () {
    $user = User::factory()->unverified()->create();

    $wrong = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1('other@example.com')]);
    $this->get($wrong)->assertForbidden();

    $good = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->get(str_replace('/verify-email/'.$user->id.'/', '/verify-email/'.($user->id + 1).'/', $good))->assertForbidden();

    $user->forceFill(['deactivated_at' => now()])->save();
    $this->get($good)->assertRedirect(App\Support\FrontendRedirect::spaOrigin().'/login?error=deactivated');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});
