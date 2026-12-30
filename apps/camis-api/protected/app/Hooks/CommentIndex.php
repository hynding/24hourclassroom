<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CommentIndexEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CommentController@index, at api/comments: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CommentIndex extends LegacyRoute implements CommentIndexEndpoint
{
}
