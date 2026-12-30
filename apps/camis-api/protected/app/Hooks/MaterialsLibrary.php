<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialsLibraryEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialsLibraryController, at api/library/materials: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialsLibrary extends LegacyRoute implements MaterialsLibraryEndpoint
{
}
