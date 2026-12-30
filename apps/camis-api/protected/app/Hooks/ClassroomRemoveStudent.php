<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\ClassroomRemoveStudentEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\ClassroomController@removeStudent, at api/classes/{classroom}/students/{user}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class ClassroomRemoveStudent extends LegacyRoute implements ClassroomRemoveStudentEndpoint
{
}
