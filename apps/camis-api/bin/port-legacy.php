<?php

declare(strict_types=1);

/*
 * Bring the old API's domain code (apps/api) into a camis-built app, so both run the same code
 * until cutover and nothing is kept twice in the repository:
 *
 *   php bin/port-legacy.php <apps/api> <app>
 *
 * - Copies app/Support, Services, Notifications, Ai, Mcp, Enums, the API controllers (not their
 *   Auth ones: camis signs people in), requests, resources, the middleware the API routes use,
 *   console commands, factories, seeders and their data, fonts, images (the share card's mark),
 *   mail views, extra config, and the tests that cover the API.
 * - Never copies a model: camis generates them. Each old model's own behaviour (casts to PHP
 *   enums, relations, helpers, defaults, hidden keys, boot hooks) becomes a trait,
 *   App\Models\<Model>Legacy, that camis.config.json's modelTraits gives the generated model.
 * - The old AppServiceProvider (rate limiters, route patterns, bindings) becomes
 *   App\Providers\LegacyServiceProvider.
 *
 * A path in protected/ is never written here: protected/ is the app's own and camis copies it
 * over the build afterwards. Every path written is recorded in <app>/.legacy-port, and the
 * previous run's paths are removed first.
 */

[$self, $from, $to] = $argv + [null, null, null];
if ($from === null || $to === null || ! is_dir("$from/app") || ! is_file("$to/artisan")) {
    fwrite(STDERR, "usage: php bin/port-legacy.php <apps/api> <app>\n");
    exit(2);
}
$from = rtrim(realpath($from), '/');
$to = rtrim(realpath($to), '/');
/**
 * Old classes whose name camis's own code takes, moved beside it (bin/legacy-endpoints.php names
 * the same class for the route).
 */
/**
 * Old tests of what camis does now (sign-in, the web session's pages) or of the old route list, left
 * out by their opening words; protected/tests holds the camis side (SignUpTest, ActiveEndpointsTest).
 */
const DROPPED_TESTS = [
    // The old Inertia admin's pages: the admin panel is camis's Filament panel now (its own tests).
    'tests/Feature/Api/AnalyticsTest.php' => [
        'a deleted course keeps its counters and the admin page still opens',
        'only an admin sees /admin/analytics',
    ],
    'tests/Feature/Api/SlugsTest.php' => ['non-admins cannot reach the address'],
    'tests/Feature/Api/ActiveMiddlewareTest.php' => [
        'every authenticated route on the api host carries active',
        'logout is deliberately NOT guarded',
        'a deactivated user cannot log in',
        'an active user can still log in',
        'a deactivated user cannot use the api hosts web session',
        'an active user can still change their password and name',
        'a deactivated admin cannot read the dashboard',
        'a deactivated user cannot sign in through the api hosts web login form',
        'an active user can still sign in through the web login form',
    ],
];

/**
 * Old test lines that name what camis changed, rewritten word for word (each must still be found).
 */
const TEST_REWRITES = [
    // camis's own columns ride along; none of them names a visitor.
    'tests/Feature/Api/AnalyticsTest.php' => [
        "->toBe(['id', 'day', 'metric', 'dim', 'count'])" => "->toBe(['id', 'document_id', 'day', 'metric', 'dim', 'count', 'created_by_id', 'updated_by_id', 'created_at', 'updated_at'])",
    ],
    // An admin approved a handle on the old admin's page; the panel calls the same Slugs methods.
    'tests/Feature/Api/SlugsTest.php' => [
        'test()->actingAs(anAdmin())->post("/admin/slugs/{$row->id}/approve")->assertRedirect();' => '\\App\\Support\\Slugs::approveHandle($row, anAdmin());',
        '$this->actingAs(anAdmin())->post("/admin/slugs/{$row->id}/reject")->assertRedirect();' => '\\App\\Support\\Slugs::rejectHandle($row, anAdmin());',
        "\$this->put('/admin/slugs/site-course', ['course_id' => \$course->id, 'slug' => 'precalculus'])->assertRedirect()->assertSessionHasNoErrors();" => "\\App\\Support\\Slugs::setSiteSlug(\$course, 'precalculus', auth()->user());",
        "\$this->put('/admin/slugs/site-course', ['course_id' => \$course->id, 'slug' => null])->assertRedirect();" => "\\App\\Support\\Slugs::setSiteSlug(\$course, null, auth()->user());",
        "\$this->put('/admin/slugs/site-course', ['course_id' => \$other->id, 'slug' => 'precalculus'])->assertSessionHasErrors('slug');" => "expect(fn () => \\App\\Support\\Slugs::setSiteSlug(\$other, 'precalculus', auth()->user()))->toThrow(\\Illuminate\\Validation\\ValidationException::class);",
        "\$this->actingAs(anAdmin())->put('/admin/slugs/site-course', ['course_id' => \$course->id, 'slug' => 'precalculus']);" => "\\App\\Support\\Slugs::setSiteSlug(\$course, 'precalculus', anAdmin());",
    ],
    // forgot-password is camis's now, answering an empty body in Strapi's shape (400), not 422: either
    // way not the 429 a shared guest bucket would give.
    'tests/Feature/Api/PageHeadTest.php' => [
        "\$this->postJson('/api/auth/forgot-password', [])->assertUnprocessable();" => "\$this->postJson('/api/auth/forgot-password', [])->assertStatus(400);",
    ],
    'tests/Feature/Api/PageImageTest.php' => [
        "\$this->postJson('/api/auth/forgot-password', [])->assertUnprocessable();" => "\$this->postJson('/api/auth/forgot-password', [])->assertStatus(400);",
    ],
];

