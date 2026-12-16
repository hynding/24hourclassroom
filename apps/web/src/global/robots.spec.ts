// eslint-disable-next-line @typescript-eslint/no-var-requires
const { robotsTxt, noindexFromEnv, DISALLOW } = require('../../scripts/robots.js');
import { isIndexable } from '../services/router';

describe('robots.txt', () => {
  it('points at the API host\'s sitemap', () => {
    expect(robotsTxt('https://api.example.org/')).toContain('Sitemap: https://api.example.org/api/sitemap.xml');
  });

  it('names no sitemap on a noindex (staging) build, and still lets crawlers read the noindex header', () => {
    const txt = robotsTxt('https://api.example.org/', true);
    expect(txt).not.toContain('Sitemap');
    expect(txt).not.toMatch(/^Disallow: \/$/m);
  });

  it('reads SITE_NOINDEX as on only for true or 1', () => {
    expect(['true', 'TRUE', '1', ' true '].map(noindexFromEnv)).toEqual([true, true, true, true]);
    expect([undefined, '', 'false', '0', 'no'].map(noindexFromEnv)).toEqual([false, false, false, false, false]);
  });

  it('never disallows a page the SPA lets search engines index', () => {
    const indexable = ['/', '/library', '/teachers', '/teachers/3', '/courses/7', '/courses/7/tests/9', '/tests/9', '/materials/2'];
    for (const path of indexable) {
      expect(isIndexable(path)).toBe(true);
      expect(DISALLOW.some((prefix: string) => path.startsWith(prefix))).toBe(false);
    }
  });
});

// eslint-disable-next-line @typescript-eslint/no-var-requires
const { pageHeadConfig } = require('../../scripts/page-head-config.js');

describe('page-head.config.php', () => {
  it('hands index.php the API base as a PHP single-quoted literal', () => {
    expect(pageHeadConfig('https://api.example.org/')).toContain("return ['api' => 'https://api.example.org', 'noindex' => false];");
    expect(pageHeadConfig('https://api.example.org/', true)).toContain("'noindex' => true];");
    expect(pageHeadConfig("https://x.test/a'b\\c")).toContain("'https://x.test/a\\'b\\\\c'");
  });
});
