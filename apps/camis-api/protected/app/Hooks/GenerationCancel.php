<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\GenerationCancelEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\GenerationCancelController, at api/generations/{generation}/cancel: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class GenerationCancel extends LegacyRoute implements GenerationCancelEndpoint
{
}
