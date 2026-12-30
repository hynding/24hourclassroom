<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionStoreByCodeEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@storeByCode, at api/connections/code/{code}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionStoreByCode extends LegacyRoute implements ConnectionStoreByCodeEndpoint
{
}
