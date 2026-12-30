<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@store, at api/connections/{user}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionStore extends LegacyRoute implements ConnectionStoreEndpoint
{
}
