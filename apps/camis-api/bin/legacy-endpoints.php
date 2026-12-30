<?php

/**
 * Declares every route of the old API (apps/api) as an IR endpoint at the same path, and writes the
 * hand-written side camis leaves to us: one thin handler per endpoint and the table they read.
 *
 *   php bin/legacy-endpoints.php ../api
 *
 * Rewrites camis.json's endpoints, each roles.json role's endpoint list,
 * protected/app/Support/LegacyRoutes.php and protected/app/Hooks/<Endpoint>.php. Run it again
 * after a route changes in apps/api; until cutover the old routes file is the source.
 */

declare(strict_types=1);

[$self, $from] = $argv + [null, null];
if ($from === null || ! is_file("$from/artisan")) {
    fwrite(STDERR, "usage: php bin/legacy-endpoints.php <apps/api>\n");
    exit(1);
}
$here = dirname(__DIR__);
$from = realpath($from);

// Ask the old app itself, so middleware come out resolved and in its priority order.
$dump = shell_exec(sprintf('cd %s && php -r %s', escapeshellarg($from), escapeshellarg(<<<'PHP'
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$router = app('router');
$out = [];
foreach ($router->getRoutes() as $r) {
    if (! str_starts_with($r->uri(), 'api/')) {
        continue;
    }
    $out[] = [
        'methods' => array_values(array_diff($r->methods(), ['HEAD'])),
        'uri' => $r->uri(),
        'action' => $r->getActionName(),
        'middleware' => $router->gatherRouteMiddleware($r),
        'wheres' => $r->wheres,
        'name' => $r->getName(),
    ];
}
echo json_encode($out);
PHP)));
$routes = json_decode((string) $dump, true, flags: JSON_THROW_ON_ERROR);

// The old sign-in routes: camis's users-permissions answers these paths now (README, Accounts).
$replaced = ['api/auth/register', 'api/auth/login', 'api/auth/logout', 'api/auth/forgot-password',
    'api/auth/reset-password', 'api/auth/oauth/complete'];
// Paths an IR endpoint cannot have (a dot), or that Strapi's own routes already take.
$custom = ['GET api/sitemap.xml' => true];
$moved = ['GET api/users/{user}' => 'api/profiles/{user}'];

$types = [
    'tests' => 'Test', 'questions' => 'Question', 'assignments' => 'Assignment', 'students' => 'User',
    'classes' => 'Classroom', 'attempts' => 'Attempt', 'materials' => 'Material', 'figures' => 'Figure',
    'courses' => 'Course', 'comments' => 'Comment', 'integrations' => 'Integration',
    'generations' => 'Generation', 'math' => 'Question', 'teachers' => 'Profile', 'users' => 'Profile',
    'profiles' => 'Profile', 'library' => 'Course', 'resolve' => 'UrlSlug', 'site' => 'SiteSetting',
    'page-head' => 'SiteSetting', 'page-image' => 'SiteSetting', 'sitemap.xml' => 'SiteSetting',
    'analytics' => 'DailyMetric', 'profile' => 'Profile', 'connections' => 'Connection',
    'notifications' => 'User', 'user' => 'User', 'grading' => 'Answer', 'auth' => 'User',
];
$swap = [
    'App\Http\Middleware\RejectPersonalAccessToken' => 'App\Http\Middleware\RejectMcpToken',
];
// Old controllers port-legacy.php moved, because camis's own code takes their names.
$movedClasses = ['App\Http\Controllers\Api\UserController' => 'App\Http\Controllers\Api\CurrentUserController'];
$drop = ['Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful'];

$endpoints = [];
$table = [];
$customRoutes = [];
$taken = [];
foreach ($routes as $r) {
    $method = $r['methods'][0];
    $key = "$method {$r['uri']}";
    if (in_array($r['uri'], $replaced, true)) {
        continue;
    }
    $uri = $moved[$key] ?? $r['uri'];
    $middleware = [];
    foreach ($r['middleware'] as $m) {
        if (in_array($m, $drop, true)) {
            continue;
        }
        $middleware[] = $swap[$m] ?? $m;
    }
    $wheres = array_intersect_key($r['wheres'], array_flip(paramsOf($uri)));
    // A named route is one the domain code links to (route('materials.file')): it keeps its name.
    if (isset($custom[$key]) || $r['name'] !== null) {
        $customRoutes[] = [$method, $uri, $movedClasses[$r['action']] ?? $r['action'], $middleware, $wheres, $r['name']];
        continue;
    }
    $name = endpointName($r['action'], $method, $taken);
    $r['action'] = $movedClasses[$r['action']] ?? $r['action'];
    $taken[$name] = true;
    $segments = explode('/', substr($uri, 4));
    $endpoint = [
        'name' => $name,
        'contentType' => $types[$segments[0]] ?? throw new RuntimeException("no content type for $uri"),
        'method' => $method,
        'path' => '/'.preg_replace('/\{(\w+)\}/', ':$1', substr($uri, 4)),
    ];
    $signedIn = (bool) array_filter($middleware, fn ($m) => str_starts_with($m, 'Illuminate\Auth\Middleware\Authenticate'));
    if (! $signedIn) {
        $endpoint['public'] = true;
    }
    $endpoints[] = $endpoint;
    $table[$name] = [$uri, $r['action'], $middleware, $wheres, $signedIn];
}
usort($endpoints, fn ($a, $b) => strcmp($a['name'], $b['name']));
ksort($table);

