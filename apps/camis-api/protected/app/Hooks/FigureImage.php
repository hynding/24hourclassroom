<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\FigureImageEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\FigureImageController, at api/figures/{figure}/image: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class FigureImage extends LegacyRoute implements FigureImageEndpoint
{
}
