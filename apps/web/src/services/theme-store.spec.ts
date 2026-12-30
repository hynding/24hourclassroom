import { readFileSync } from 'fs';
import { join } from 'path';

// Imported FIRST so the "no side effects on import" test is meaningful: the
// module must not have touched the document by the time we look.
import {
  LOOK_CACHE_KEY,
  THEME_CACHE_KEY,
  applyTheme,
  cachedLooks,
  cachedTheme,
  currentLook,
  normalizeTheme,
  releaseInlineCanvas,
  resetLooks,
  setLooks,
} from './theme-store';

const html = () => document.documentElement;

function stubSurface(value: string) {
  (window as any).getComputedStyle = () => ({ getPropertyValue: () => value });
}

// Deliberately OUTSIDE the describe with beforeEach, and first in the file:
// the module was evaluated at import, above, and nothing has run since. An
// `applyTheme(cachedTheme())` at module scope would have set data-palette
// and written the cache by now.
it('has no side effects on import', () => {
  expect(html().dataset.palette).toBeUndefined();
  expect(window.localStorage.getItem(THEME_CACHE_KEY)).toBeNull();
});

describe('theme-store', () => {
  beforeEach(() => {
    resetLooks();
    window.localStorage.clear();
    delete html().dataset.palette;
    delete html().dataset.typeset;
    html().style.colorScheme = '';
    html().style.backgroundColor = '';
    stubSurface('#fdfcf8');
  });

  describe('normalizeTheme', () => {
    it('returns defaults for garbage', () => {
      expect(normalizeTheme(null)).toEqual({ layout: 'rail', palette: 'noon', typeset: 'editorial' });
      expect(normalizeTheme('x')).toEqual({ layout: 'rail', palette: 'noon', typeset: 'editorial' });
    });

    it('falls back per field, keeping the valid ones', () => {
      expect(normalizeTheme({ layout: 'rail', palette: 'neon', typeset: 'modern' }))
        .toEqual({ layout: 'rail', palette: 'noon', typeset: 'modern' });
    });
  });

  describe('cachedTheme', () => {
    it('reads and validates the cache', () => {
      window.localStorage.setItem(THEME_CACHE_KEY, JSON.stringify({ layout: 'rail', palette: 'evening', typeset: 'bogus' }));
      expect(cachedTheme()).toEqual({ layout: 'rail', palette: 'evening', typeset: 'editorial' });
    });

    it('returns the default when localStorage throws (private mode)', () => {
      const original = window.localStorage.getItem;
      window.localStorage.getItem = () => { throw new Error('SecurityError'); };
      try {
        expect(cachedTheme()).toEqual({ layout: 'rail', palette: 'noon', typeset: 'editorial' });
      } finally {
        window.localStorage.getItem = original;
      }
    });
  });

  describe('applyTheme', () => {
    it('writes both attributes even for default values', () => {
      html().dataset.palette = 'evening';
      html().dataset.typeset = 'modern';

      applyTheme({ layout: 'stacked', palette: 'noon', typeset: 'editorial' });

      // If applyTheme skipped defaults, a stale cached `evening` would survive
      // the owner's revert to Noon.
      expect(html().dataset.palette).toBe('noon');
      expect(html().dataset.typeset).toBe('editorial');
    });

    it('caches the APPLIED theme with the palette metadata, not the raw input', () => {
      applyTheme({ layout: 'rail', palette: 'neon', typeset: 'modern' });

      expect(JSON.parse(window.localStorage.getItem(THEME_CACHE_KEY)!)).toEqual({
        layout: 'rail', palette: 'noon', typeset: 'modern', scheme: 'light', surface: '#fdfcf8',
      });
    });

    it('returns the applied theme', () => {
      expect(applyTheme({ layout: 'rail', palette: 'evening', typeset: 'modern' }))
        .toEqual({ layout: 'rail', palette: 'evening', typeset: 'modern' });
    });

    it('clears the inline boot styles once the stylesheet has arrived', () => {
      html().style.colorScheme = 'dark';
      html().style.backgroundColor = '#15191e';

      applyTheme({ layout: 'stacked', palette: 'evening', typeset: 'editorial' });

      expect(html().style.colorScheme).toBe('');
      expect(html().style.backgroundColor).toBe('');
    });

    it('keeps the inline boot styles when the stylesheet is missing', () => {
      stubSurface('');
      html().style.colorScheme = 'dark';
      html().style.backgroundColor = '#15191e';

      applyTheme({ layout: 'stacked', palette: 'evening', typeset: 'editorial' });

      // Clearing here would turn a correctly dark canvas white on a 404'd
      // stylesheet.
      expect(html().style.colorScheme).toBe('dark');
      expect(html().style.backgroundColor).toBe('#15191e');
    });

    it('still writes both attributes and clears the inline canvas when localStorage.setItem throws', () => {
      // F8/T8a: the try/catch wraps only setItem. A refactor that widened it
      // to also cover the clear below would leave a private-mode visitor on
      // the boot script's stale inline canvas even after the theme
      // reconciled -- this proves the ordering, not just that nothing throws.
      const original = window.localStorage.setItem;
      window.localStorage.setItem = () => { throw new Error('QuotaExceededError'); };
      html().style.colorScheme = 'dark';
      html().style.backgroundColor = '#15191e';

      try {
        const theme = applyTheme({ layout: 'stacked', palette: 'evening', typeset: 'editorial' });

        expect(theme).toEqual({ layout: 'stacked', palette: 'evening', typeset: 'editorial' });
        expect(html().dataset.palette).toBe('evening');
        expect(html().dataset.typeset).toBe('editorial');
        expect(html().style.colorScheme).toBe('');
        expect(html().style.backgroundColor).toBe('');
      } finally {
        window.localStorage.setItem = original;
      }
    });
  });

  describe('look layers', () => {
    const site = { layout: 'stacked', palette: 'slate', typeset: 'modern' } as const;

    it('paints the site theme while no look is set', () => {
      applyTheme(site);
      expect(html().dataset.palette).toBe('slate');
      expect(html().dataset.typeset).toBe('modern');
      expect(currentLook()).toEqual({ look: 'slate', source: 'site' });
    });

    it("paints a person's own look with its own typeset, keeping the site's layout", () => {
      applyTheme(site);
      setLooks({ own: 'crayon' });

      expect(html().dataset.palette).toBe('crayon');
      expect(html().dataset.typeset).toBe('storybook');
      // The boot script paints the look actually shown on the next load.
      expect(JSON.parse(window.localStorage.getItem(THEME_CACHE_KEY)!)).toEqual({
        layout: 'stacked', palette: 'crayon', typeset: 'storybook', scheme: 'light', surface: '#fffaf0',
      });
    });

    it('ranks own over assigned over page over the site', () => {
      applyTheme(site);
      setLooks({ page: 'graph-paper' });
      expect(currentLook()).toEqual({ look: 'graph-paper', source: 'page' });
      setLooks({ assigned: 'field-trip' });
      expect(currentLook()).toEqual({ look: 'field-trip', source: 'assigned' });
      setLooks({ own: 'night-sky' });
      expect(currentLook()).toEqual({ look: 'night-sky', source: 'own' });
      expect(html().dataset.palette).toBe('night-sky');
      setLooks({ own: null, assigned: null, page: null });
      expect(html().dataset.palette).toBe('slate');
    });

    it("puts a guest's home-page answer under every other layer, above the site", () => {
      applyTheme(site);
      setLooks({ visitor: 'field-trip' });
      expect(currentLook()).toEqual({ look: 'field-trip', source: 'visitor' });
      expect(html().dataset.typeset).toBe('adventure');
      setLooks({ page: 'graph-paper' });
      expect(currentLook()).toEqual({ look: 'graph-paper', source: 'page' });
      setLooks({ page: null, visitor: null });
      expect(html().dataset.palette).toBe('slate');
      // It lives in the visitor store, not the look cache.
      setLooks({ visitor: 'crayon' });
      expect(JSON.parse(window.localStorage.getItem(LOOK_CACHE_KEY)!)).toEqual({ own: null, assigned: null });
    });

    it('paints nothing before the site theme arrives, then paints with the layers', () => {
      setLooks({ own: 'arcade' });
      expect(html().dataset.palette).toBeUndefined();
      applyTheme(site);
      expect(html().dataset.palette).toBe('arcade');
      expect(html().dataset.typeset).toBe('studio');
    });

    it('remembers own and assigned (never the page look) and drops unknown values', () => {
      setLooks({ own: 'coral-reef', assigned: 'neon' as never, page: 'crayon' });
      expect(JSON.parse(window.localStorage.getItem(LOOK_CACHE_KEY)!)).toEqual({ own: 'coral-reef', assigned: null });
      expect(cachedLooks()).toEqual({ own: 'coral-reef', assigned: null });

      window.localStorage.setItem(LOOK_CACHE_KEY, '{"own":"bogus"');
      expect(cachedLooks()).toEqual({ own: null, assigned: null });
    });

    it('applyTheme still returns the site theme, not the look on screen', () => {
      setLooks({ own: 'crayon' });
      expect(applyTheme(site)).toEqual(site);
    });
  });

  describe('releaseInlineCanvas', () => {
    // F6/T8b: direct cases for the extracted function, not just through
    // applyTheme -- app-root's failed-fetch catch calls this without ever
    // reaching applyTheme.
    it('clears color-scheme and background-color once the stylesheet has arrived', () => {
      html().style.colorScheme = 'dark';
      html().style.backgroundColor = '#15191e';

      releaseInlineCanvas();

      expect(html().style.colorScheme).toBe('');
      expect(html().style.backgroundColor).toBe('');
    });

    it('keeps the inline canvas when --color-surface has not resolved', () => {
      stubSurface('');
      html().style.colorScheme = 'dark';
      html().style.backgroundColor = '#15191e';

      releaseInlineCanvas();

      expect(html().style.colorScheme).toBe('dark');
      expect(html().style.backgroundColor).toBe('#15191e');
    });
  });
});

describe('the inline boot script in index.html', () => {
  const html = readFileSync(join(__dirname, '../index.html'), 'utf8');

  it('reads the same cache key the store writes', () => {
    expect(html).toContain(`'${THEME_CACHE_KEY}'`);
  });

  it('runs before the stylesheet link', () => {
    expect(html.indexOf('<script>')).toBeLessThan(html.indexOf('rel="stylesheet"'));
  });

  it('never writes markup', () => {
    expect(html).not.toMatch(/document\.write|innerHTML/);
  });

  it('guards against a cached value that parses but is not an object, so it never writes data-palette="undefined"', () => {
    // F6/T8a: a bare `typeof t === 'object'` also rejects `null`, which is
    // why the guard is written as `t && typeof t === 'object'`, not just
    // `typeof t === 'object'` alone.
    expect(html).toMatch(/typeof t === 'object'/);
  });
});
