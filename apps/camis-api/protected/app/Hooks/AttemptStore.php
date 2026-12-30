<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AttemptStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AttemptController@store, at api/tests/{test}/attempts: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AttemptStore extends LegacyRoute implements AttemptStoreEndpoint
{
}
