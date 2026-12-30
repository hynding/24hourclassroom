<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AttemptSubmitEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AttemptController@submit, at api/attempts/{attempt}/submit: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AttemptSubmit extends LegacyRoute implements AttemptSubmitEndpoint
{
}
