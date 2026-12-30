<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\PageImageEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\PageImageController, at api/page-image: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class PageImage extends LegacyRoute implements PageImageEndpoint
{
}
