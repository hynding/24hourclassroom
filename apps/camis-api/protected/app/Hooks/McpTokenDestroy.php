<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\McpTokenDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\McpTokenController@destroy, at api/integrations/mcp-tokens/{id}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class McpTokenDestroy extends LegacyRoute implements McpTokenDestroyEndpoint
{
}
