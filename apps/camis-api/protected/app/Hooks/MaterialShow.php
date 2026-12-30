<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialShowController, at api/materials/{material}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialShow extends LegacyRoute implements MaterialShowEndpoint
{
}
