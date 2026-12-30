<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\LookShowForStudentEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\LookController@showForStudent, at api/students/{user}/look: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class LookShowForStudent extends LegacyRoute implements LookShowForStudentEndpoint
{
}
