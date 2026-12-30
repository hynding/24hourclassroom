<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ProfileUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ProfileController@update, at api/profile: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ProfileUpdate extends LegacyRoute implements ProfileUpdateEndpoint
{
}
