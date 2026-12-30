<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestPublishPublishEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestPublishController@publish, at api/tests/{test}/publish: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestPublishPublish extends LegacyRoute implements TestPublishPublishEndpoint
{
}
