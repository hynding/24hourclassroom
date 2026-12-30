<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialShareIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialShareController@index, at api/materials/{material}/shares: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialShareIndex extends LegacyRoute implements MaterialShareIndexEndpoint
{
}
