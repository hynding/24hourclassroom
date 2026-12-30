import {
  DEFAULT_THEME,
  LAYOUTS,
  LOOKS,
  PALETTES,
  TYPESETS,
  type Layout,
  type Palette,
  type SiteTheme,
  type Typeset,
} from '@24hc/shared';

/**
 * Versioning rule: bump the suffix on ANY change to the cached fields or
 * their meaning; a missing, malformed or wrong-version entry reads as absent.
 * The inline boot script in index.html reads this same literal -- a spec
 * asserts the two agree.
 */
export const THEME_CACHE_KEY = '24hc.theme.v1';

const isLayout = (v: unknown): v is Layout => LAYOUTS.some((o) => o.value === v);
const isPalette = (v: unknown): v is Palette => PALETTES.some((o) => o.value === v);
const isTypeset = (v: unknown): v is Typeset => TYPESETS.some((o) => o.value === v);

/** Per-field fallback: an unknown palette must not discard a valid layout. */
export function normalizeTheme(input: unknown): SiteTheme {
  const raw = (input ?? {}) as Record<string, unknown>;
  return {
    layout: isLayout(raw.layout) ? raw.layout : DEFAULT_THEME.layout,
    palette: isPalette(raw.palette) ? raw.palette : DEFAULT_THEME.palette,
    typeset: isTypeset(raw.typeset) ? raw.typeset : DEFAULT_THEME.typeset,
  };
}

export function cachedTheme(): SiteTheme {
  try {
    // window.-prefixed: bare globals are not guaranteed in Stencil's Jest env.
    const raw = window.localStorage.getItem(THEME_CACHE_KEY);
    return normalizeTheme(raw ? JSON.parse(raw) : null);
  } catch {
    // localStorage throws in some private-browsing modes; a throw here would
    // surface as Stencil's console.error from app-root's componentWillLoad.
    return { ...DEFAULT_THEME };
  }
}

// The boot script painted the canvas inline before any CSS existed. Hand it
// back to the stylesheet only once the stylesheet has actually arrived; if
// app.css 404'd, clearing would turn a correctly dark canvas white. Exported
// so a failed theme fetch can release the canvas too -- applyTheme is only
// ever reached through a successful siteStore.load(), and a fetch failure
// still hands the page to Noon tokens rather than leaving a stale dark
// canvas under a cream body.
export function releaseInlineCanvas(): void {
  const root = document.documentElement;
  if (window.getComputedStyle(root).getPropertyValue('--color-surface').trim() !== '') {
    root.style.removeProperty('color-scheme');
    root.style.removeProperty('background-color');
  }
}

/**
 * A person's own look and the one set for them, remembered for this browser
 * so the next load starts from them (the boot script paints from the theme
 * cache, which always holds the look actually shown). Cleared on log out,
 * because school computers are shared. Bump the suffix on any change.
 */
export const LOOK_CACHE_KEY = '24hc.look.v1';

/**
 * Where the look on screen comes from, strongest first: the person's own
 * pick; one set for them (a guardian's or a class's); the page's own (a
 * course); the one a guest's answer on the home page brings (a young
 * student's grade band, services/visitor-store.ts); the site default.
 */
export interface LookLayers {
  own: Palette | null;
  assigned: Palette | null;
  page: Palette | null;
  visitor: Palette | null;
}
export type LookSource = keyof LookLayers | 'site';

const isLook = (v: unknown): v is Palette => LOOKS.some((o) => o.value === v);

// Module state, not module side effects: nothing here runs at import.
let site: SiteTheme | null = null;
let layers: LookLayers = { own: null, assigned: null, page: null, visitor: null };

export function cachedLooks(): Pick<LookLayers, 'own' | 'assigned'> {
  try {
    const raw = JSON.parse(window.localStorage.getItem(LOOK_CACHE_KEY) ?? 'null') ?? {};
    return { own: isLook(raw.own) ? raw.own : null, assigned: isLook(raw.assigned) ? raw.assigned : null };
  } catch {
    return { own: null, assigned: null };
  }
}

const LAYER_ORDER = ['own', 'assigned', 'page', 'visitor'] as const;

/** The look on screen and where it came from. */
export function currentLook(): { look: Palette; source: LookSource } {
  for (const source of LAYER_ORDER) {
    const look = layers[source];
    if (look) return { look, source };
  }
  return { look: (site ?? cachedTheme()).palette, source: 'site' };
}

export function lookLayers(): LookLayers {
  return { ...layers };
}

/**
 * Changes one or more layers and repaints. Before the site theme has
 * arrived nothing is painted (the boot script already painted the cached
 * look); applyTheme paints with these layers when it does.
 */
export function setLooks(change: Partial<LookLayers>): void {
  const next = { ...layers };
  for (const key of LAYER_ORDER) {
    if (key in change) next[key] = isLook(change[key]) ? change[key]! : null;
  }
  layers = next;
  try {
    window.localStorage.setItem(LOOK_CACHE_KEY, JSON.stringify({ own: layers.own, assigned: layers.assigned }));
  } catch {
    // Private mode: the look still applies, it just won't be remembered.
  }
  if (site) paint(site);
  window.dispatchEvent(new CustomEvent('look:changed'));
}

function paint(theme: SiteTheme): void {
  const root = document.documentElement;
  const { look, source } = currentLook();
  // A look brings its own typeset; with no look the owner's pair stands.
  const palette = source === 'site' ? theme.palette : look;
  const typeset = source === 'site' ? theme.typeset : LOOKS.find((o) => o.value === look)!.typeset;

  // Always write both, default values included, or a stale cached palette
  // would survive the owner's revert to the default.
  root.dataset.palette = palette;
  root.dataset.typeset = typeset;

  const meta = PALETTES.find((o) => o.value === palette)!;
  try {
    window.localStorage.setItem(THEME_CACHE_KEY, JSON.stringify({ layout: theme.layout, palette, typeset, scheme: meta.scheme, surface: meta.surface }));
  } catch {
    // Private mode: the theme still applies, it just won't be remembered.
  }

  releaseInlineCanvas();
}

/** Applies the owner's site theme under any look layers; returns the site theme. */
export function applyTheme(input: unknown): SiteTheme {
  const theme = normalizeTheme(input);
  site = theme;
  paint(theme);
  return theme;
}

/** Test seam: forget the site theme and every layer. */
export function resetLooks(): void {
  site = null;
  layers = { own: null, assigned: null, page: null, visitor: null };
}
