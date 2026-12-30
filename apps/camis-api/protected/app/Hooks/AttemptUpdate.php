<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AttemptUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AttemptController@update, at api/attempts/{attempt}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AttemptUpdate extends LegacyRoute implements AttemptUpdateEndpoint
{
}
