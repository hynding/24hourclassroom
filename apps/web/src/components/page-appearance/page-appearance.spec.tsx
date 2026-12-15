import { h } from '@stencil/core';
import { newSpecPage } from '@stencil/core/testing';

let currentUser: any = null;
const saveLook = jest.fn();
const recoverFromExpiredSession = jest.fn();

jest.mock('../../services/auth-store', () => ({
  authStore: {
    get currentUser() { return currentUser; },
    load: () => Promise.resolve(currentUser),
    subscribe: () => () => undefined,
    saveLook: (...a: unknown[]) => saveLook(...a),
  },
}));
jest.mock('../../services/session-recovery', () => ({
  recoverFromExpiredSession: (...a: unknown[]) => recoverFromExpiredSession(...a),
}));
jest.mock('../../services/site-store', () => ({
  siteStore: { config: { theme: { layout: 'rail', palette: 'noon', typeset: 'editorial' } } },
}));

// Imported after jest.mock(): Stencil transpiles with ts.transpileModule.
import { PageAppearance } from './page-appearance';
import { LOOKS } from '@24hc/shared';
import { applyTheme, lookLayers, resetLooks, setLooks } from '../../services/theme-store';

const render = () => newSpecPage({ components: [PageAppearance], template: () => <page-appearance></page-appearance> });
const radio = (page: any, value: string) => page.root.shadowRoot.querySelector(`#look-${value}`) as HTMLInputElement;

describe('page-appearance', () => {
  beforeEach(() => {
    currentUser = null;
    saveLook.mockReset();
    recoverFromExpiredSession.mockReset().mockReturnValue(false);
    window.localStorage.clear();
    resetLooks();
    applyTheme({ layout: 'rail', palette: 'noon', typeset: 'editorial' });
  });

  it('offers the site look and every look, grouped by grade band with a legend each', async () => {
    const page = await render();
    const legends = Array.from(page.root!.shadowRoot!.querySelectorAll('legend')).map((l) => l.textContent);
    expect(legends).toEqual(['Default', 'Kindergarten to Grade 2', 'Grades 3 to 5', 'Grades 6 to 8', 'High school and AP']);
    for (const look of LOOKS) expect(radio(page, look.value)).not.toBeNull();
    expect(radio(page, 'site').checked).toBe(true);
    // Every radio is labelled.
    for (const input of Array.from(page.root!.shadowRoot!.querySelectorAll('input'))) {
      expect(page.root!.shadowRoot!.querySelector(`label[htmlFor="${input.id}"], label[for="${input.id}"]`)).not.toBeNull();
    }
  });

  it("a guest's pick paints at once and stays in this browser, with no request", async () => {
    const page = await render();
    radio(page, 'crayon').dispatchEvent(new Event('change'));
    await page.waitForChanges();

    expect(lookLayers().own).toBe('crayon');
    expect(document.documentElement.dataset.palette).toBe('crayon');
    expect(saveLook).not.toHaveBeenCalled();
    expect(page.root!.shadowRoot!.querySelector('[role="status"]')!.textContent).toBe('Saved in this browser.');
  });

  it("a signed-in person's pick is saved to their account", async () => {
    currentUser = { id: 1, name: 'Ada', role: 'student', look: null };
    saveLook.mockResolvedValue('arcade');
    const page = await render();
    radio(page, 'arcade').dispatchEvent(new Event('change'));
    await page.waitForChanges();

    expect(saveLook).toHaveBeenCalledWith('arcade');
    expect(lookLayers().own).toBe('arcade');
    expect(page.root!.shadowRoot!.querySelector('[role="status"]')!.textContent).toBe('Saved to your account.');
  });

  it('puts the old look back when saving fails', async () => {
    currentUser = { id: 1, name: 'Ada', role: 'student', look: 'night-sky' };
    setLooks({ own: 'night-sky' });
    saveLook.mockRejectedValue(new Error('500'));
    const page = await render();
    radio(page, 'site').dispatchEvent(new Event('change'));
    await page.waitForChanges();
    await page.waitForChanges();

    expect(lookLayers().own).toBe('night-sky');
    expect(document.documentElement.dataset.palette).toBe('night-sky');
    expect(page.root!.shadowRoot!.querySelector('[role="status"]')!.textContent).toContain('could not be saved');
  });

  it('says when a look was chosen for the viewer', async () => {
    setLooks({ assigned: 'field-trip' });
    const page = await render();
    expect(page.root!.shadowRoot!.querySelector('.notice')!.textContent).toContain('chosen for you');
  });
});
