<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CourseCatalogEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CourseCatalogController, at api/library/catalog: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CourseCatalog extends LegacyRoute implements CourseCatalogEndpoint
{
}