const MOVED_CLASSES = [
    'app/Http/Controllers/Api/UserController.php' => ['app/Http/Controllers/Api/CurrentUserController.php', 'CurrentUserController'],
];

$protected = realpath(__DIR__.'/../protected');

const COPIED_DIRS = [
    'app/Support', 'app/Services', 'app/Notifications', 'app/Ai', 'app/Mcp', 'app/Enums',
    'app/Http/Controllers/Api', 'app/Http/Requests', 'app/Http/Resources', 'app/Console/Commands',
    'database/factories', 'database/seeders', 'resources/fonts', 'resources/images', 'resources/views/generation',
    'tests/Feature/Api', 'tests/Unit', 'tests/Fixtures',
];
const SKIPPED = [
    // camis signs people in, resets passwords and confirms addresses.
    'app/Http/Controllers/Api/Auth/', 'app/Http/Requests/Auth/', 'app/Http/Requests/Settings/',
    'tests/Feature/Api/Auth/',
    // Lists the old sign-up controllers by path; SignUpTest covers camis's register instead.
    'tests/Unit/RegistrationGateTest.php',
];
const COPIED_FILES = [
    'app/Http/Middleware/EnsureUserIsActive.php', 'app/Http/Middleware/EnsureUserIsTeacher.php',
    'app/Http/Middleware/RejectPersonalAccessToken.php', 'app/Http/Middleware/RejectTransientToken.php',
    'config/course_seeds.php', 'config/figures.php', 'config/generation.php', 'config/materials.php',
    // The old disks (the local disk is not served: MaterialFileController is the one way to the
    // bytes) and the old console commands (analytics:prune).
    'config/filesystems.php', 'routes/console.php',
    // The verification mail's link (protected/routes/web.php).
    'app/Http/Controllers/Auth/VerifyEmailController.php',
    // The old suite's model tests outside tests/Feature/Api (the rest there are the Inertia admin's).
    'tests/Feature/ProfileModelTest.php', 'tests/Feature/UserFollowRelationsTest.php', 'tests/Feature/UserSummaryTest.php',
    'tests/Pest.php',
];
/** The columns camis names apart from the old ones (Strapi's API style owns publishedAt). */
const RENAMED_COLUMNS = ['published_at' => 'made_public_at'];

$record = "$to/.legacy-port";
if (is_file($record)) {
    foreach (file($record, FILE_IGNORE_NEW_LINES) as $path) {
        @unlink("$to/$path");
    }
}
$written = [];

$write = function (string $path, string $content) use ($to, $protected, &$written): void {
    if (is_file("$protected/$path")) {
        return;
    }
    @mkdir(dirname("$to/$path"), 0777, true);
    file_put_contents("$to/$path", $content);
    $written[] = $path;
};

/** Query builder column names (where('published_at'…), orderByDesc('published_at')) follow the rename. */
$repo = dirname($from, 2);
$rewrite = function (string $path, string $php) use ($repo): string {
    // Tests that read the shared TypeScript packages find them from apps/api; the app is elsewhere.
    $php = str_replace("base_path('../../", "('".$repo.'/', $php);
    $php = str_replace("dirname(__DIR__, 4).'/", "'".$repo.'/apps/', $php);
    $php = str_replace("base_path('../", "('".$repo.'/apps/', $php);
    if (! str_starts_with($path, 'app/') && ! str_starts_with($path, 'tests/')) {
        return $php;
    }
    foreach (RENAMED_COLUMNS as $old => $new) {
        $php = preg_replace("/(->(?:where|orWhere|orderBy|orderByDesc|latest|oldest|whereNull|whereNotNull)\\()'$old'/", "$1'$new'", $php);
        // A query builder's insert or update writes columns as named: no accessor stands between.
        $php = preg_replace_callback('/->(?:insert|insertOrIgnore|update|upsert)\\(\\[(?:[^\\[\\]]|\\[(?:[^\\[\\]]|\\[[^\\[\\]]*\\])*\\])*\\]/',
            fn ($m) => str_replace("'$old' =>", "'$new' =>", $m[0]), $php);
    }
    if (str_starts_with($path, 'tests/')) {
        // A public profile moved from users/{user} (Strapi's users routes take it) to profiles/{user}.
        $php = preg_replace('#(getJson\\(\\s*["\'])/api/users/((?:\\{?\\$[\\w\\->]+\\}?|\\d+|[\\w-]+))(["\'])#', '$1/api/profiles/$2$3', $php);
    }

    return $php;
};

