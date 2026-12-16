<?php

namespace App\Providers;

use App\Ai\AnthropicGateway;
use App\Ai\HttpAnthropicGateway;
use App\Ai\Sleeper;
use App\Ai\SystemSleeper;
use App\Support\FrontendRedirect;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Every generation test swaps these two for FakeAnthropicGateway and
        // NoopSleeper through the fakeAnthropic() helper, so nothing in the
        // suite opens a socket or waits a second.
        $this->app->singleton(AnthropicGateway::class, HttpAnthropicGateway::class);
        $this->app->singleton(Sleeper::class, SystemSleeper::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return FrontendRedirect::spaOrigin()
                .'/reset-password?token='.$token
                .'&email='.urlencode($notifiable->getEmailForPasswordReset());
        });

        // Constrains EVERY {material} registration at once (there is no
        // RouteServiceProvider in this app). Without it, the public
        // GET /materials/{material} could swallow /materials/shared depending
        // on registration order or what the route cache produced.
        Route::pattern('material', '[0-9]+');

        // Same reason: GET /courses/{course} must never swallow
        // /courses/candidates.
        Route::pattern('course', '[0-9]+');

        Route::pattern('comment', '[0-9]+');

        // GET|POST /classes/join must never bind as a class id.
        Route::pattern('classroom', '[0-9]+');
        Route::pattern('classAssignment', '[0-9]+');

        // {share} is resolved by hand inside MaterialShareController::destroy
        // (after the author check, so share ids are not an oracle); without a
        // pattern a non-numeric segment would reach `int $share` as a string.
        Route::pattern('share', '[0-9]+');

        // A top-level <a href> navigation to the API host sends that host's
        // session cookie (SameSite=Lax allows top-level GET), so Sanctum
        // resolves the user and a throttle:60,1 download would draw on the
        // caller's single 60/min budget -- the CLAUDE.md gotcha. Downloads get
        // their own bucket. At 30/min per person, a 429 is a scripted client.
        RateLimiter::for('figures', fn (Request $request) => Limit::perMinute(3000)->by($request->ip()));

        RateLimiter::for('downloads', fn (Request $request) => Limit::perMinute(30)
            ->by($request->user()?->id ?: $request->ip()));

        // The MCP route's own bucket, keyed on the TOKEN, not the user: a
        // teacher's Claude client hammering /mcp/teacher must not spend the
        // 60/min that teacher's own SPA session draws on (the shared-bucket
        // gotcha in CLAUDE.md). The key resolves because auth:sanctum
        // precedes throttle:mcp in the resolved middleware order (see
        // routes/ai.php) -- Illuminate\Auth\Middleware\Authenticate implements
        // AuthenticatesRequests, which sits ahead of ThrottleRequests in the
        // framework's priority list, and it calls Auth::shouldUse('sanctum')
        // so $request->user() reaches the token user here. The ip() fallback
        // is therefore unreachable in practice on this route -- it is kept
        // only as a guard, in case that ordering ever changes.
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(60)
            ->by('mcp:'.($request->user()?->currentAccessToken()?->id ?? $request->ip())));

        // The admin's resend-verification button. A NAMED limiter: an inline
        // throttle:6,1 keys on sha1(user id) with no prefix and would share
        // one counter with both throttle:60,1 API groups (the CLAUDE.md
        // shared-bucket gotcha), so an admin who had just used the SPA would
        // get a raw 429 on their first click.
        // GET /api/page-head: every call comes from the SPA host's IP (its
        // index.php asks on each page load), so it must not share the guest
        // per-IP bucket the site config and auth routes draw on. Named, so
        // the key carries the limiter name.
        // POST /api/classes/join: a student typing a class code. Its own
        // bucket (the shared-bucket gotcha), small enough that guessing an
        // 8-character code is hopeless.
        RateLimiter::for('class-join', fn (Request $request) => Limit::perMinute(10)
            ->by('class-join:'.($request->user()?->id ?: $request->ip())));

        // Step checks while showing work: one per finished step, a class on one IP.
        RateLimiter::for('math-step', fn (Request $request) => Limit::perMinute(600)
            ->by('math-step:'.($request->user()?->id ?: $request->ip())));

        RateLimiter::for('page-head', fn (Request $request) => Limit::perMinute(600)
            ->by('page-head:'.$request->ip()));

        // GET /api/page-image: preview bots fetch a card per shared link; a
        // card is drawn once and then served from the cache.
        RateLimiter::for('page-image', fn (Request $request) => Limit::perMinute(120)
            ->by('page-image:'.$request->ip()));

        // POST /api/analytics/view: one per page a visitor opens. Its own
        // bucket, so counting never spends the guest per-IP budget that the
        // site config and auth routes share (the CLAUDE.md gotcha). Generous,
        // because a whole school can share one address; Metrics::classify
        // and bumpCapped are what bound the table.
        RateLimiter::for('analytics', fn (Request $request) => Limit::perMinute(1200)
            ->by('analytics:'.$request->ip()));

        RateLimiter::for('admin-resend', fn (Request $request) => Limit::perMinute(6)
            ->by('admin-resend:'.($request->user()?->id ?? $request->ip())));
    }
}
