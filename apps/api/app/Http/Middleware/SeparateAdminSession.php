<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The API host's own pages (the admin panel, its login, settings) keep their
 * own session cookie, apart from the SPA's. Without this, signing in on the
 * SPA signed you in to the admin panel too (and the reverse), because the
 * SPA's Sanctum sign-in is a session on this host.
 *
 * Runs on the web group, ahead of StartSession (bootstrap/app.php). API
 * routes never see it: the SPA's stateful requests keep the default cookie.
 * The few web routes the SPA itself uses stay on the SPA's session.
 */
class SeparateAdminSession
{
    /** Request attribute set while the panel's session is in use. */
    public const ATTRIBUTE = 'admin_session';

    /** The panel's XSRF cookie; the SPA's is XSRF-TOKEN. resources/js/app.tsx names it too. */
    public const XSRF_COOKIE = 'XSRF-TOKEN-ADMIN';

    /**
     * Web routes that belong to the SPA's session: Sanctum's CSRF cookie and
     * Google sign-in (which ends on the SPA). `verify-email/{id}/{hash}` needs
     * no session at all (signed link).
     */
    private const SPA_PATHS = ['sanctum/csrf-cookie', 'auth/google/redirect', 'auth/google/callback'];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array(trim($request->path(), '/'), self::SPA_PATHS, true)) {
            return $next($request);
        }

        // The store StartSession is about to use, renamed for this request
        // only: config is left alone except the domain, which is put back,
        // because one process (a test, a queue worker) may serve both kinds.
        $store = app('session')->driver();
        $name = $store->getName();
        $domain = config('session.domain');
        $store->setName(self::cookieName());
        // Host-only: the SPA's cookie may span the whole domain
        // (SESSION_DOMAIN=.example.com); the panel's never needs to.
        config(['session.domain' => null]);
        $request->attributes->set(self::ATTRIBUTE, true);

        try {
            return $next($request);
        } finally {
            $store->setName($name);
            config(['session.domain' => $domain]);
        }
    }

    public static function cookieName(): string
    {
        return config('session.cookie').'_admin';
    }

    public static function inUse(Request $request): bool
    {
        return (bool) $request->attributes->get(self::ATTRIBUTE, false);
    }
}
