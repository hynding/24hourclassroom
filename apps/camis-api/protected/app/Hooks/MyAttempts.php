<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MyAttemptsEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MyAttemptsController, at api/attempts: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MyAttempts extends LegacyRoute implements MyAttemptsEndpoint
{
}
