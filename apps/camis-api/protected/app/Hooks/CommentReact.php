<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CommentReactEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CommentController@react, at api/comments/{comment}/reaction: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CommentReact extends LegacyRoute implements CommentReactEndpoint
{
}
