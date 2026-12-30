<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialController@destroy, at api/materials/{material}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialDestroy extends LegacyRoute implements MaterialDestroyEndpoint
{
}
