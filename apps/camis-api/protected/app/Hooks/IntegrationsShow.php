<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\IntegrationsShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\IntegrationsController@show, at api/integrations: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class IntegrationsShow extends LegacyRoute implements IntegrationsShowEndpoint
{
}
