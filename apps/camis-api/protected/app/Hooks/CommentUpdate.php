<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\CommentUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\CommentController@update, at api/comments/{comment}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class CommentUpdate extends LegacyRoute implements CommentUpdateEndpoint
{
}
