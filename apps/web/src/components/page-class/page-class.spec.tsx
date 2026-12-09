import { newSpecPage } from '@stencil/core/testing';

const getClass = jest.fn();
const assignCourse = jest.fn();
const setDue = jest.fn();
const removeStudent = jest.fn();
const listCourses = jest.fn();
jest.mock('../../services/classes-store', () => ({
  classesStore: {
    getClass: (...a: unknown[]) => getClass(...a),
    assignCourse: (...a: unknown[]) => assignCourse(...a),
    setDue: (...a: unknown[]) => setDue(...a),
    removeStudent: (...a: unknown[]) => removeStudent(...a),
  },
}));
jest.mock('../../services/courses-store', () => ({ coursesStore: { listCourses: (...a: unknown[]) => listCourses(...a) } }));
jest.mock('../../services/navigate', () => ({ navigate: jest.fn() }));
jest.mock('../../services/session-recovery', () => ({ recoverFromExpiredSession: () => false }));

import { ApiError } from '@24hc/api-client';
import { PageClass } from './page-class';

const detail = {
  id: 4,
  name: 'Period 3',
  grade_level: '9-12',
  join_code: 'ABCDEFGH',
  join_open: true,
  students: [
    { id: 20, name: 'Ada', joined_at: '2026-12-01T10:00:00Z' },
    { id: 21, name: 'Bo', joined_at: '2026-12-02T10:00:00Z' },
  ],
  assignments: [
    { id: 7, test: { id: 30, title: 'Week 1 quiz', question_count: 10 }, course: { id: 3, title: 'AP Biology' }, due_at: null, submitted_count: 1 },
    { id: 8, test: { id: 31, title: 'Cells', question_count: 5 }, course: null, due_at: '2026-12-20T00:00:00Z', submitted_count: 0 },
  ],
};

const mount = async () => {
  getClass.mockResolvedValue(detail);
  listCourses.mockResolvedValue({
    data: [
      { id: 3, title: 'AP Biology', test_count: 40 },
      { id: 6, title: 'Readings only', test_count: 0 },
    ],
    meta: { current_page: 1, last_page: 1, per_page: 15, total: 2 },
  });
  const page = await newSpecPage({ components: [PageClass], html: '<page-class class-id="4"></page-class>' });
  await page.waitForChanges();
  return page;
};

describe('page-class', () => {
  beforeEach(() => {
    [getClass, assignCourse, setDue, removeStudent, listCourses].forEach((m) => m.mockReset());
  });

  it('shows the code, the roster and what is assigned, with progress', async () => {
    const page = await mount();
    const root = page.root.shadowRoot;
    const text = root.textContent;
    expect(text).toContain('ABCD EFGH');
    expect(text).toContain('Students (2)');
    expect(text).toContain('Ada');
    expect(text).toContain('AP Biology · 1 of 2 submitted · no due date');
    expect(text).toContain('0 of 2 submitted · due');
    expect(root.querySelector('a[href="/tests/30/results"]')).not.toBeNull();
    // Only courses with tests are offered.
    const options = Array.from(root.querySelectorAll('select option')).map((o) => o.textContent);
    expect(options).toContain('AP Biology (40 tests)');
    expect(options.join()).not.toContain('Readings only');
    expect(text).toContain('Download gradebook (CSV)');
  });

  it('assigns a course and saves a due date', async () => {
    const page = await mount();
    const cmp = page.rootInstance as PageClass;
    assignCourse.mockResolvedValue({ tests: 40, students: 2 });
    cmp.courseId = '3';
    await (cmp as unknown as { assignCourse(): Promise<void> }).assignCourse();
    await page.waitForChanges();
    expect(assignCourse).toHaveBeenCalledWith(4, 3);
    expect(page.root.shadowRoot.textContent).toContain('Assigned 40 tests to the class.');

    cmp.dues = { ...cmp.dues, 7: '2027-01-15' };
    await (cmp as unknown as { saveDue(a: unknown): Promise<void> }).saveDue(detail.assignments[0]);
    expect(setDue).toHaveBeenCalledWith(4, 7, '2027-01-15');
    cmp.dues = { ...cmp.dues, 8: '' };
    await (cmp as unknown as { saveDue(a: unknown): Promise<void> }).saveDue(detail.assignments[1]);
    expect(setDue).toHaveBeenCalledWith(4, 8, null);
  });

  it('removes a student only after asking', async () => {
    const page = await mount();
    const cmp = page.rootInstance as PageClass;
    window.confirm = jest.fn(() => false);
    await (cmp as unknown as { removeStudent(s: unknown): Promise<void> }).removeStudent(detail.students[0]);
    expect(removeStudent).not.toHaveBeenCalled();
    window.confirm = jest.fn(() => true);
    await (cmp as unknown as { removeStudent(s: unknown): Promise<void> }).removeStudent(detail.students[0]);
    expect(removeStudent).toHaveBeenCalledWith(4, 20);
  });

  it('is not found for anyone but the owner', async () => {
    getClass.mockRejectedValue(new ApiError(404, 'Not Found'));
    const page = await newSpecPage({ components: [PageClass], html: '<page-class class-id="4"></page-class>' });
    await page.waitForChanges();
    expect(page.root.shadowRoot.textContent).toContain('Class not found');
  });
});