$document = json_decode(file_get_contents("$here/camis.json"), true, flags: JSON_THROW_ON_ERROR);
$document['endpoints'] = $endpoints;
writeJson("$here/camis.json", $document);

// Every role reaches every endpoint, the public role included: the old route's own middleware decide
// the rest, as they did (a guest gets the old 401 from Authenticate, where Strapi's check would say
// 403; then verified, active, teacher-only...).
$signedInNames = array_keys(array_filter($table, fn ($row) => $row[4]));
$bundle = json_decode(file_get_contents("$here/roles.json"), true, flags: JSON_THROW_ON_ERROR);
foreach ($bundle['roles'] as &$role) {
    unset($role['endpoints']);
    if ($role['name'] !== 'super-admin') {
        $role['endpoints'] = $signedInNames;
    }
}
unset($role);
writeJson("$here/roles.json", $bundle);

$rows = '';
foreach ($table as $name => [$uri, $action, $middleware, $wheres]) {
    $rows .= sprintf("        %s => [%s, %s, %s, %s],\n", var_export($name, true), var_export($uri, true),
        var_export($action, true), phpList($middleware), phpMap($wheres));
}
$custom = '';
foreach ($customRoutes as [$method, $uri, $action, $middleware, $wheres, $routeName]) {
    $custom .= sprintf("        [%s, %s, %s, %s, %s, %s],\n", var_export($method, true), var_export($uri, true),
        var_export($action, true), phpList($middleware), phpMap($wheres), var_export($routeName, true));
}
file_put_contents("$here/protected/app/Support/LegacyRoutes.php", <<<PHP
<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The old API's routes, written by bin/legacy-endpoints.php from apps/api: do not edit by hand.
 * Each IR endpoint's handler runs its row (LegacyRoute): the old path (its parameters bound the old
 * way), controller action and middleware, in the old app's order.
 */
final class LegacyRoutes
{
    /** @var array<string, array{string, string, list<string>, array<string, string>}> */
    public const ENDPOINTS = [
$rows    ];

    /**
     * Routes no IR endpoint can carry (routes/api-custom.php registers them): a dot in the path, or a
     * name the domain code builds links from (signed file links).
     *
     * @var list<array{string, string, string, list<string>, array<string, string>, string|null}>
     */
    public const CUSTOM = [
$custom    ];
}

PHP);

@mkdir("$here/protected/app/Hooks", 0777, true);
foreach (glob("$here/protected/app/Hooks/*.php") as $file) {
    if (str_contains(file_get_contents($file), 'extends LegacyRoute')) {
        unlink($file);
    }
}
foreach ($table as $name => [$uri, $action]) {
    file_put_contents("$here/protected/app/Hooks/$name.php", <<<PHP
<?php

declare(strict_types=1);

namespace App\Hooks;

use App\Hooks\Contracts\\{$name}Endpoint;
use App\Support\LegacyRoute;

/** {$action}, at {$uri}: see LegacyRoute. Written by bin/legacy-endpoints.php. */
final class {$name} extends LegacyRoute implements {$name}Endpoint
{
}

PHP);
}
echo '✓ '.count($endpoints).' endpoints, '.count($customRoutes)." custom routes\n";

/** @return list<string> */
function paramsOf(string $uri): array
{
    preg_match_all('/\{(\w+)\??\}/', $uri, $m);

    return $m[1];
}

/** @param array<string, true> $taken */
function endpointName(string $action, string $method, array $taken): string
{
    [$class, $fn] = explode('@', $action) + [1 => '__invoke'];
    $base = preg_replace('/Controller$/', '', substr($class, strrpos($class, '\\') + 1));
    $name = $fn === '__invoke' ? $base : $base.ucfirst($fn);
    if (isset($taken[$name])) {
        $name .= ucfirst(strtolower($method));
    }
    if (isset($taken[$name])) {
        throw new RuntimeException("two endpoints named $name");
    }

    return $name;
}

function phpList(array $items): string
{
    return '['.implode(', ', array_map(fn ($i) => var_export($i, true), $items)).']';
}

function phpMap(array $map): string
{
    return '['.implode(', ', array_map(fn ($k, $v) => var_export($k, true).' => '.var_export($v, true), array_keys($map), $map)).']';
}

function writeJson(string $path, array $value): void
{
    $json = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    // Two-space indents, as the rest of the IR is written.
    $json = preg_replace_callback('/^( {4})+/m', fn ($m) => str_repeat(' ', strlen($m[0]) / 2), $json);
    file_put_contents($path, $json."\n");
}
