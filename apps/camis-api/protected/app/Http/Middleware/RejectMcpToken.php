<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * The old RejectPersonalAccessToken, for an app whose sign-in tokens are Sanctum tokens too: only a
 * token made for the MCP endpoint (ability `mcp`, from McpTokenController) is turned away here.
 */
final class RejectMcpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        abort_if(
            $token instanceof PersonalAccessToken && in_array('mcp', $token->abilities ?? [], true),
            401,
            'Personal access tokens are only valid at the MCP endpoint.'
        );

        return $next($request);
    }
}
