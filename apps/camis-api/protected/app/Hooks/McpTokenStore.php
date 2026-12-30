<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\McpTokenStoreEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\McpTokenController@store, at api/integrations/mcp-tokens: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class McpTokenStore extends LegacyRoute implements McpTokenStoreEndpoint
{
}
