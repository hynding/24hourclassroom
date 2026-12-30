<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialController@index, at api/materials: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialIndex extends LegacyRoute implements MaterialIndexEndpoint
{
}
