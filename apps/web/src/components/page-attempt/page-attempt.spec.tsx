import { newSpecPage } from '@stencil/core/testing';
import { ApiError } from '@24hc/api-client';

const getAttempt = jest.fn();
const saveAttempt = jest.fn();
const submitAttempt = jest.fn();
jest.mock('../../services/tests-store', () => ({
  testsStore: { getAttempt: (...a: unknown[]) => getAttempt(...a), saveAttempt: (...a: unknown[]) => saveAttempt(...a), submitAttempt: (...a: unknown[]) => submitAttempt(...a) },
}));
jest.mock('../../services/navigate', () => ({ navigate: jest.fn() }));
jest.mock('../../services/session-recovery', () => ({ recoverFromExpiredSession: () => false }));
const me: { value: { id: number; role: string } | null } = { value: null };
jest.mock('../../services/auth-store', () => ({ authStore: { get currentUser() { return me.value; } } }));

import { PageAttempt } from './page-attempt';
import { RichText } from '../rich-text/rich-text';

// Text across shadow boundaries: a parent's `shadowRoot.textContent` stops
// at a child's shadow root, and every prompt now renders inside <rich-text>.
const deepText = (node: Node): string => {
  if (node.nodeType === 3) {
    return node.textContent ?? '';
  }
  const root = (node as Element).shadowRoot ?? node;
  return Array.from(root.childNodes).map(deepText).join('');
};

const open = {
  id: 7, test_id: 5, assignment_id: null, started_at: '', submitted_at: null, score: null, max_score: null, graded_at: null, ungraded_count: 0,
  student: { id: 3, name: 'Sam' }, test: { id: 5, title: 'Cells', subject: 'science', grade_level: '6-8' },
  questions: [
    { id: 10, position: 0, type: 'multiple_choice', prompt: 'Powerhouse?', options: ['Nucleus', 'Mitochondria'], points: 1, partial_credit: false, response: null },
    { id: 11, position: 1, type: 'multi_select', prompt: 'Organelles?', options: ['Ribosome', 'Car', 'Golgi'], points: 2, partial_credit: true, response: [0] },
    { id: 12, position: 2, type: 'true_false', prompt: 'Cells divide.', options: null, points: 1, partial_credit: false, response: null },
    { id: 13, position: 3, type: 'short_answer', prompt: 'Why?', options: null, points: 2, partial_credit: false, response: 'energy' },
    { id: 14, position: 4, type: 'numeric', prompt: 'How many?', options: null, points: 1, partial_credit: false, response: null },
    { id: 15, position: 5, type: 'fill_blank', prompt: 'The ____ makes ATP.', options: null, points: 1, partial_credit: false, auto_grade: true, response: null },
    { id: 16, position: 6, type: 'long_answer', prompt: 'Explain respiration.', options: null, points: 6, partial_credit: false, response: null },
  ],
};

const mount = async (attempt: unknown) => {
  getAttempt.mockResolvedValue(attempt);
  const page = await newSpecPage({ components: [PageAttempt, RichText], html: '<page-attempt attempt-id="7"></page-attempt>' });
  await page.waitForChanges();
  return page;
};

// A manually-resolved promise so a test can hold a saveAttempt() call open
// while it drives further state changes, then resolve it on its own schedule.
const deferred = <T,>() => {
  let resolve!: (value: T) => void;
  const promise = new Promise<T>((res) => {
    resolve = res;
  });
  return { promise, resolve };
};

// Pumps the microtask queue without touching fake timers, so an in-progress
// chain of `await`s (not gated on any timer) gets a chance to settle before
// an assertion inspects an intermediate state.
const tick = async (times = 10) => {
  for (let i = 0; i < times; i++) {
    await Promise.resolve();
  }
};

