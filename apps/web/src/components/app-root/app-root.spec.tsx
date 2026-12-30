import { newSpecPage } from '@stencil/core/testing';

// Every dependency app-root touches at boot is mocked BEFORE the component
// import: jest.mock() is not hoisted under Stencil's TS transpiler.
const cachedTheme = jest.fn();
const releaseInlineCanvas = jest.fn();
const siteLoad = jest.fn();
let siteConfig: any;
const navigate = jest.fn();
const authLoad = jest.fn();
let currentUser: any = null;
const takeReturnPath = jest.fn();
const setLooks = jest.fn();

jest.mock('../../services/theme-store', () => ({
  cachedTheme: (...a: unknown[]) => cachedTheme(...a),
  releaseInlineCanvas: (...a: unknown[]) => releaseInlineCanvas(...a),
  cachedLooks: () => ({ own: null, assigned: null }),
  setLooks: (...a: unknown[]) => setLooks(...a),
}));
// A getter over a test-local variable: the factory object is captured once,
// so a plain property could not be re-pointed from a test.
jest.mock('../../services/site-store', () => ({
  siteStore: { get config() { return siteConfig; }, load: (...a: unknown[]) => siteLoad(...a) },
}));
jest.mock('../../services/auth-store', () => ({
  authStore: { load: (...a: unknown[]) => authLoad(...a), get currentUser() { return currentUser; }, subscribe: () => () => {} },
}));
jest.mock('../../services/return-path', () => ({ takeReturnPath: (...a: unknown[]) => takeReturnPath(...a) }));
const adoptCanonicalPath = jest.fn();
jest.mock('../../services/navigate', () => ({ navigate: (...a: unknown[]) => navigate(...a), adoptCanonicalPath: (...a: unknown[]) => adoptCanonicalPath(...a) }));
const resolvePath = jest.fn();
jest.mock('../../services/slug-store', () => ({ slugStore: { resolve: (...a: unknown[]) => resolvePath(...a) } }));

import { AppRoot } from './app-root';

const configWith = (theme: { layout: string; palette: string; typeset: string }, name = 'Night School') => ({
  theme,
  identity: { name, tagline: null },
  registration: { open: true, message: null },
  banner: { enabled: false, text: null },
});

// app-root reads window.location.pathname at field initialisation, before
// connectedCallback, so the path must be set before mount.
//
// A plain `window.history.replaceState({}, '', path)` here does not survive:
// newSpecPage()'s first step is resetPlatform(), which unconditionally
// resets win.location.href to the testing origin (mock-doc's
// history.replaceState is also a no-op stub, so it would not have stuck
// either). newSpecPage's own `url` option is applied *after* that reset --
// it is the supported way to control the initial location of a spec page --
// so route through it instead of a pre-mount replaceState call.
const mountAt = async (path: string) => {
  return newSpecPage({
    components: [AppRoot],
    html: '<app-root></app-root>',
    url: `http://testing.stenciljs.com${path}`,
  });
};

let resolveLoad: (t: unknown) => void;
let rejectLoad: (e: unknown) => void;

