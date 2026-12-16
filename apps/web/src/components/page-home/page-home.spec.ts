import { newSpecPage } from '@stencil/core/testing';
import type { Role } from '@24hc/shared';

let config: any = { identity: { name: 'Night School', tagline: null }, registration: { open: true, message: null } };
jest.mock('../../services/site-store', () => ({ siteStore: { get config() { return config; } } }));

let currentUser: any = null;
jest.mock('../../services/auth-store', () => ({
  authStore: { get currentUser() { return currentUser; }, subscribe: () => () => undefined },
}));

const navigate = jest.fn();
jest.mock('../../services/navigate', () => ({ navigate: (path: string) => navigate(path) }));

const myAssignments = jest.fn();
jest.mock('../../services/tests-store', () => ({ testsStore: { myAssignments: () => myAssignments() } }));

const countVisitor = jest.fn();
/** An answer from an earlier visit; newSpecPage starts each page with empty storage. */
let earlier: string | null = null;
jest.mock('../../services/visitor-store', () => {
  const actual = jest.requireActual('../../services/visitor-store');
  return {
    ...actual,
    countVisitor: (type: string) => countVisitor(type),
    storedVisitor: () => earlier ?? actual.storedVisitor(),
  };
});

import { PageHome } from './page-home';

const hrefs = (page: any) => Array.from(page.root.shadowRoot.querySelectorAll('.cards a')).map((a: any) => a.getAttribute('href'));

