<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken as Middleware;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * The framework's CSRF check, with the admin panel's XSRF cookie under its
 * own name. Both sessions live on the API host, and the SPA's XSRF-TOKEN may
 * be set for the whole domain: two cookies of one name would leave the
 * panel's scripts reading the wrong token (419 on every form).
 */
class ValidateCsrfToken extends Middleware
{
    protected function newCookie($request, $config)
    {
        $cookie = parent::newCookie($request, $config);

        if (! SeparateAdminSession::inUse($request)) {
            return $cookie;
        }

        return new Cookie(
            SeparateAdminSession::XSRF_COOKIE,
            $cookie->getValue(),
            $cookie->getExpiresTime(),
            $cookie->getPath(),
            $cookie->getDomain(),
            $cookie->isSecure(),
            false,
            false,
            $cookie->getSameSite(),
        );
    }
}
