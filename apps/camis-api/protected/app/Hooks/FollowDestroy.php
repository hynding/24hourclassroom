<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\FollowDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\FollowController@destroy, at api/users/{user}/follow: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class FollowDestroy extends LegacyRoute implements FollowDestroyEndpoint
{
}
