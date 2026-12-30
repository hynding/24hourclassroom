import { newSpecPage } from '@stencil/core/testing';

let config: any = { identity: { name: 'Night School', tagline: null }, registration: { open: true, message: null }, contact: { email: null } };
jest.mock('../../services/site-store', () => ({ siteStore: { get config() { return config; } } }));

import { PageAbout } from '../page-about/page-about';
import { PageAudience } from '../page-audience/page-audience';
import { PageLegal } from './page-legal';

describe('the site pages', () => {
  beforeEach(() => {
    config = { ...config, contact: { email: null } };
  });

  it('shows the privacy policy and the terms, each with one headline', async () => {
    let page = await newSpecPage({ components: [PageLegal], html: '<page-legal kind="privacy"></page-legal>' });
    expect(page.root.shadowRoot.querySelectorAll('h1')).toHaveLength(1);
    expect(page.root.shadowRoot.querySelector('h1').textContent).toBe('Privacy policy');
    expect(page.root.shadowRoot.textContent).toContain('never sells it');
    expect(page.root.shadowRoot.querySelector('a[href^="mailto:"]')).toBeNull();

    page = await newSpecPage({ components: [PageLegal], html: '<page-legal kind="terms"></page-legal>' });
    expect(page.root.shadowRoot.querySelector('h1').textContent).toBe('Terms of use');
    expect(page.root.shadowRoot.querySelector('a[href="/privacy"]')).not.toBeNull();
  });

  it('gives the contact address wherever it is set', async () => {
    config = { ...config, contact: { email: 'hello@example.org' } };
    for (const html of ['<page-legal kind="privacy"></page-legal>', '<page-legal kind="terms"></page-legal>', '<page-about></page-about>']) {
      const page = await newSpecPage({ components: [PageLegal, PageAbout], html });
      expect(page.root.shadowRoot.querySelector('a[href="mailto:hello@example.org"]')).not.toBeNull();
    }
  });

  it('titles About with the site name', async () => {
    const page = await newSpecPage({ components: [PageAbout], html: '<page-about></page-about>' });
    expect(page.root.shadowRoot.querySelector('h1').textContent).toBe('About Night School');
  });

  it('gives each audience its own headline, guide and way in', async () => {
    const expected = {
      teacher: ['Free courses and tests for teachers', '/register'],
      student: ['Free practice tests and study guides for students', '/library/courses'],
      parent: ['Free learning help for parents', '/register'],
    };
    for (const [audience, [title, first]] of Object.entries(expected)) {
      const page = await newSpecPage({ components: [PageAudience], html: `<page-audience audience="${audience}"></page-audience>` });
      const root = page.root.shadowRoot;
      expect(root.querySelector('h1').textContent).toBe(title);
      expect(root.querySelector('audience-guide').getAttribute('audience')).toBe(audience);
      expect(root.querySelector('.actions a').getAttribute('href')).toBe(first);
    }
  });
});
