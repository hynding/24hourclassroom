<?php

use App\Support\LegacyRoutes;

// The old ActiveMiddlewareTest's structural check, over the endpoints: every one that needs a
// signed-in caller also turns a deactivated one away. The old exemption, logout, is camis's own now.
test('every signed-in endpoint carries active', function () {
    $rows = collect(LegacyRoutes::ENDPOINTS)->merge(collect(LegacyRoutes::CUSTOM)->mapWithKeys(fn ($row) => [$row[1] => array_slice($row, 1)]));
    $signedIn = $rows->filter(fn ($row) => collect($row[2])->contains(fn ($m) => str_starts_with($m, 'Illuminate\Auth\Middleware\Authenticate')));

    expect($signedIn->keys())->toContain('User', 'ConnectionIndex')
        ->and($signedIn->count())->toBeGreaterThan(90);
    expect($signedIn->reject(fn ($row) => in_array('App\Http\Middleware\EnsureUserIsActive', $row[2], true))->keys()->all())->toBe([]);
});

