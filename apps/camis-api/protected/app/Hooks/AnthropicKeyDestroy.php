<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AnthropicKeyDestroyEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AnthropicKeyController@destroy, at api/integrations/anthropic-key: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AnthropicKeyDestroy extends LegacyRoute implements AnthropicKeyDestroyEndpoint
{
}
