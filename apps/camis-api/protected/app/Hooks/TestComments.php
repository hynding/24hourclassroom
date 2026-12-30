<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TestCommentsEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TestCommentsController, at api/tests/{test}/comments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TestComments extends LegacyRoute implements TestCommentsEndpoint
{
}