describe('page-attempt', () => {
  // Fake timers are switched on AFTER mount in the tests that need them:
  // newSpecPage/waitForChanges must run on real timers.
  beforeEach(() => { getAttempt.mockReset(); saveAttempt.mockReset().mockResolvedValue(open); submitAttempt.mockReset(); });
  afterEach(() => jest.useRealTimers());

  it('renders one input per type with saved responses and never shows answers', async () => {
    const page = await mount(open);
    const root = page.root.shadowRoot;
    expect(root.querySelectorAll('input[type="radio"]')).toHaveLength(2 + 2); // MC + true/false
    expect(root.querySelectorAll('input[type="checkbox"]')).toHaveLength(3);
    // Options are shuffled per attempt (option-order.ts), so find them by text.
    const boxes = Array.from(root.querySelectorAll('label')).filter((l) => l.querySelector('input[type="checkbox"]'));
    const checked = boxes.filter((l) => (l.querySelector('input') as HTMLInputElement).checked).map((l) => l.textContent?.trim());
    expect(checked).toEqual(['Ribosome']);
    expect((root.querySelector('input[type="text"]') as HTMLInputElement).value).toBe('energy');
    expect(root.querySelector('input.numeric-answer')).not.toBeNull();
    // fill_blank: the ____ stays in the prompt and a capped input sits beneath it.
    expect(deepText(root)).toContain('The ____ makes ATP.');
    expect(root.querySelector('input[type="text"][maxlength="100"]')).not.toBeNull();
    expect(root.querySelectorAll('input[type="text"]:not(.numeric-answer)')).toHaveLength(2); // short answer + blank
    expect(root.querySelector('textarea[maxlength="10000"]')).not.toBeNull();
    expect(root.querySelector('textarea').getAttribute('rows')).toBe('8');
    expect(root.textContent).not.toContain('Correct answer');
  });

  it('renders a stimulus once for the questions that share it, both while taking and in the review', async () => {
    const shared = { ...open, questions: [
      { ...open.questions[0], stimulus: 'Read the passage.' },
      { ...open.questions[1], stimulus: 'Read the passage.' },
      { ...open.questions[2], stimulus: null },
      { ...open.questions[3], stimulus: 'A different one.' },
    ] };
    const page = await mount(shared);
    const root = page.root.shadowRoot;
    expect(root.querySelectorAll('.stimulus')).toHaveLength(2);
    expect(deepText(root.querySelector('.stimulus'))).toContain('Read the passage.');

    submitAttempt.mockResolvedValue({ ...shared, submitted_at: '2026-09-02', score: '0.00', max_score: '6.00', questions: shared.questions.map((q) => ({ ...q, answer: null, awarded: '0.00', graded_answer: { answer: null, points: q.points } })) });
    window.confirm = () => true;
    await (page.rootInstance as PageAttempt).submit();
    await page.waitForChanges();
    expect(root.querySelectorAll('.review .stimulus')).toHaveLength(2);
  });

  it('shows the options in the same shuffled order while answering and in the review, recording authored indices', async () => {
    const many = { ...open, questions: [{ id: 20, position: 0, type: 'multiple_choice', prompt: 'Pick', options: ['A0', 'B1', 'C2', 'D3', 'E4'], points: 1, partial_credit: false, response: null }] };
    const page = await mount(many);
    const root = page.root.shadowRoot;
    const shown = Array.from(root.querySelectorAll('label')).map((l) => l.textContent?.trim());
    expect([...shown].sort()).toEqual(['A0', 'B1', 'C2', 'D3', 'E4']);

    // Clicking what is shown first records that option's authored index.
    (root.querySelector('input[type="radio"]') as HTMLInputElement).dispatchEvent(new Event('change'));
    expect((page.rootInstance as PageAttempt).responses[20]).toBe(Number(shown[0]!.slice(1)));

    const again = await mount(many);
    expect(Array.from(again.root.shadowRoot.querySelectorAll('label')).map((l) => l.textContent?.trim())).toEqual(shown);
  });

  it('shows each option with its rationale in the review when rationales are present', async () => {
    const submitted = { ...open, submitted_at: '2026-09-02', score: '0.00', max_score: '7.00', ungraded_count: 0, questions: [
      { ...open.questions[0], response: 0, answer: 1, option_explanations: ['The nucleus holds DNA.', 'Mitochondria make ATP.'], answer_id: 1, awarded: '0.00', graded_answer: { answer: 1, points: 1 } },
      { ...open.questions[1], response: [0, 1], answer: [0, 2], option_explanations: ['', 'Not an organelle.', null], answer_id: 2, awarded: '0.00', graded_answer: { answer: [0, 2], points: 2 } },
      { ...open.questions[5], response: 'mitochondrion', answer: ['mitochondria', 'mitochondrion'], answer_id: 3, awarded: '1.00', graded_answer: { answer: ['mitochondria', 'mitochondrion'], points: 1 } },
      { ...open.questions[6], response: 'Glucose in,\nATP out.', answer: 'Model.', answer_id: 4, awarded: null, graded_answer: { answer: 'Model.', points: 6 } },
    ] };
    submitAttempt.mockResolvedValue(submitted);
    const page = await mount(open);
    window.confirm = () => true;
    await (page.rootInstance as PageAttempt).submit();
    await page.waitForChanges();
    const root = page.root.shadowRoot;
    const lists = root.querySelectorAll('.review .explained');
    expect(lists).toHaveLength(2);
    // Shuffled per attempt: each option keeps its own marks and rationale, wherever it lands.
    const option = (list: Element, text: string) => Array.from(list.querySelectorAll('li')).find((li) => li.querySelector('.option-text')?.textContent === text)!;
    const nucleus = option(lists[0], 'Nucleus');
    const mito = option(lists[0], 'Mitochondria');
    expect(nucleus.classList.contains('picked')).toBe(true);
    expect(nucleus.classList.contains('correct')).toBe(false);
    expect(mito.classList.contains('correct')).toBe(true);
    expect(mito.classList.contains('picked')).toBe(false);
    expect(deepText(mito)).toContain('Mitochondria make ATP.');
    // Empty and null rationales render nothing beneath the option.
    expect(option(lists[1], 'Ribosome').querySelector('.rationale')).toBeNull();
    expect(option(lists[1], 'Golgi').querySelector('.rationale')).toBeNull();
    expect(deepText(option(lists[1], 'Car'))).toContain('Not an organelle.');
    // Written answers keep their line breaks via the pre-wrap class.
    const responses = root.querySelectorAll('.review .response');
    expect(responses).toHaveLength(2);
    expect(responses[1].textContent).toBe('Glucose in,\nATP out.');
    expect(root.textContent).toContain('Correct answer: mitochondria / mitochondrion');
    expect(root.textContent).toContain('Model answer: Model.');
  });

  it('says "(skipped)" on an unanswered item whose options carry rationales', async () => {
    const submitted = { ...open, submitted_at: '2026-09-02', score: '0.00', max_score: '3.00', ungraded_count: 0, questions: [
      { ...open.questions[0], response: null, answer: 1, option_explanations: ['The nucleus holds DNA.', 'Mitochondria make ATP.'], answer_id: 1, awarded: '0.00', graded_answer: { answer: 1, points: 1 } },
      { ...open.questions[1], response: [], answer: [0, 2], option_explanations: ['A.', 'B.', 'C.'], answer_id: 2, awarded: '0.00', graded_answer: { answer: [0, 2], points: 2 } },
    ] };
    submitAttempt.mockResolvedValue(submitted);
    const page = await mount(open);
    window.confirm = () => true;
    await (page.rootInstance as PageAttempt).submit();
    await page.waitForChanges();

    const items = page.root.shadowRoot.querySelectorAll('.review > li');
    expect(items).toHaveLength(2);
    for (const item of Array.from(items)) {
      expect(item.querySelector('.explained')).not.toBeNull();
      expect(item.querySelector('.picked')).toBeNull();
      expect(item.textContent).toContain('Your answer: (skipped)');
    }
  });

  it('names the student, not "you", when a guardian reads a connected student\'s review', async () => {
    const submitted = { ...open, submitted_at: '2026-09-02', score: '1.00', max_score: '3.00', ungraded_count: 0, questions: [
      { ...open.questions[0], response: 1, answer: 1, option_explanations: ['The nucleus holds DNA.', 'Mitochondria make ATP.'], answer_id: 1, awarded: '1.00', graded_answer: { answer: 1, points: 1 } },
      { ...open.questions[3], response: 'energy', answer: 'ATP', answer_id: 2, awarded: '0.00', graded_answer: { answer: 'ATP', points: 2 } },
    ] };
    me.value = { id: 99, role: 'guardian' };
    try {
      const page = await mount(submitted);
      const root = page.root.shadowRoot;
      const text = root.textContent;
      expect(text).toContain("Sam's submitted attempt");
      expect(text).toContain("(Sam's answer)");
      expect(text).toContain("Sam's answer:");
      expect(text).not.toContain('Your answer');
      expect(root.querySelector('a[href="/students/3"]')).not.toBeNull();
      expect(root.querySelector('button.btn-primary')).toBeNull();
    } finally {
      me.value = null;
    }
  });

  it('debounces autosave 2s after the last change and sends every response', async () => {
    const page = await mount(open);
    jest.useFakeTimers();
    const cmp = page.rootInstance as PageAttempt;
    cmp.setResponse(10, 1);
    cmp.setResponse(14, 4);
    jest.advanceTimersByTime(1500);
    expect(saveAttempt).not.toHaveBeenCalled();
    jest.advanceTimersByTime(600);
    expect(saveAttempt).toHaveBeenCalledTimes(1);
    expect(saveAttempt).toHaveBeenCalledWith(7, { 10: 1, 11: [0], 13: 'energy', 14: 4 });
  });

  it('flushes the pending autosave when the page is disposed inside the debounce window', async () => {
    const page = await mount(open);
    jest.useFakeTimers();
    const cmp = page.rootInstance as PageAttempt;
    cmp.setResponse(10, 1);
    expect(saveAttempt).not.toHaveBeenCalled(); // still inside the 2s debounce

    page.root.remove(); // navigating away before the timer fires

    // disconnectedCallback used to only clearTimeout(), dropping the edit.
    expect(saveAttempt).toHaveBeenCalledTimes(1);
    expect(saveAttempt).toHaveBeenCalledWith(7, { 10: 1, 11: [0], 13: 'energy' });
  });

  it('swallows a 429 on autosave and retries on the next change', async () => {
    saveAttempt.mockRejectedValueOnce(new ApiError(429, 'slow down')).mockResolvedValue(open);
    const page = await mount(open);
    jest.useFakeTimers();
    const cmp = page.rootInstance as PageAttempt;
    cmp.setResponse(10, 0);
    jest.advanceTimersByTime(2100);
    await Promise.resolve();
    expect(page.root.shadowRoot.textContent).not.toContain('slow down');
    cmp.setResponse(10, 1);
    jest.advanceTimersByTime(2100);
    expect(saveAttempt).toHaveBeenCalledTimes(2);
  });

  it('keeps a change made during an in-flight save', async () => {
    const first = deferred<typeof open>();
    saveAttempt.mockReset().mockReturnValueOnce(first.promise).mockResolvedValue(open);
    const page = await mount(open);
    jest.useFakeTimers();
    const cmp = page.rootInstance as PageAttempt;
    cmp.setResponse(10, 0);
    jest.advanceTimersByTime(2100); // flush starts; saveAttempt is in flight
    cmp.setResponse(10, 1); // an edit lands while the first save is pending
    first.resolve(open);
    await Promise.resolve();
    await Promise.resolve();
    jest.advanceTimersByTime(2100);
    await Promise.resolve();
    expect(saveAttempt).toHaveBeenCalledTimes(2);
    expect(saveAttempt).toHaveBeenLastCalledWith(7, expect.objectContaining({ 10: 1 }));
  });

  it('submit waits for an in-flight save and does not double-send', async () => {
    const first = deferred<typeof open>();
    saveAttempt.mockReset().mockReturnValueOnce(first.promise).mockResolvedValue(open);
    submitAttempt.mockResolvedValue(open);
    const page = await mount(open);
    // newSpecPage resets the mock window (win.close()), which strips any
    // override set before mount -- so confirm is stubbed after, as elsewhere.
    window.confirm = () => true;
    jest.useFakeTimers();
    const cmp = page.rootInstance as PageAttempt;
    cmp.setResponse(10, 1);
    jest.advanceTimersByTime(2100); // flush starts; saveAttempt is in flight
    const submitPromise = cmp.submit();
    first.resolve(open);
    await submitPromise;
    expect(saveAttempt).toHaveBeenCalledTimes(1);
    expect(submitAttempt.mock.invocationCallOrder[0]).toBeGreaterThan(saveAttempt.mock.invocationCallOrder[0]);
  });

  it('sends at most one follow-on save when two flush() callers wait on the same in-flight request', async () => {
    const first = deferred<typeof open>();
    const second = deferred<typeof open>();
    saveAttempt.mockReset().mockReturnValueOnce(first.promise).mockReturnValueOnce(second.promise).mockResolvedValue(open);
    submitAttempt.mockResolvedValue(open);
    const page = await mount(open);
    // newSpecPage resets the mock window (win.close()), which strips any
    // override set before mount -- so confirm is stubbed after, as elsewhere.
    window.confirm = () => true;
    jest.useFakeTimers();
    const cmp = page.rootInstance as PageAttempt;

    cmp.setResponse(10, 0);
    jest.advanceTimersByTime(2100); // first save (D1) in flight
    cmp.setResponse(10, 1);
    jest.advanceTimersByTime(2100); // the debounced flush becomes waiter #1 on D1

    const submitPromise = cmp.submit(); // submit()'s flush becomes waiter #2 on D1

    first.resolve(open);
    await tick();
    // Both waiters woke on the same settlement: exactly one of them should
    // have started a follow-on save (the second joins it instead of firing
    // its own), not two.
    expect(saveAttempt).toHaveBeenCalledTimes(2);

    second.resolve(open);
    await submitPromise;
    expect(saveAttempt).toHaveBeenCalledTimes(2);
    expect(submitAttempt).toHaveBeenCalledTimes(1);
    expect(submitAttempt.mock.invocationCallOrder[0]).toBeGreaterThan(saveAttempt.mock.invocationCallOrder[1]);
  });

  it('submits after a flush and renders the review with answers and explanations', async () => {
    const submitted = { ...open, submitted_at: '2026-09-02', score: '2.00', max_score: '7.00', ungraded_count: 1, questions: [
      { ...open.questions[0], response: 1, answer: 1, explanation: 'ATP.', answer_id: 1, awarded: '1.00', graded_answer: { answer: 1, points: 1 } },
      { ...open.questions[3], response: 'energy', answer: 'ATP', answer_id: 2, awarded: null, graded_answer: { answer: 'ATP', points: 2 } },
    ] };
    submitAttempt.mockResolvedValue(submitted);
    const page = await mount(open);
    // Stencil's newSpecPage resets the mock window (win.close()), which
    // strips any override set before mount -- so confirm is stubbed after.
    window.confirm = () => true;
    const cmp = page.rootInstance as PageAttempt;
    cmp.setResponse(10, 1);
    await cmp.submit();
    await page.waitForChanges();
    expect(saveAttempt).toHaveBeenCalledTimes(1);
    expect(submitAttempt).toHaveBeenCalledWith(7);
    const text = deepText(page.root.shadowRoot);
    expect(text).toContain('2.00 / 7.00');
    expect(text).toContain('1 answer awaiting grading');
    expect(text).toContain('ATP.');
    expect(text).toContain('Correct answer: ATP');
  });

  it('reloads the attempt on a 409 submit', async () => {
    submitAttempt.mockRejectedValue(new ApiError(409, 'already'));
    const page = await mount(open);
    // See the note in the previous test: confirm must be stubbed after mount.
    window.confirm = () => true;
    getAttempt.mockResolvedValue({ ...open, submitted_at: '2026-09-02', score: '1.00', max_score: '7.00', questions: [] });
    await (page.rootInstance as PageAttempt).submit();
    expect(getAttempt).toHaveBeenCalledTimes(2);
  });
});
