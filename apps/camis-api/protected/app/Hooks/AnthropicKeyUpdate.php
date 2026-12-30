<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\AnthropicKeyUpdateEndpoint;
use App\Support\LegacyRoute;

/** App\Http\Controllers\Api\AnthropicKeyController@update, at api/integrations/anthropic-key: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class AnthropicKeyUpdate extends LegacyRoute implements AnthropicKeyUpdateEndpoint
{
}
