<?php

namespace App\Http\Controllers\Api;

use App\Enums\VisitorType;
use App\Http\Controllers\Controller;
use App\Support\Metrics;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * POST /api/analytics/visitor: one anonymous count of a home-page "who's
 * visiting?" answer (VisitorType), so the owner can see who the site
 * reaches. Like PageViewController: no auth, no cookies, nothing stored
 * but the day's total for that answer, and always 204.
 */
class VisitorCountController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $type = is_string($request->input('type')) ? VisitorType::tryFrom($request->input('type')) : null;
        if ($type !== null && ! Metrics::isBot($request->userAgent())) {
            Metrics::bump(Metrics::VISITOR, $type->value);
        }

        return response()->noContent();
    }
}
