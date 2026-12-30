<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\MaterialDoneCardsEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\MaterialDoneController@cards, at api/materials/{material}/cards: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class MaterialDoneCards extends LegacyRoute implements MaterialDoneCardsEndpoint
{
}
