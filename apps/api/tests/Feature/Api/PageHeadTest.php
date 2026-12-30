<?php

use App\Enums\Role;
use App\Models\Material;
use App\Models\SiteSetting;
use App\Models\Test;
use App\Models\User;

beforeEach(function () {
    config(['app.frontend_urls' => 'https://classroom.test']);
});

function pageHead($test, string $path): string
{
    return $test->getJson('/api/page-head?path='.rawurlencode($path))->assertOk()->json('head');
}

test('a public course gets its own title, description, canonical and Course JSON-LD', function () {
    $author = aTeacher(['name' => 'Ada Lovelace']);
    $test = Test::factory()->for($author, 'author')->published()->create();
    $course = aCourse($author, [$test], ['visibility' => 'public', 'published_at' => now(), 'title' => 'Engines', 'description' => 'All about   engines.']);

    $head = pageHead($this, "/courses/{$course->id}");
    $site = SiteSetting::current()->name;

    expect($head)->toContain('<title>Engines · '.e($site).'</title>')
        ->toContain('<meta name="description" content="All about engines." data-page-meta>')
        ->toContain("<link rel=\"canonical\" href=\"https://classroom.test/courses/{$course->id}\" data-page-meta>")
        ->toContain('<meta property="og:title" content="Engines" data-page-meta>')
        ->toContain('"@type":"Course"')
        ->toContain('"name":"Ada Lovelace"')
        ->not->toContain('noindex');
});

test('every head carries the page\'s share card as a large-image preview', function () {
    config(['app.url' => 'https://api.classroom.test/']);
    $author = aTeacher(['name' => 'Ada Lovelace']);
    $tests = Test::factory()->for($author, 'author')->published()->count(2)->create();
    $course = aCourse($author, $tests->all(), ['visibility' => 'public', 'published_at' => now(), 'title' => 'Engines']);

    expect(pageHead($this, "/courses/{$course->id}"))
        ->toMatch("#<meta property=\"og:image\" content=\"https://api\\.classroom\\.test/api/page-image\\?path=%2Fcourses%2F{$course->id}&amp;v=[0-9a-f]{12}\" data-page-meta>#")
        ->toContain('<meta property="og:image:width" content="1200" data-page-meta>')
        ->toContain('<meta property="og:image:height" content="630" data-page-meta>')
        ->toContain('<meta property="og:image:alt" content="Engines" data-page-meta>')
        ->toContain('<meta name="twitter:card" content="summary_large_image" data-page-meta>');

    $head = new App\Support\PageHead;
    expect($head->card($head->resolve("/courses/{$course->id}")))->toMatchArray([
        'kicker' => 'Free course',
        'title' => 'Engines',
        'detail' => '2 practice tests · 0 study materials · by Ada Lovelace',
        'host' => 'classroom.test',
    ]);
    expect($head->card($head->resolve('/library/courses')))->toMatchArray(['kicker' => 'Browse', 'title' => 'Free courses']);
    expect($head->card($head->resolve('/')))->toMatchArray(['title' => SiteSetting::current()->name, 'kicker' => 'Free courses, tests and study materials']);
});

test('the image URL changes when the card does, and hidden pages share the site card\'s', function () {
    $author = aTeacher();
    $course = aCourse($author, [], ['visibility' => 'public', 'published_at' => now(), 'title' => 'Engines']);
    $private = aCourse($author, [], ['title' => 'Secret plans']);
    $image = fn (string $path) => preg_match('#og:image" content="([^"]+)"#', pageHead($this, $path), $m) ? html_entity_decode($m[1]) : null;

    $before = $image("/courses/{$course->id}");
    $course->update(['title' => 'Steam engines']);
    expect($image("/courses/{$course->id}"))->not->toBe($before);

    $site = $image('/');
    $v = fn (?string $url) => parse_url((string) $url, PHP_URL_QUERY) ? Illuminate\Support\Str::after($url, '&v=') : null;
    expect($v($image("/courses/{$private->id}")))->toBe($v($site));
    expect($v($image('/courses/999999')))->toBe($v($site));
});

