<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\NotificationReadEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\NotificationController@read, at api/notifications/read: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class NotificationRead extends LegacyRoute implements NotificationReadEndpoint
{
}
