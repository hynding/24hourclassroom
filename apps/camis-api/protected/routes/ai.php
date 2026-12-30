<?php

// The old API's MCP server (apps/api routes/ai.php), loaded by laravel/mcp's own provider with no
// group and no prefix: /mcp/teacher on the API host. Sign-in tokens are Sanctum tokens here too, so
// RequireMcpToken stands where `abilities:mcp` stood, which a full-access sign-in token would pass.

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsTeacher;
use App\Http\Middleware\RejectTransientToken;
use App\Http\Middleware\RequireMcpToken;
use App\Mcp\Servers\TeacherServer;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/teacher', TeacherServer::class)
    ->middleware(['auth:sanctum', RejectTransientToken::class, RequireMcpToken::class, EnsureEmailIsVerified::class,
        EnsureUserIsActive::class, EnsureUserIsTeacher::class, 'throttle:mcp']);