test('text the card fonts cannot draw never reaches a card', function () {
    $author = aTeacher(['name' => 'Пётр Чайковский']);
    $cjk = aCourse($author, [], ['visibility' => 'public', 'published_at' => now(), 'title' => '微积分入门']);
    $latin = aCourse($author, [], ['visibility' => 'public', 'published_at' => now(), 'title' => 'Calculus']);
    $head = new App\Support\PageHead;

    expect($head->card($head->resolve("/courses/{$cjk->id}")))->toMatchArray(['is_site' => true, 'title' => SiteSetting::current()->name]);
    expect($head->card($head->resolve("/courses/{$latin->id}")))->toMatchArray(['is_site' => false, 'title' => 'Calculus', 'detail' => null]);
    expect(App\Support\ShareCard::covers('Café – “naïve” résumé…'))->toBeTrue();
    expect(App\Support\ShareCard::covers('π'))->toBeFalse();
});

test('a private course, a missing one and a deactivated author\'s look the same: site head, noindex', function () {
    $author = aTeacher();
    $private = aCourse($author, [], ['title' => 'Secret plans']);
    $gone = aTeacher(['deactivated_at' => now()]);
    $hidden = aCourse($gone, [], ['visibility' => 'public', 'published_at' => now(), 'title' => 'Hidden away']);

    foreach (["/courses/{$private->id}", "/courses/{$hidden->id}", '/courses/999999'] as $path) {
        $head = pageHead($this, $path);
        expect($head)->toContain('<meta name="robots" content="noindex" data-page-meta>')
            ->not->toContain('Secret plans')
            ->not->toContain('Hidden away')
            ->not->toContain('canonical')
            ->not->toContain('ld+json');
    }
});

test('author-written text is escaped in tags and cannot close the JSON-LD script', function () {
    $author = aTeacher();
    $test = Test::factory()->for($author, 'author')->published()->create([
        'title' => '"><script>alert(1)</script>',
        'description' => 'Ends </script><b>here</b> & more',
    ]);

    $head = pageHead($this, "/tests/{$test->id}");

    expect($head)->not->toContain('<script>alert(1)')
        ->not->toContain('</script><b>')
        ->toContain('&quot;&gt;&lt;script&gt;')
        ->toContain('</script>');
    expect(substr_count($head, '</script>'))->toBe(1);
});

test('practice mode needs a public test in a public course', function () {
    $author = aTeacher();
    $public = Test::factory()->for($author, 'author')->published()->create(['title' => 'Quiz one']);
    $private = Test::factory()->for($author, 'author')->create(['title' => 'Quiz two']);
    $course = aCourse($author, [$public, $private], ['visibility' => 'public', 'published_at' => now()]);

    expect(pageHead($this, "/courses/{$course->id}/tests/{$public->id}"))->toContain('Quiz one (practice)')->toContain('"@type":"Quiz"');
    expect(pageHead($this, "/courses/{$course->id}/tests/{$private->id}"))->not->toContain('Quiz two')->toContain('noindex');
});

test('materials and listings are described; a trailing slash is the same page', function () {
    $author = aTeacher();
    $material = Material::factory()->for($author, 'author')->published()->create(['title' => 'Cell diagram']);

    expect(pageHead($this, "/materials/{$material->id}/"))->toContain('<title>Cell diagram · ')->toContain('"@type":"LearningResource"');
    expect(pageHead($this, '/library/courses'))->toContain('<title>Free courses · ')->toContain('<link rel="canonical" href="https://classroom.test/library/courses"');
});

test('only an active Role::isPublic() user has a profile head', function () {
    foreach (Role::cases() as $role) {
        $user = User::factory()->create(['role' => $role, 'name' => "Person {$role->value}"]);
        $head = pageHead($this, "/teachers/{$user->id}");
        expect(str_contains($head, "Person {$role->value}"))->toBe($role->isPublic(), "role {$role->value}");
    }
});

test('paths it does not describe are 404, so index.php serves index.html untouched', function () {
    foreach (['/login', '/profile', '/tests/new', 'courses/1', '/courses/abc', ''] as $path) {
        $this->getJson('/api/page-head?path='.rawurlencode($path))->assertNotFound();
    }
});

test('it has its own throttle bucket, not the shared guest one', function () {
    // Every page load reaches this from the SPA host's one IP; were it in the
    // shared guest bucket, seven calls would leave a throttle:6,1 route 429.
    for ($i = 0; $i < 7; $i++) {
        $this->getJson('/api/page-head?path=%2F')->assertOk();
    }
    $this->postJson('/api/auth/forgot-password', [])->assertUnprocessable();
});

// The web host's index.php helpers: plain PHP outside Laravel, tested here
// because this is the PHP suite CI runs.
require_once dirname(__DIR__, 4).'/web/src/server/page-head.lib.php';

