<?php

return [
    App\Providers\AppServiceProvider::class,
    // The admin panel camis generates (apps/api/camis), at /panel beside the old /admin.
    App\Providers\Filament\PanelPanelProvider::class,
];
