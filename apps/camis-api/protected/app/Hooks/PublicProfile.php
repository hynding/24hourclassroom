<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\PublicProfileEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\PublicProfileController, at api/profiles/{user}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class PublicProfile extends LegacyRoute implements PublicProfileEndpoint
{
}
