<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\LibraryEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\LibraryController, at api/library: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class Library extends LegacyRoute implements LibraryEndpoint
{
}
