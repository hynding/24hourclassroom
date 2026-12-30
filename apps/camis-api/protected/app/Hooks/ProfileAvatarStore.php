<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ProfileAvatarStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ProfileAvatarController@store, at api/profile/avatar: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ProfileAvatarStore extends LegacyRoute implements ProfileAvatarStoreEndpoint
{
}
