<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\PageHeadEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\PageHeadController, at api/page-head: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class PageHead extends LegacyRoute implements PageHeadEndpoint
{
}
