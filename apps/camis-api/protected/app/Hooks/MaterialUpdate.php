<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialController@update, at api/materials/{material}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialUpdate extends LegacyRoute implements MaterialUpdateEndpoint
{
}
