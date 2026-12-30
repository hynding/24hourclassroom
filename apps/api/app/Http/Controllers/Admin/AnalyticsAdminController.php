<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AnalyticsReport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The analytics report (App\Support\AnalyticsReport), as the old admin's page. */
class AnalyticsAdminController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/analytics', AnalyticsReport::build(AnalyticsReport::days($request->query('days'))));
    }
}
