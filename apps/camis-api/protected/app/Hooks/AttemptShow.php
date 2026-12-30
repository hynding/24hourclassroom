<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AttemptShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AttemptController@show, at api/attempts/{attempt}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AttemptShow extends LegacyRoute implements AttemptShowEndpoint
{
}
