<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ProfileAvatarDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ProfileAvatarController@destroy, at api/profile/avatar: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ProfileAvatarDestroy extends LegacyRoute implements ProfileAvatarDestroyEndpoint
{
}
