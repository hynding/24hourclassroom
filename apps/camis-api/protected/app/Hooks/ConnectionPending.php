<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ConnectionPendingEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ConnectionController@pending, at api/connections/pending: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ConnectionPending extends LegacyRoute implements ConnectionPendingEndpoint
{
}
