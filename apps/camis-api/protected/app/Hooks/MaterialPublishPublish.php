<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialPublishPublishEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialPublishController@publish, at api/materials/{material}/publish: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialPublishPublish extends LegacyRoute implements MaterialPublishPublishEndpoint
{
}
