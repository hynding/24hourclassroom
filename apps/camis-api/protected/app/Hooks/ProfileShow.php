<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ProfileShowEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ProfileController@show, at api/profile: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ProfileShow extends LegacyRoute implements ProfileShowEndpoint
{
}
