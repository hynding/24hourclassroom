<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialPublishUnpublishEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialPublishController@unpublish, at api/materials/{material}/unpublish: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialPublishUnpublish extends LegacyRoute implements MaterialPublishUnpublishEndpoint
{
}