describe('the web host\'s index.php helpers', function () {
    $html = "<!DOCTYPE html>\n<html>\n  <head>\n    <meta charset=\"utf-8\" />\n    <title>24 Hour Classroom</title>\n    <meta name=\"description\" content=\"Static.\" />\n    <script type=\"module\" src=\"/build/app.esm.js\"></script>\n  </head>\n  <body></body>\n</html>";

    test('splices the fragment in place of the static title and description', function () use ($html) {
        $out = page_head_splice($html, '<title>Engines</title>');

        expect($out)->toContain('<title>Engines</title>')
            ->not->toContain('24 Hour Classroom')
            ->not->toContain('Static.')
            ->toContain('app.esm.js');
        expect(strpos($out, '<title>Engines</title>'))->toBeLessThan(strpos($out, '</head>'));
    });

    test('drops index.html\'s link-preview defaults for the page\'s own', function () use ($html) {
        $withDefaults = str_replace('</head>', "  <meta property=\"og:title\" content=\"Default\" />\n    <meta property=\"og:image\" content=\"/assets/share-card.png\" />\n    <meta name=\"twitter:card\" content=\"summary_large_image\" />\n  </head>", $html);
        $out = page_head_splice($withDefaults, '<meta property="og:title" content="Engines" data-page-meta>');

        expect($out)->not->toContain('Default')
            ->not->toContain('share-card.png')
            ->not->toContain('twitter:card')
            ->toContain('content="Engines"');
    });

    test('an unspliced page gets the default card at an absolute address on its own origin', function () use ($html) {
        $withImage = str_replace('</head>', "  <meta property=\"og:image\" content=\"/assets/share-card.png\" />\n  </head>", $html);

        expect(page_head_render($withImage, '/login', 'https://api.test', fn () => null, 'https://classroom.test'))
            ->toContain('<meta property="og:image" content="https://classroom.test/assets/share-card.png" />');
        expect(page_head_render($withImage, '/login', 'https://api.test', fn () => null))
            ->toContain('content="/assets/share-card.png"');

        expect(page_head_origin(['HTTP_HOST' => 'Classroom.test', 'HTTPS' => 'on']))->toBe('https://classroom.test');
        expect(page_head_origin(['HTTP_HOST' => 'classroom.test:8080', 'HTTP_X_FORWARDED_PROTO' => 'https']))->toBe('https://classroom.test:8080');
        expect(page_head_origin(['HTTP_HOST' => 'classroom.test', 'HTTPS' => 'off']))->toBe('http://classroom.test');
        foreach (['', 'evil.test"><script>', 'a b', 'x/y'] as $bad) {
            expect(page_head_origin(['HTTP_HOST' => $bad]))->toBe('', $bad);
        }
    });

    test('asks only for public pages, and any failure serves index.html unchanged', function () use ($html) {
        $asked = [];
        $fetch = function (string $url) use (&$asked) {
            $asked[] = $url;

            return '<title>X</title>';
        };

        foreach (['/login', '/profile', '/tests/new', '/attempts/3'] as $path) {
            expect(page_head_render($html, $path, 'https://api.test', $fetch))->toBe($html);
        }
        expect($asked)->toBe([]);

        expect(page_head_render($html, '/courses/7/tests/9', 'https://api.test/', $fetch))->toContain('<title>X</title>');
        expect($asked)->toBe(['https://api.test/api/page-head?path=%2Fcourses%2F7%2Ftests%2F9']);

        expect(page_head_render($html, '/courses/7', 'https://api.test', fn () => null))->toBe($html);
        expect(page_head_render($html, '/courses/7', '', $fetch))->toBe($html);
    });

    test('wants exactly the paths PageHead resolves', function () {
        foreach (['/', '/library', '/library/tests', '/teachers', '/teachers/3', '/courses/7', '/courses/7/tests/9', '/tests/9', '/materials/2', '/materials/2/', '/about', '/privacy', '/terms', '/for-teachers', '/for-students', '/for-parents/'] as $path) {
            expect(page_head_wanted($path))->toBeTrue($path);
        }
        // Every listing PageHead describes is asked for.
        foreach (array_keys(\App\Support\PageHead::LISTINGS) as $path) {
            expect(page_head_wanted($path))->toBeTrue($path);
        }
        foreach (['/login', '/tests/new', '/courses/new', '/courses/7/edit', '/library/other', '/attempts/1', '/for-admins', '/about/x'] as $path) {
            expect(page_head_wanted($path))->toBeFalse($path);
        }
    });
});
