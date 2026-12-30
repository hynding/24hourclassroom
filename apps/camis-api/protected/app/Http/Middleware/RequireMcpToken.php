<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * The MCP endpoint takes only a token made for it (ability `mcp`, McpTokenController): Sanctum's
 * `abilities:mcp` would also pass a sign-in token, whose ability is `*`. 403, as Sanctum's check
 * answered a token minted for something else.
 */
final class RequireMcpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        abort_unless(
            $token instanceof PersonalAccessToken && in_array('mcp', $token->abilities ?? [], true),
            403,
            'Invalid ability provided.'
        );

        return $next($request);
    }
}