describe('page-home', () => {
  beforeEach(() => {
    config = { identity: { name: 'Night School', tagline: null }, registration: { open: true, message: null } };
    currentUser = null;
    navigate.mockReset();
    myAssignments.mockReset().mockResolvedValue({ data: [] });
  });

  const root = (page: any) => page.root.shadowRoot as ShadowRoot;
  const heroLinks = (page: any) => Array.from(root(page).querySelectorAll('.hero .actions a')).map((a: any) => a.getAttribute('href'));
  const button = (page: any, text: string) => Array.from(root(page).querySelectorAll('.who button')).find((b: any) => b.textContent === text) as HTMLButtonElement;

  describe('a guest', () => {
    beforeEach(() => {
      window.localStorage.clear();
      earlier = null;
      countVisitor.mockReset();
    });

    it('reads what the site is: a descriptive headline under the site name, and the tagline', async () => {
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      expect(root(page).querySelector('h1')!.textContent).toBe('Free K–12 courses, practice tests and study materials');
      expect(root(page).querySelector('.kicker')!.textContent).toBe('Night School');
      // No tagline set: the page's own description stands in.
      expect(root(page).querySelector('p.tagline')!.textContent).toContain('Free full-year courses');

      config = { ...config, identity: { name: 'Night School', tagline: 'Lessons after dark' } };
      page.win.dispatchEvent(new (page.win as any).CustomEvent('site:changed'));
      await page.waitForChanges();
      expect(root(page).querySelector('p.tagline')!.textContent).toBe('Lessons after dark');
    });

    it('is pointed at the courses and the way in', async () => {
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      expect(heroLinks(page)).toEqual(['/library/courses', '/register', '/login']);
      (root(page).querySelector('.hero a[href="/library/courses"]') as HTMLAnchorElement).click();
      expect(navigate).toHaveBeenCalledWith('/library/courses');
    });

    it('is offered sign-in instead of sign-up while registration is closed', async () => {
      config = { ...config, registration: { open: false, message: 'Closed for the summer.' } };
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      expect(heroLinks(page)).toEqual(['/library/courses', '/login']);
    });

    it('is asked who is visiting, and sees every audience and every grade until they answer', async () => {
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      expect(root(page).querySelector('#who-heading')!.textContent).toBe("Who's visiting?");
      expect(hrefs(page)).toEqual(['/for-teachers', '/for-students', '/for-parents']);
      expect(root(page).querySelector('course-catalog')!.hasAttribute('shelf')).toBe(false);
      expect(root(page).querySelector('audience-guide')).toBeNull();
      expect(root(page).querySelector('.faq')).not.toBeNull();
    });

    it('becomes a teacher\'s page once they say so, remembered and counted once', async () => {
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      button(page, 'Teacher or tutor').click();
      await page.waitForChanges();

      expect(JSON.parse(window.localStorage.getItem('24hc.visitor.v1')!)).toEqual({ type: 'teacher' });
      expect(countVisitor).toHaveBeenCalledWith('teacher');
      expect(root(page).querySelector('.who.answered')!.textContent).toContain('Teacher or tutor');
      expect(root(page).querySelector('audience-guide')!.getAttribute('audience')).toBe('teacher');
      expect(root(page).querySelector('a[href="/for-teachers"]')).not.toBeNull();

      // Asking again and giving the same answer is not counted twice.
      (root(page).querySelector('.who .link') as HTMLButtonElement).click();
      await page.waitForChanges();
      button(page, 'Teacher or tutor').click();
      expect(countVisitor).toHaveBeenCalledTimes(1);
    });

    it('asks a student their grade, then shows that grade\'s courses first in few words', async () => {
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      button(page, 'Student').click();
      await page.waitForChanges();
      expect(countVisitor).not.toHaveBeenCalled();
      button(page, 'Grades 3–5').click();
      await page.waitForChanges();

      expect(countVisitor).toHaveBeenCalledWith('student-3-5');
      const catalog = root(page).querySelector('course-catalog')!;
      expect(catalog.getAttribute('shelf')).toBe('3-5');
      expect(catalog.hasAttribute('young')).toBe(true);
      expect(root(page).querySelectorAll('course-catalog')).toHaveLength(1);
      expect(root(page).querySelector('#mine-heading')!.textContent).toBe('Your courses');
      // Not asked to sign up (student accounts are 13 and over).
      expect(heroLinks(page)).toEqual(['/library/courses']);
      // Young readers get no FAQ and no audience cards.
      expect(root(page).querySelector('.faq')).toBeNull();
      expect(hrefs(page)).toEqual([]);
    });

    it('starts from an answer given on an earlier visit', async () => {
      earlier = 'student-9-12';
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      expect(root(page).querySelector('#mine-heading')!.textContent).toBe('Courses for grades 9–12');
      expect(root(page).querySelector('course-catalog')!.hasAttribute('young')).toBe(false);
      expect(root(page).querySelector('.faq')).not.toBeNull();
      expect(heroLinks(page)).toEqual(['/library/courses', '/register', '/login']);
      expect(countVisitor).not.toHaveBeenCalled();
    });
  });

  it('greets a signed-in user by the site name', async () => {
    currentUser = { id: 1, name: 'Ada', email_verified_at: '2026-01-01', role: 'teacher' };
    const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
    expect(root(page).querySelector('h1')!.textContent).toBe('Night School');
    expect(root(page).querySelector('.who')).toBeNull();
  });

  it('gives a signed-in user shortcuts to exactly the shelves the menu allows', async () => {
    const expected: Record<Role, string[]> = {
      teacher: ['/tests', '/materials', '/courses', '/library', '/teachers'],
      student: ['/tests', '/materials', '/library', '/teachers'],
      admin: ['/library', '/teachers'],
      tutor: ['/connections', '/tests', '/materials', '/courses', '/library', '/teachers'],
      assistant: ['/connections', '/materials', '/library', '/teachers'],
      guardian: ['/connections', '/library', '/teachers'],
    };
    for (const role of Object.keys(expected) as Role[]) {
      currentUser = { id: 1, name: 'Ada', email_verified_at: '2026-01-01', role };
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      expect(hrefs(page)).toEqual(expected[role]);
      expect(page.root.shadowRoot.querySelector('a[href="/register"]')).toBeNull();
    }
  });

  describe('a student\'s Up next', () => {
    const day = (offset: number) => {
      const d = new Date();
      d.setDate(d.getDate() + offset);
      const pad = (n: number) => String(n).padStart(2, '0');
      return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T00:00:00.000000Z`;
    };
    const summary = (submitted_at: string | null, score: string | null = '8.00') => ({
      id: 70, test_id: 1, assignment_id: 1, started_at: day(-1), submitted_at, score, max_score: '10.00', graded_at: null, ungraded_count: 0,
    });
    const assignment = (id: number, due_at: string | null, latest: unknown = null) => ({
      id, due_at, latest, best: null,
      test: { id, title: `Quiz ${id}`, subject: 'science', grade_level: '9-12', question_count: 10, author: { id: 2, name: 'Ms K' } },
    });
    const mount = async () => {
      currentUser = { id: 1, name: 'Ada', email_verified_at: '2026-01-01', role: 'student' };
      const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
      await page.waitForChanges();
      return page;
    };

    it('lists overdue work, this week\'s work, what comes later and recent scores', async () => {
      myAssignments.mockResolvedValue({ data: [
        assignment(1, day(-3), summary(null)),
        assignment(2, day(2)),
        assignment(3, day(30)),
        assignment(4, null),
        assignment(5, day(-5), summary(new Date().toISOString())),
      ] });
      const root = (await mount()).root.shadowRoot;
      const box = root.querySelector('.up-next');

      expect(box.querySelector('h2').textContent).toBe('Up next');
      expect(Array.from(box.querySelectorAll('h3')).map((h) => h.textContent)).toEqual(['Overdue', 'Due this week', 'Recent scores']);
      expect(box.querySelector('.overdue a').getAttribute('href')).toBe('/tests/1');
      expect(box.querySelector('.overdue').textContent).toContain('started');
      expect(box.querySelector('.this-week a').getAttribute('href')).toBe('/tests/2');
      expect(box.textContent).toContain('2 more due later');
      expect(box.querySelector('.recent a').getAttribute('href')).toBe('/attempts/70');
      expect(box.querySelector('.recent').textContent).toContain('8.00 / 10.00');
      // The shelves are still there below it.
      expect(Array.from(root.querySelectorAll('.cards a')).map((a) => a.getAttribute('href'))).toContain('/tests');
    });

    it('says when nothing is due, and points at what is open or the library', async () => {
      myAssignments.mockResolvedValue({ data: [assignment(3, day(30))] });
      let box = (await mount()).root.shadowRoot.querySelector('.up-next');
      expect(box.textContent).toContain('Nothing is due this week.');
      expect(box.querySelector('a').textContent).toBe('See all 1 open assignment');

      myAssignments.mockResolvedValue({ data: [] });
      box = (await mount()).root.shadowRoot.querySelector('.up-next');
      expect(box.querySelector('a').getAttribute('href')).toBe('/library');
    });

    it('caps each list and links the rest', async () => {
      myAssignments.mockResolvedValue({ data: [1, 2, 3, 4, 5, 6, 7].map((id) => assignment(id, day(-id))) });
      const box = (await mount()).root.shadowRoot.querySelector('.up-next');
      expect(box.querySelectorAll('.overdue li')).toHaveLength(5);
      expect(box.textContent).toContain('and 2 more on My tests');
    });

    it('says so when the assignments cannot be loaded', async () => {
      myAssignments.mockRejectedValue(new Error('offline'));
      const box = (await mount()).root.shadowRoot.querySelector('.up-next');
      expect(box.textContent).toContain('We could not load your assignments.');
    });

    it('is only for students: nobody else asks for assignments', async () => {
      for (const role of ['teacher', 'tutor', 'assistant', 'guardian', 'admin'] as Role[]) {
        currentUser = { id: 1, name: 'Ada', email_verified_at: '2026-01-01', role };
        const page = await newSpecPage({ components: [PageHome], html: '<page-home></page-home>' });
        expect(page.root.shadowRoot.querySelector('.up-next')).toBeNull();
      }
      expect(myAssignments).not.toHaveBeenCalled();
    });
  });
});

