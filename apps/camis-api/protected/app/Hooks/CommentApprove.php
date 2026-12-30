<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CommentApproveEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CommentController@approve, at api/comments/{comment}/approve: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CommentApprove extends LegacyRoute implements CommentApproveEndpoint
{
}
