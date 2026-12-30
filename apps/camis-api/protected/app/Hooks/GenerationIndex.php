<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\GenerationIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\GenerationController@index, at api/generations: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class GenerationIndex extends LegacyRoute implements GenerationIndexEndpoint
{
}