$files = function (string $dir) use ($from): iterable {
    if (! is_dir("$from/$dir")) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$from/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        yield substr($file->getPathname(), strlen($from) + 1);
    }
};

foreach (COPIED_DIRS as $dir) {
    foreach ($files($dir) as $path) {
        foreach (SKIPPED as $skip) {
            if (str_starts_with($path, $skip)) {
                continue 2;
            }
        }
        $content = file_get_contents("$from/$path");
        foreach (DROPPED_TESTS[$path] ?? [] as $opening) {
            $content = dropTest($content, $opening);
        }
        foreach (TEST_REWRITES[$path] ?? [] as $old => $new) {
            if (! str_contains($content, $old)) {
                throw new RuntimeException("$path no longer says: $old");
            }
            $content = str_replace($old, $new, $content);
        }
        if (isset(MOVED_CLASSES[$path])) {
            [$path, $class] = MOVED_CLASSES[$path];
            $content = preg_replace('/\nclass \w+/', "\nclass $class", $content, 1);
        }
        $write($path, str_ends_with($path, '.php') ? $rewrite($path, $content) : $content);
    }
}
foreach (COPIED_FILES as $path) {
    if (is_file("$from/$path")) {
        $write($path, $rewrite($path, file_get_contents("$from/$path")));
    }
}

// The old provider, under a name of its own beside the app's.
$provider = file_get_contents("$from/app/Providers/AppServiceProvider.php");
$write('app/Providers/LegacyServiceProvider.php', str_replace('class AppServiceProvider', 'class LegacyServiceProvider', $provider));
$providers = file_get_contents("$to/bootstrap/providers.php");
if (! str_contains($providers, 'LegacyServiceProvider')) {
    file_put_contents("$to/bootstrap/providers.php", str_replace("return [\n", "return [\n    App\\Providers\\LegacyServiceProvider::class,\n", $providers));
}

// Each old model as a trait for the generated one.
foreach (glob("$from/app/Models/*.php") as $file) {
    $model = basename($file, '.php');
    if ($model === 'User') {
        continue; // protected/app/Models/User.php is the app's own.
    }
    $write("app/Models/{$model}Legacy.php", legacyTrait($model, file_get_contents($file)));
}

// legacy:import's source: the old API's database (LEGACY_DB_*, else this app's own server and
// login), and the old migrations, which the import's test builds that database from.
$write('config/legacy.php', "<?php\n\n// @legacy-port: written by apps/camis-api/bin/port-legacy.php\n\nreturn [\n"
    ."    'migrations' => ".var_export("$from/database/migrations", true).",\n"
    ."    'database' => [\n"
    ."        'driver' => 'mysql',\n"
    ."        'host' => env('LEGACY_DB_HOST', env('DB_HOST', '127.0.0.1')),\n"
    ."        'port' => env('LEGACY_DB_PORT', env('DB_PORT', '3306')),\n"
    ."        'database' => env('LEGACY_DB_DATABASE', 'legacy'),\n"
    ."        'username' => env('LEGACY_DB_USERNAME', env('DB_USERNAME', 'root')),\n"
    ."        'password' => env('LEGACY_DB_PASSWORD', env('DB_PASSWORD', '')),\n"
    ."        'charset' => 'utf8mb4',\n"
    ."        'collation' => 'utf8mb4_unicode_ci',\n"
    ."        'prefix' => '',\n"
    ."        'strict' => true,\n"
    ."    ],\n];\n");

file_put_contents($record, implode("\n", $written)."\n");
fwrite(STDOUT, '✓ ported '.count($written)." files from $from\n");

/**
 * The old model's class body as a trait: its properties become an initializer (fillable and
 * hidden added to the generated model's, defaults under its own, casts over the generated
 * ones), its booted() a boot method, everything else as it was. SoftDeletes and the table name
 * are camis's now. A renamed column keeps its old name as an attribute.
 */
