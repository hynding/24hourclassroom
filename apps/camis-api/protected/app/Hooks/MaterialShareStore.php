<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialShareStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialShareController@store, at api/materials/{material}/shares: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialShareStore extends LegacyRoute implements MaterialShareStoreEndpoint
{
}
