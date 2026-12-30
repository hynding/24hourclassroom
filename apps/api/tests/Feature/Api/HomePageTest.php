<?php

use App\Enums\SlugKind;
use App\Enums\SlugStatus;
use App\Enums\VisitorType;
use App\Models\Material;
use App\Models\SiteSetting;
use App\Models\Test;
use App\Models\UrlSlug;
use App\Support\Metrics;
use App\Support\PageHead;
use Illuminate\Support\Facades\DB;

/** The home page's API: the course catalog, the "Who's visiting?" count and the site pages' heads. */
const HOME_BROWSER_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15';

beforeEach(function () {
    config(['app.frontend_urls' => 'https://classroom.test']);
});

test('the catalog lists every course a guest can open, at its canonical address, with visible counts', function () {
    $author = aTeacher();
    $public = Test::factory()->for($author, 'author')->published()->create();
    $private = Test::factory()->for($author, 'author')->create();
    $material = Material::factory()->for($author, 'author')->published()->create();
    $course = aCourse($author, [$public, $private, $material], ['visibility' => 'public', 'title' => 'Biology', 'grade_level' => '9-12']);
    UrlSlug::create(['kind' => SlugKind::SiteCourse, 'status' => SlugStatus::Approved, 'slug' => 'biology', 'course_id' => $course->id]);
    aCourse($author, [], ['visibility' => 'private', 'title' => 'Draft']);
    $gone = aTeacher(['deactivated_at' => now()]);
    aCourse($gone, [], ['visibility' => 'public', 'title' => 'Gone']);
    aCourse($author, [], ['visibility' => 'public', 'title' => 'Art', 'grade_level' => 'grade-3', 'subject' => 'art']);

    $response = $this->getJson('/api/library/catalog')->assertOk();

    expect($response->json('data'))->toBe([
        ['id' => $response->json('data.0.id'), 'title' => 'Art', 'subject' => 'art', 'grade_level' => 'grade-3', 'path' => '/courses/'.$response->json('data.0.id'), 'test_count' => 0, 'material_count' => 0],
        ['id' => $course->id, 'title' => 'Biology', 'subject' => $course->subject->value, 'grade_level' => '9-12', 'path' => '/courses/biology', 'test_count' => 1, 'material_count' => 1],
    ]);
    expect($response->headers->get('Cache-Control'))->toContain('max-age=600');
});

test('a "Who\'s visiting?" answer is one anonymous count; anything else counts nothing', function () {
    foreach (['teacher', 'student-3-5', 'student-3-5', 'principal', ''] as $type) {
        $this->withHeader('User-Agent', HOME_BROWSER_UA)->postJson('/api/analytics/visitor', ['type' => $type])->assertNoContent();
    }
    $this->withHeader('User-Agent', 'Googlebot/2.1')->postJson('/api/analytics/visitor', ['type' => 'parent'])->assertNoContent();
    $this->withHeader('User-Agent', HOME_BROWSER_UA)->postJson('/api/analytics/visitor', ['type' => ['teacher']])->assertNoContent();

    expect(DB::table('daily_metrics')->where('metric', Metrics::VISITOR)->pluck('count', 'dim')->map(fn ($c) => (int) $c)->all())
        ->toEqual(['teacher' => 1, 'student-3-5' => 2]);
    // Nothing else is written: no session row, no view.
    expect(DB::table('daily_metrics')->where('metric', '!=', Metrics::VISITOR)->count())->toBe(0);
    expect(VisitorType::tryFrom('principal'))->toBeNull();
});

test('the site pages are described, indexable and in the sitemap', function () {
    $head = new PageHead;
    foreach (['/about', '/for-teachers', '/for-students', '/for-parents', '/privacy', '/terms'] as $path) {
        $meta = $head->resolve($path);
        expect($meta['indexable'])->toBeTrue()
            ->and($meta['title'])->toBe(PageHead::LISTINGS[$path][0])
            ->and(mb_strlen($meta['description']))->toBeLessThanOrEqual(160)
            ->and($meta['description'])->not->toContain('{site}');
    }
    expect($head->resolve('/about')['description'])->toContain(SiteSetting::current()->name);

    $xml = $this->get('/api/sitemap.xml')->assertOk()->getContent();
    foreach (['/about', '/for-teachers', '/for-students', '/for-parents', '/privacy', '/terms'] as $path) {
        expect($xml)->toContain("<loc>https://classroom.test{$path}</loc>");
    }
});

test('the home page carries a descriptive title, the site card and WebSite JSON-LD naming the contact address', function () {
    SiteSetting::current()->update(['contact_email' => 'hello@example.org']);
    $head = new PageHead;
    $meta = $head->resolve('/');
    $html = $head->html($meta);

    expect($html)->toContain('<title>Free K–12 courses, practice tests and study materials · '.e(SiteSetting::current()->name).'</title>')
        ->toContain('"@type":"WebSite"')
        ->toContain('"email":"hello@example.org"');
    expect($head->card($meta)['is_site'])->toBeTrue();
    expect($head->resolve('/about')['json_ld']['@type'])->toBe('AboutPage');
    expect($head->resolve('/terms')['json_ld'])->toBeNull();
});

test('PageHead::LISTINGS mirrors the SPA\'s site-pages.ts LISTINGS word for word', function () {
    $ts = file_get_contents(base_path('../web/src/services/site-pages.ts'));
    preg_match_all("/^  '([^']+)': \\['((?:[^'\\\\]|\\\\.)*)', '((?:[^'\\\\]|\\\\.)*)', '((?:[^'\\\\]|\\\\.)*)'\\],$/m", $ts, $rows, PREG_SET_ORDER);
    $spa = [];
    foreach ($rows as [, $path, $title, $description, $kicker]) {
        $spa[$path] = array_map(fn ($s) => str_replace("\\'", "'", $s), [$title, $description, $kicker]);
    }

    expect($spa)->not->toBeEmpty()->and($spa)->toBe(PageHead::LISTINGS);
});
