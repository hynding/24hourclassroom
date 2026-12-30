<?php

// Hand-written API routes. camis never overwrites this file.

use App\Support\LegacyRoute;
use App\Support\LegacyRoutes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The old routes no IR endpoint can carry (a dot in the path: api/sitemap.xml), run as LegacyRoute runs
// the rest.
foreach (LegacyRoutes::CUSTOM as [$method, $uri, $action, $middleware, $wheres]) {
    Route::match([$method], substr($uri, strlen('api/')), fn (Request $request) => LegacyRoute::run($request, $method, $uri, $action, $middleware, $wheres));
}
