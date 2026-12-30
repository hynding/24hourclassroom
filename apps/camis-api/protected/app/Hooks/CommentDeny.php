<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CommentDenyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CommentController@deny, at api/comments/{comment}/deny: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CommentDeny extends LegacyRoute implements CommentDenyEndpoint
{
}
