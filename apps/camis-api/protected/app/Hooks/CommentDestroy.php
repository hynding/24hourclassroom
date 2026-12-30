<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CommentDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CommentController@destroy, at api/comments/{comment}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CommentDestroy extends LegacyRoute implements CommentDestroyEndpoint
{
}
