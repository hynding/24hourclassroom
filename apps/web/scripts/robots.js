// Writes www/robots.txt after `stencil build`. Generated rather than copied
// because the sitemap lives on the API host (only the API can see which
// courses are public) and that host is known only at build time, from the
// same API_BASE_URL the bundle is built with.
const fs = require('fs');
const path = require('path');

// Account and form pages: noindex already, and not worth crawl budget.
// Prefixes only where nothing public shares them ('/tests' would block
// every public test).
const DISALLOW = [
  '/login', '/register', '/forgot-password', '/reset-password', '/verify-email',
  '/profile', '/connections', '/notifications', '/integrations',
  '/attempts/', '/generations/', '/students/',
];

// A staging build (SITE_NOINDEX) names no sitemap: its pages carry an
// X-Robots-Tag noindex from index.php instead. Crawling stays allowed, because
// a crawler blocked by robots.txt never sees that header and may still list
// the bare URL.
function robotsTxt(apiBaseUrl, noindex = false) {
  const base = String(apiBaseUrl).replace(/\/+$/, '');
  const sitemap = noindex ? [] : ['', `Sitemap: ${base}/api/sitemap.xml`];
  return ['User-agent: *', ...DISALLOW.map((p) => `Disallow: ${p}`), ...sitemap, ''].join('\n');
}

/** SITE_NOINDEX=true (or 1) at build time: a site search engines must not list. */
const noindexFromEnv = (value) => ['1', 'true'].includes(String(value ?? '').trim().toLowerCase());

module.exports = { robotsTxt, noindexFromEnv, DISALLOW };

if (require.main === module) {
  const out = path.join(__dirname, '..', 'www', 'robots.txt');
  fs.writeFileSync(out, robotsTxt(process.env.API_BASE_URL ?? 'http://localhost:8000', noindexFromEnv(process.env.SITE_NOINDEX)));
}
