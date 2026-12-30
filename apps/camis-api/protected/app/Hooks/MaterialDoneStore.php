<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialDoneStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialDoneController@store, at api/materials/{material}/done: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialDoneStore extends LegacyRoute implements MaterialDoneStoreEndpoint
{
}
