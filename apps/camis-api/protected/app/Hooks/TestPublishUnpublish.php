<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestPublishUnpublishEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestPublishController@unpublish, at api/tests/{test}/unpublish: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestPublishUnpublish extends LegacyRoute implements TestPublishUnpublishEndpoint
{
}
