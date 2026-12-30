<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\FollowStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\FollowController@store, at api/users/{user}/follow: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class FollowStore extends LegacyRoute implements FollowStoreEndpoint
{
}
