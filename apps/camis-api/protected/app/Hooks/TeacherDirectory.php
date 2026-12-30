<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\TeacherDirectoryEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\TeacherDirectoryController, at api/teachers: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class TeacherDirectory extends LegacyRoute implements TeacherDirectoryEndpoint
{
}
