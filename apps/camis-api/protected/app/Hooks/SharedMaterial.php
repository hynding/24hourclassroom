<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\SharedMaterialEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\SharedMaterialController, at api/materials/shared: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class SharedMaterial extends LegacyRoute implements SharedMaterialEndpoint
{
}
