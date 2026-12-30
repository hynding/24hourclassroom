<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\NotificationUnreadCountEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\NotificationController@unreadCount, at api/notifications/unread-count: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class NotificationUnreadCount extends LegacyRoute implements NotificationUnreadCountEndpoint
{
}
