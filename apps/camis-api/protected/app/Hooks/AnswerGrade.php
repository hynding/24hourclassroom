<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AnswerGradeEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AnswerGradeController, at api/attempts/{attempt}/answers/{answer}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AnswerGrade extends LegacyRoute implements AnswerGradeEndpoint
{
}
