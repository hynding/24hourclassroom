<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\GenerationStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\GenerationController@store, at api/generations: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class GenerationStore extends LegacyRoute implements GenerationStoreEndpoint
{
}
