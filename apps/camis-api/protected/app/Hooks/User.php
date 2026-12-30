<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\UserEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CurrentUserController, at api/user: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class User extends LegacyRoute implements UserEndpoint
{
}
