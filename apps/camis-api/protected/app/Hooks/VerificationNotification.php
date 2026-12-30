<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\VerificationNotificationEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\Auth\VerificationNotificationController, at api/auth/verification-notification: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class VerificationNotification extends LegacyRoute implements VerificationNotificationEndpoint
{
}