describe('app-root theme wiring', () => {
  beforeEach(() => {
    cachedTheme.mockReset().mockReturnValue({ layout: 'stacked', palette: 'noon', typeset: 'editorial' });
    siteConfig = configWith({ layout: 'stacked', palette: 'noon', typeset: 'editorial' });
    siteLoad.mockReset().mockImplementation(() => new Promise((res, rej) => { resolveLoad = res; rejectLoad = rej; }));
    releaseInlineCanvas.mockReset();
    navigate.mockReset();
    authLoad.mockReset().mockResolvedValue(null);
  });

  it('renders the cached layout on the first frame', async () => {
    cachedTheme.mockReturnValue({ layout: 'rail', palette: 'noon', typeset: 'editorial' });
    const spec = await mountAt('/teachers');

    const layout = spec.root.shadowRoot.querySelector('app-layout')!;
    expect(layout.getAttribute('layout')).toBe('rail');
    expect(layout.getAttribute('layout')).not.toBe('stacked');
    expect(spec.root.shadowRoot.querySelector('app-header')!.getAttribute('orientation')).toBe('vertical');
  });

  it('switches layout when the fetch lands, keeping the same header instance', async () => {
    const spec = await mountAt('/teachers');
    const layout = spec.root.shadowRoot.querySelector('app-layout')!;
    const headerBefore = spec.root.shadowRoot.querySelector('app-header');
    expect(layout.getAttribute('layout')).toBe('stacked');

    resolveLoad(configWith({ layout: 'rail', palette: 'evening', typeset: 'modern' }));
    // Two ticks: one for the .then() microtask that assigns this.layout,
    // one for Stencil to flush the render it schedules.
    await spec.waitForChanges();
    await spec.waitForChanges();

    expect(layout.getAttribute('layout')).toBe('rail');
    // Identity, not presence: a regression to per-layout wrapper tags would
    // re-create the header (and re-fire its subscriptions) -- only observable
    // from here, since the children are app-root's light DOM.
    expect(spec.root.shadowRoot.querySelector('app-header')).toBe(headerBefore);
    expect(spec.root.shadowRoot.querySelector('app-header')!.getAttribute('orientation')).toBe('vertical');
  });

  it('keeps the cached layout and does not throw when the fetch fails', async () => {
    cachedTheme.mockReturnValue({ layout: 'rail', palette: 'noon', typeset: 'editorial' });
    const spec = await mountAt('/teachers');

    rejectLoad(new Error('down'));
    await spec.waitForChanges();

    expect(spec.root.shadowRoot.querySelector('app-layout')!.getAttribute('layout')).toBe('rail');
  });

  it('releases the inline boot canvas when the fetch fails', async () => {
    // F6/T8b: a failed siteStore.load() never reaches applyTheme, so nothing else
    // would hand the boot script's inline canvas back to the stylesheet.
    const spec = await mountAt('/teachers');

    rejectLoad(new Error('down'));
    await spec.waitForChanges();

    expect(releaseInlineCanvas).toHaveBeenCalledTimes(1);
  });

  it('does not release the inline canvas on the resolution path -- applyTheme owns that', async () => {
    const spec = await mountAt('/teachers');

    resolveLoad(configWith({ layout: 'rail', palette: 'evening', typeset: 'modern' }));
    await spec.waitForChanges();
    await spec.waitForChanges();

    expect(releaseInlineCanvas).not.toHaveBeenCalled();
  });

  it('calls auth-store.load and applies guards without waiting on the theme fetch', async () => {
    // F7/T11: siteStore.load is left pending for the whole test (the default
    // beforeEach mock, which never resolves or rejects). The real hazard of
    // an accidental `await siteStore.load()` in connectedCallback is that
    // authStore.load() and applyGuards() would be deferred behind it, so a
    // hanging /api/site would render every visitor as a signed-out guest
    // with route guards never applied.
    await mountAt('/profile');

    expect(authLoad).toHaveBeenCalledTimes(1);
    expect(navigate).toHaveBeenCalledWith('/login');
  });

  describe('returning to the page a visitor left to sign in', () => {
    beforeEach(() => {
      takeReturnPath.mockReset().mockReturnValue('/courses/3');
      authLoad.mockResolvedValue(undefined);
    });
    afterEach(() => { currentUser = null; });

    it('sends a verified user landing on / back to the remembered course', async () => {
      currentUser = { id: 1, email_verified_at: '2026-10-17' };
      await mountAt('/');
      expect(navigate).toHaveBeenCalledWith('/courses/3');
    });

    it('keeps the path for an unverified user, and anywhere but /', async () => {
      currentUser = { id: 1, email_verified_at: null };
      await mountAt('/');
      currentUser = { id: 1, email_verified_at: '2026-10-17' };
      await mountAt('/teachers');
      expect(takeReturnPath).not.toHaveBeenCalled();
    });
  });

  it('slots the page inside app-layout, not beside it', async () => {
    const spec = await mountAt('/teachers');
    const layout = spec.root.shadowRoot.querySelector('app-layout')!;
    expect(layout.querySelector('page-teachers')).not.toBeNull();
    expect(layout.querySelector('app-header')!.getAttribute('slot')).toBe('header');
    expect(layout.querySelector('app-footer')!.getAttribute('slot')).toBe('footer');
  });

  it('mounts the print page bare and every other page with chrome', async () => {
    cachedTheme.mockReturnValue({ layout: 'stacked', palette: 'noon', typeset: 'editorial' });
    siteLoad.mockResolvedValue(configWith({ layout: 'stacked', palette: 'noon', typeset: 'editorial' }));
    authLoad.mockResolvedValue(undefined);

    const print = await mountAt('/tests/3/print');
    expect(print.root.shadowRoot.querySelector('app-layout').hasAttribute('bare')).toBe(true);
    expect(print.root.shadowRoot.querySelector('page-test-print')).not.toBeNull();

    const tests = await mountAt('/tests');
    expect(tests.root.shadowRoot.querySelector('app-layout').hasAttribute('bare')).toBe(false);
    expect(tests.root.shadowRoot.querySelector('page-tests')).not.toBeNull();
  });

  // The child page tags are not registered in these spec pages, so Stencil
  // may hand the value over as a property or as an attribute depending on
  // the element; read whichever landed rather than pinning the mechanism.
  const propOf = (el: Element | null, camel: string, dashed: string) => {
    const value = (el as any)?.[camel] ?? el?.getAttribute(camel.toLowerCase()) ?? el?.getAttribute(dashed);
    return value == null ? null : String(value);
  };

  it('mounts the materials list page', async () => {
    const spec = await mountAt('/materials');
    expect(spec.root.shadowRoot.querySelector('page-materials')).not.toBeNull();
  });

  it('passes the material id to the single-material, form and share pages', async () => {
    const view = await mountAt('/materials/7');
    expect(propOf(view.root.shadowRoot.querySelector('page-material'), 'materialId', 'material-id')).toBe('7');

    const edit = await mountAt('/materials/7/edit');
    expect(propOf(edit.root.shadowRoot.querySelector('page-material-form'), 'materialId', 'material-id')).toBe('7');

    const share = await mountAt('/materials/7/share');
    expect(propOf(share.root.shadowRoot.querySelector('page-material-share'), 'materialId', 'material-id')).toBe('7');
  });

  it('mounts the library index at /library and the tests shelf at /library/tests', async () => {
    const index = await mountAt('/library');
    expect(index.root.shadowRoot.querySelector('page-library-index')).not.toBeNull();
    expect(index.root.shadowRoot.querySelector('page-library')).toBeNull();

    const tests = await mountAt('/library/tests');
    expect(propOf(tests.root.shadowRoot.querySelector('page-library'), 'kind', 'kind')).toBe('tests');

  });

  it('passes kind to page-library for the materials segment', async () => {
    const spec = await mountAt('/library/materials');
    expect(propOf(spec.root.shadowRoot.querySelector('page-library'), 'kind', 'kind')).toBe('materials');
  });

  it('mounts the integrations and generate pages', async () => {
    const integrations = await mountAt('/integrations');
    expect(integrations.root.shadowRoot.querySelector('page-integrations')).not.toBeNull();

    const generate = await mountAt('/tests/generate');
    expect(generate.root.shadowRoot.querySelector('page-test-generate')).not.toBeNull();
    // Not the public single-test page: /tests/generate is matched before
    // testRoute() precisely so this cannot regress.
    expect(generate.root.shadowRoot.querySelector('page-test')).toBeNull();
  });

  it('passes the generation id to page-generation', async () => {
    const spec = await mountAt('/generations/7');
    expect(propOf(spec.root.shadowRoot.querySelector('page-generation'), 'generationId', 'generation-id')).toBe('7');
  });

  it('sets the document title from the cached site name on the first frame and again on site:changed', async () => {
    const spec = await mountAt('/teachers');
    expect(spec.doc.title).toBe('Teachers · Night School');

    siteConfig = configWith({ layout: 'stacked', palette: 'noon', typeset: 'editorial' }, 'Day School');
    spec.win.dispatchEvent(new (spec.win as any).CustomEvent('site:changed'));
    await spec.waitForChanges();
    expect(spec.doc.title).toBe('Teachers · Day School');
  });

  it('renders the banner in its own slot above the header', async () => {
    const spec = await mountAt('/teachers');
    const layout = spec.root.shadowRoot.querySelector('app-layout')!;
    const banner = layout.querySelector('app-banner')!;
    expect(banner.getAttribute('slot')).toBe('banner');
    // Stencil's mock-doc stubs compareDocumentPosition() to a constant -1 and
    // does not define Node.DOCUMENT_POSITION_FOLLOWING at all, so neither
    // side of that comparison is meaningful here (confirmed by probing: the
    // stub always returns -1 regardless of actual order, and the constant is
    // undefined) -- a literal "Node.DOCUMENT_POSITION_FOLLOWING" check would
    // pass or fail independent of real DOM order. Assert the same fact
    // (banner precedes header as children of app-layout) via child order.
    const children = Array.from(layout.childNodes);
    expect(children.indexOf(banner)).toBeLessThan(children.indexOf(layout.querySelector('app-header')!));
  });

});

