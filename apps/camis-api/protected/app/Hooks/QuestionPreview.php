<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\QuestionPreviewEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\QuestionPreviewController, at api/questions/preview: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class QuestionPreview extends LegacyRoute implements QuestionPreviewEndpoint
{
}
