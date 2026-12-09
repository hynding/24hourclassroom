import { newSpecPage } from '@stencil/core/testing';

const connections = jest.fn();
const getTest = jest.fn();
const listAssignments = jest.fn();
const assignTest = jest.fn();
const unassign = jest.fn();
jest.mock('../../services/profile-store', () => ({ profileStore: { connections: (...a: unknown[]) => connections(...a) } }));
jest.mock('../../services/tests-store', () => ({
  testsStore: {
    getTest: (...a: unknown[]) => getTest(...a),
    listAssignments: (...a: unknown[]) => listAssignments(...a),
    assignTest: (...a: unknown[]) => assignTest(...a),
    unassign: (...a: unknown[]) => unassign(...a),
  },
}));
const listClasses = jest.fn().mockResolvedValue({ data: [] });
const assignClassTest = jest.fn();
jest.mock('../../services/classes-store', () => ({
  classesStore: {
    listClasses: (...a: unknown[]) => listClasses(...a),
    assignTest: (...a: unknown[]) => assignClassTest(...a),
  },
}));
jest.mock('../../services/navigate', () => ({ navigate: jest.fn() }));
jest.mock('../../services/session-recovery', () => ({ recoverFromExpiredSession: () => false }));

import { PageTestAssign } from './page-test-assign';

const mount = async () => {
  getTest.mockResolvedValue({ id: 5, title: 'Cells', is_author: true, questions: [] });
  connections.mockResolvedValue({ data: [
    { id: 1, user: { id: 20, name: 'Sam', role: 'student' } },
    { id: 2, user: { id: 21, name: 'Ms Other', role: 'teacher' } },
    { id: 3, user: { id: 22, name: 'Ali', role: 'student' } },
  ] });
  listAssignments.mockResolvedValue({ data: [{ id: 9, student: { id: 22, name: 'Ali' }, due_at: null, latest: null, best: null }] });
  const page = await newSpecPage({ components: [PageTestAssign], html: '<page-test-assign test-id="5"></page-test-assign>' });
  await page.waitForChanges();
  return page;
};

describe('page-test-assign', () => {
  beforeEach(() => { assignTest.mockReset(); unassign.mockReset(); listAssignments.mockClear(); });

  it('lists only student connections that are not yet assigned, and current assignments', async () => {
    const page = await mount();
    const text = page.root.shadowRoot.textContent;
    expect(text).toContain('Sam');
    expect(text).not.toContain('Ms Other');
    expect(page.root.shadowRoot.querySelectorAll('input[type="checkbox"]')).toHaveLength(1);
    expect(text).toContain('Ali'); // already assigned, in the assigned list
  });

  it('assigns the checked students and shows per-id results', async () => {
    assignTest.mockResolvedValue({ results: [{ id: 20, status: 'assigned' }] });
    const page = await mount();
    const cmp = page.rootInstance as PageTestAssign;
    cmp.selected = new Set([20]);
    cmp.dueAt = '2026-10-01';
    await cmp.assign();
    await page.waitForChanges();
    expect(assignTest).toHaveBeenCalledWith(5, [20], '2026-10-01');
    expect(page.root.shadowRoot.textContent).toContain('1 assigned');
    expect(listAssignments).toHaveBeenCalledTimes(2);
  });

  it('leaves an existing due date alone when the date field is empty', async () => {
    assignTest.mockResolvedValue({ results: [{ id: 20, status: 'assigned' }] });
    const page = await mount();
    const cmp = page.rootInstance as PageTestAssign;
    cmp.selected = new Set([20]);
    cmp.dueAt = '';
    await cmp.assign();
    // undefined, not null: null CLEARS the due date server-side, so a
    // re-assign made without retyping the date would wipe it.
    expect(assignTest).toHaveBeenCalledWith(5, [20], undefined);
  });

  it('unassigns from the assigned list', async () => {
    unassign.mockResolvedValue(undefined);
    const page = await mount();
    const cmp = page.rootInstance as PageTestAssign;
    await cmp.remove(9);
    expect(unassign).toHaveBeenCalledWith(5, 9);
  });

  it('assigns the test to checked classes with the due date, and reports a class that already had it', async () => {
    listClasses.mockResolvedValueOnce({ data: [
      { id: 7, name: 'Period 1', grade_level: null, join_code: 'ABCDEFGH', join_open: true, student_count: 25, assignment_count: 0 },
      { id: 8, name: 'Period 2', grade_level: null, join_code: 'JKMNPQRS', join_open: true, student_count: 1, assignment_count: 3 },
    ] });
    const { ApiError } = jest.requireActual('@24hc/api-client');
    assignClassTest.mockReset();
    assignClassTest.mockResolvedValueOnce({ tests: 1, students: 25 });
    assignClassTest.mockRejectedValueOnce(new ApiError(422, 'This class already has this test.'));
    const page = await mount();
    const text = page.root.shadowRoot.textContent;
    expect(text).toContain('Period 1');
    expect(text).toContain('25 students');
    expect(text).toContain('1 student');
    const cmp = page.rootInstance as PageTestAssign;
    cmp.selectedClasses = new Set([7, 8]);
    cmp.dueAt = '2026-12-20';
    await cmp.assign();
    await page.waitForChanges();
    expect(assignClassTest).toHaveBeenCalledWith(7, 5, '2026-12-20');
    expect(assignClassTest).toHaveBeenCalledWith(8, 5, '2026-12-20');
    expect(assignTest).not.toHaveBeenCalled();
    expect(page.root.shadowRoot.textContent).toContain('Assigned to Period 1.');
    expect(page.root.shadowRoot.textContent).toContain('Period 2 already had it');
  });
});
