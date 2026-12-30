<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialShareDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialShareController@destroy, at api/materials/{material}/shares/{share}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialShareDestroy extends LegacyRoute implements MaterialShareDestroyEndpoint
{
}