function legacyTrait(string $model, string $php): string
{
    $trait = "{$model}Legacy";
    if (! preg_match('/^(.*?)((?:\/\*\*(?:(?!\*\/).)*\*\/\s*)?)(?:final\s+)?class\s+'.$model.'\s+extends\s+Model[^{]*\{(.*)\}\s*$/s', $php, $m)) {
        throw new RuntimeException("$model: no class body found");
    }
    [$all, $head, $doc, $body] = $m;
    $head = preg_replace('/^use Illuminate\\\\Database\\\\Eloquent\\\\(Model|SoftDeletes);\n/m', '', $head);

    $property = function (string $name) use (&$body): ?string {
        if (preg_match('/\n(\s*\/\*\*(?:(?!\*\/).)*\*\/)?\s*protected\s+(?:array\s+)?\$'.$name.'\s*=\s*(\[.*?\]);\n/s', $body, $p)) {
            $body = str_replace($p[0], "\n", $body);

            return $p[2];
        }

        return null;
    };
    $property('table');
    $fillable = $property('fillable');
    $attributes = $property('attributes');
    $hidden = $property('hidden');
    $appends = $property('appends');
    $castsProperty = $property('casts');

    // Trait uses: HasFactory stays; SoftDeletes is camis's.
    $body = preg_replace_callback('/\n(\s*)use\s+([^;]+);/', function ($u) {
        $kept = array_filter(array_map('trim', explode(',', $u[2])), fn ($t) => $t !== 'SoftDeletes');

        return $kept === [] ? '' : "\n{$u[1]}use ".implode(', ', $kept).';';
    }, $body);

    $hasCastsMethod = (bool) preg_match('/protected\s+function\s+casts\(\)\s*:\s*array/', $body);
    $body = preg_replace('/protected\s+function\s+casts\(\)\s*:\s*array/', 'protected function legacyCasts(): array', $body);
    $body = preg_replace('/protected\s+static\s+function\s+booted\(\)\s*:\s*void/', "public static function boot{$trait}(): void", $body);

    $renamed = [];
    foreach (RENAMED_COLUMNS as $old => $new) {
        if ($fillable !== null && str_contains($fillable, "'$old'")) {
            $renamed[$old] = $new;
        }
    }

    $init = [];
    if ($fillable !== null) {
        $init[] = "        \$this->mergeFillable($fillable);";
    }
    if ($attributes !== null) {
        $init[] = "        \$this->attributes = [...$attributes, ...\$this->attributes];";
    }
    if ($hidden !== null) {
        $init[] = "        \$this->hidden = array_values(array_unique([...\$this->hidden, ...$hidden]));";
    }
    if ($appends !== null) {
        $init[] = "        \$this->append($appends);";
    }
    if ($castsProperty !== null) {
        $init[] = "        \$this->mergeCasts(self::withoutRenamed$trait($castsProperty));";
    }
    if ($hasCastsMethod) {
        $init[] = "        \$this->mergeCasts(self::withoutRenamed$trait(\$this->legacyCasts()));";
    }
    $members = "\n    public function initialize$trait(): void\n    {\n".implode("\n", $init)."\n    }\n";
    $members .= "\n    /** A renamed column's cast is the generated model's, under its new name. */\n"
        ."    private static function withoutRenamed$trait(array \$casts): array\n    {\n"
        .'        return array_diff_key($casts, ['.implode(', ', array_map(fn ($c) => "'$c' => true", array_keys($renamed)))."]);\n    }\n";
    foreach ($renamed as $old => $new) {
        $studly = str_replace('_', '', ucwords($old, '_'));
        $members .= "\n    /** The old name of $new. */\n"
            ."    public function get{$studly}Attribute(): mixed\n    {\n        return \$this->$new;\n    }\n\n"
            ."    public function set{$studly}Attribute(mixed \$value): void\n    {\n        \$this->setAttribute('$new', \$value);\n    }\n";
    }

    $namespaceEnd = strpos($head, "\n", strpos($head, 'namespace')) + 1;
    $header = substr($head, 0, $namespaceEnd)."\n// @legacy-port: written by apps/camis-api/bin/port-legacy.php from apps/api/app/Models/$model.php\n".substr($head, $namespaceEnd);

    return $header.$doc."trait $trait\n{".$members.$body."}\n";
}

/** Takes one top-level test('…') out of a Pest file, through to the next top-level call. */
function dropTest(string $php, string $opening): string
{
    $start = strpos($php, "\ntest('".$opening);
    if ($start === false) {
        throw new RuntimeException("no test opening '$opening'");
    }
    preg_match('/\n(?:test|it|describe|beforeEach|afterEach)\(/', $php, $m, PREG_OFFSET_CAPTURE, $start + 1);
    $end = $m[0][1] ?? strlen($php);

    return substr($php, 0, $start)."\n// Dropped by bin/port-legacy.php: $opening …\n".substr($php, $end);
}
