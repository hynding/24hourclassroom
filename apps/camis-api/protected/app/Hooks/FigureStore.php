<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\FigureStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\FigureController@store, at api/figures: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class FigureStore extends LegacyRoute implements FigureStoreEndpoint
{
}
