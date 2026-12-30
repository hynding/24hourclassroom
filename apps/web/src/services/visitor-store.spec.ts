import { VISITOR_TYPES } from '@24hc/shared';
import { VISITOR_KEY, audienceOf, bandOf, countVisitor, lookFor, setVisitor, storedVisitor } from './visitor-store';

describe('visitor-store', () => {
  beforeEach(() => window.localStorage.clear());
  afterEach(() => jest.restoreAllMocks());

  it('maps every answer to an audience and, for a student, a grade band', () => {
    expect(VISITOR_TYPES.map((t) => [t.value, audienceOf(t.value), bandOf(t.value)])).toEqual([
      ['teacher', 'teacher', null],
      ['student-k-2', 'student', 'k-2'],
      ['student-3-5', 'student', '3-5'],
      ['student-6-8', 'student', '6-8'],
      ['student-9-12', 'student', '9-12'],
      ['parent', 'parent', null],
      ['browsing', null, null],
    ]);
  });

  it("gives a K-8 student their band's look and everyone else the site's", () => {
    expect(lookFor('student-k-2')).toBe('crayon');
    expect(lookFor('student-3-5')).toBe('field-trip');
    expect(lookFor('student-6-8')).toBe('graph-paper');
    for (const t of ['student-9-12', 'teacher', 'parent', 'browsing'] as const) {
      expect(lookFor(t)).toBeNull();
    }
    expect(lookFor(null)).toBeNull();
  });

  it('remembers only a known answer, announces changes and forgets on null', () => {
    const heard: unknown[] = [];
    window.addEventListener('visitor:changed', (e: CustomEvent) => heard.push(e.detail));
    setVisitor('parent');
    expect(storedVisitor()).toBe('parent');
    expect(JSON.parse(window.localStorage.getItem(VISITOR_KEY)!)).toEqual({ type: 'parent' });

    window.localStorage.setItem(VISITOR_KEY, JSON.stringify({ type: 'principal' }));
    expect(storedVisitor()).toBeNull();
    window.localStorage.setItem(VISITOR_KEY, '{oops');
    expect(storedVisitor()).toBeNull();

    setVisitor(null);
    expect(window.localStorage.getItem(VISITOR_KEY)).toBeNull();
    expect(heard).toEqual(['parent', null]);
  });

  it('counts an answer anonymously, and not at all under Do Not Track', () => {
    const fetchMock = jest.fn().mockResolvedValue({});
    (window as any).fetch = fetchMock;
    (globalThis as any).fetch = fetchMock;
    countVisitor('teacher');
    expect(fetchMock).toHaveBeenCalledTimes(1);
    const [url, init] = fetchMock.mock.calls[0];
    expect(url).toMatch(/\/api\/analytics\/visitor$/);
    expect(init).toMatchObject({ method: 'POST', credentials: 'omit' });
    expect(JSON.parse(init.body)).toEqual({ type: 'teacher' });

    Object.defineProperty(navigator, 'doNotTrack', { value: '1', configurable: true });
    countVisitor('teacher');
    delete (navigator as any).doNotTrack;
    expect(fetchMock).toHaveBeenCalledTimes(1);
  });
});
