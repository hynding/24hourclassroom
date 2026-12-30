<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialDoneDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialDoneController@destroy, at api/materials/{material}/done: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialDoneDestroy extends LegacyRoute implements MaterialDoneDestroyEndpoint
{
}
