<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialController@store, at api/materials: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialStore extends LegacyRoute implements MaterialStoreEndpoint
{
}
