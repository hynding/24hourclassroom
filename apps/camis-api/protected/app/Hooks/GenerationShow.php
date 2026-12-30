<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\GenerationShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\GenerationController@show, at api/generations/{generation}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class GenerationShow extends LegacyRoute implements GenerationShowEndpoint
{
}
