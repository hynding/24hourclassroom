<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CommentStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CommentController@store, at api/comments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CommentStore extends LegacyRoute implements CommentStoreEndpoint
{
}
