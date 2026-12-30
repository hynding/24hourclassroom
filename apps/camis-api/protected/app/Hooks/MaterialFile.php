<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialFileEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialFileController, at api/materials/{material}/file: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialFile extends LegacyRoute implements MaterialFileEndpoint
{
}
