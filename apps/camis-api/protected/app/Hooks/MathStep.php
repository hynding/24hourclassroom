<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MathStepEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MathStepController, at api/math/step: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MathStep extends LegacyRoute implements MathStepEndpoint
{
}
