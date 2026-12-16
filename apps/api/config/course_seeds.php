<?php

return [
    // The command-line PHP that runs a seed started from /admin/seeded-courses.
    // Blank: App\Support\CourseSeedLauncher finds one (PHP_BINDIR/php, then
    // /usr/local/phpXY/bin/php, the DreamHost layout). Set it when the page
    // shows the wrong binary, e.g. SEED_PHP_BINARY=/usr/local/php83/bin/php.
    'php_binary' => env('SEED_PHP_BINARY'),

    // A run still queued this long after it was started never launched.
    'start_grace_seconds' => 120,

    // A run still "running" this long is treated as dead.
    'max_run_seconds' => 3 * 3600,
];