/** Unregistered children get their props as lower-cased attributes. */
const routedProp = (spec: any, tag: string, prop: string) => spec.root.shadowRoot.querySelector(tag)?.getAttribute(prop.toLowerCase()) ?? null;

describe('app-root vanity paths', () => {
  beforeEach(() => {
    cachedTheme.mockReset().mockReturnValue({ layout: 'stacked', palette: 'noon', typeset: 'editorial' });
    siteConfig = configWith({ layout: 'stacked', palette: 'noon', typeset: 'editorial' });
    siteLoad.mockReset().mockResolvedValue(siteConfig);
    authLoad.mockReset().mockResolvedValue(null);
    navigate.mockReset();
    adoptCanonicalPath.mockReset();
    resolvePath.mockReset();
  });

  it('routes a course slug on the id path the API names', async () => {
    resolvePath.mockResolvedValue({ target: '/courses/12', canonical: '/courses/precalculus' });
    const spec = await mountAt('/courses/precalculus');
    await spec.waitForChanges();

    expect(resolvePath).toHaveBeenCalledWith('/courses/precalculus');
    expect(routedProp(spec, 'page-course', 'courseId')).toBe('12');
    expect(adoptCanonicalPath).not.toHaveBeenCalled();
  });

  it('moves a retired slug to its replacement in place', async () => {
    resolvePath.mockResolvedValue({ target: '/teachers/4', canonical: '/teachers/ms-rivera' });
    const spec = await mountAt('/teachers/old-handle');
    await spec.waitForChanges();

    expect(adoptCanonicalPath).toHaveBeenCalledWith('/teachers/ms-rivera');
    expect(routedProp(spec, 'page-teacher-profile', 'teacherId')).toBe('4');
  });

  it('renders the page with no id (not found) when the API names nothing', async () => {
    resolvePath.mockRejectedValue(new Error('404'));
    const spec = await mountAt('/teachers/nobody/some-course');
    await spec.waitForChanges();

    expect(spec.root.shadowRoot.querySelector('page-teacher-profile')).not.toBeNull();
    expect(routedProp(spec, 'page-teacher-profile', 'teacherId')).toBeNull();
  });

  it('never asks about an id path', async () => {
    const spec = await mountAt('/courses/12');
    await spec.waitForChanges();

    expect(resolvePath).not.toHaveBeenCalled();
    expect(routedProp(spec, 'page-course', 'courseId')).toBe('12');
  });
});
