<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\NotificationIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\NotificationController@index, at api/notifications: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class NotificationIndex extends LegacyRoute implements NotificationIndexEndpoint
{
}
