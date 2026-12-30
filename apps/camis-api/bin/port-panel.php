<?php

declare(strict_types=1);

/*
 * Bring the admin panel's hand-filled files from apps/api into the built app, over the stubs camis
 * seeds for them, so the embedded panel and this app run the same handlers:
 *
 *   php bin/port-panel.php <apps/api> <app>
 *
 * camis seeds an admin action's handler, a list filter, a page's or widget's data class, a choices
 * hook and a page's blade view once, as a stub the project fills in. apps/api's panel holds them
 * filled; this app's build (generated/filament) holds the stubs. Run after the overlay is copied:
 * a seeded file of apps/api (one without camis's generated marker) replaces the build's, and the
 * files camis generates (contracts, PanelActions) stay the build's own. A path in protected/ is
 * never written. Every path written is recorded in <app>/.legacy-panel, which bin/build-app.sh
 * clears before it copies the overlay.
 */

[$self, $from, $to] = $argv + [null, null, null];
if ($from === null || $to === null || ! is_dir("$from/app") || ! is_file("$to/artisan")) {
    fwrite(STDERR, "usage: php bin/port-panel.php <apps/api> <app>\n");
    exit(2);
}
$from = rtrim(realpath($from), '/');
$to = rtrim(realpath($to), '/');
$protected = realpath(__DIR__.'/../protected');

const SEEDED_DIRS = [
    'app/Filament/CamisPanel/Actions', 'app/Filament/CamisPanel/Choices', 'app/Filament/CamisPanel/Filters',
    'app/Filament/CamisPanel/Hints', 'app/Filament/CamisPanel/Pages', 'app/Filament/CamisPanel/Widgets',
    'resources/views/filament/pages',
];
const GENERATED_MARKER = '@camis:generated';
/** The columns camis names apart from the old ones, as bin/port-legacy.php renames them. */
const RENAMED_COLUMNS = ['published_at' => 'made_public_at'];

$record = "$to/.legacy-panel";
$written = [];
foreach (SEEDED_DIRS as $dir) {
    if (! is_dir("$from/$dir")) {
        continue;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$from/$dir", FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = substr($file->getPathname(), strlen($from) + 1);
        $content = file_get_contents($file->getPathname());
        if (str_contains($content, GENERATED_MARKER) || is_file("$protected/$path")) {
            continue;
        }
        foreach (RENAMED_COLUMNS as $old => $new) {
            $content = preg_replace("/(->(?:where|orWhere|orderBy|orderByDesc|latest|oldest|whereNull|whereNotNull)\\()'$old'/", "$1'$new'", $content);
        }
        @mkdir(dirname("$to/$path"), 0777, true);
        file_put_contents("$to/$path", $content);
        $written[] = $path;
    }
}
file_put_contents($record, implode("\n", $written)."\n");
fwrite(STDOUT, '✓ ported '.count($written)." panel files from $from\n");
