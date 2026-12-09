import { newSpecPage } from '@stencil/core/testing';

const listClasses = jest.fn();
const createClass = jest.fn();
const joinClass = jest.fn();
const leaveClass = jest.fn();
const navigateMock = jest.fn();
let currentUser: unknown = null;
jest.mock('../../services/classes-store', () => ({
  classesStore: {
    listClasses: (...a: unknown[]) => listClasses(...a),
    createClass: (...a: unknown[]) => createClass(...a),
    joinClass: (...a: unknown[]) => joinClass(...a),
    leaveClass: (...a: unknown[]) => leaveClass(...a),
  },
}));
jest.mock('../../services/auth-store', () => ({
  authStore: { get currentUser() { return currentUser; }, load: async () => currentUser },
}));
jest.mock('../../services/navigate', () => ({ navigate: (...a: unknown[]) => navigateMock(...a) }));
jest.mock('../../services/session-recovery', () => ({ recoverFromExpiredSession: () => false }));

import { ApiError } from '@24hc/api-client';
import { PageClasses } from './page-classes';

const mount = async () => {
  const page = await newSpecPage({ components: [PageClasses], html: '<page-classes></page-classes>' });
  await page.waitForChanges();
  return page;
};

describe('page-classes', () => {
  beforeEach(() => {
    [listClasses, createClass, joinClass, leaveClass, navigateMock].forEach((m) => m.mockReset());
    currentUser = null;
  });

  it('lists a teacher\'s classes with counts and code, and makes a new one', async () => {
    currentUser = { id: 1, role: 'teacher' };
    listClasses.mockResolvedValue({ data: [
      { id: 4, name: 'Period 3', grade_level: '9-12', join_code: 'ABCDEFGH', join_open: true, student_count: 2, assignment_count: 1 },
      { id: 5, name: 'Period 5', grade_level: null, join_code: 'JKMNPQRS', join_open: false, student_count: 1, assignment_count: 0 },
    ] });
    const page = await mount();
    const text = page.root.shadowRoot.textContent;
    expect(text).toContain('9-12 · 2 students · 1 test assigned · code ABCD EFGH');
    expect(text).toContain('1 student · 0 tests assigned · joining closed');
    expect(page.root.shadowRoot.querySelector('a[href="/classes/4"]')).not.toBeNull();
    expect(page.root.shadowRoot.textContent).not.toContain('Join a class');

    createClass.mockResolvedValue({ id: 9 });
    const cmp = page.rootInstance as PageClasses;
    cmp.name = '  Homeroom ';
    cmp.grade = 'grade-3';
    await (cmp as unknown as { create(): Promise<void> }).create();
    expect(createClass).toHaveBeenCalledWith({ name: 'Homeroom', grade_level: 'grade-3' });
    expect(navigateMock).toHaveBeenCalledWith('/classes/9');
  });

  it('lets a tutor teach classes too', async () => {
    currentUser = { id: 1, role: 'tutor' };
    listClasses.mockResolvedValue({ data: [] });
    const page = await mount();
    expect(page.root.shadowRoot.textContent).toContain('New class');
  });

  it('lets a student join with a code and lists their classes without a roster', async () => {
    currentUser = { id: 2, role: 'student' };
    listClasses.mockResolvedValueOnce({ data: [] });
    const page = await mount();
    expect(page.root.shadowRoot.textContent).toContain('You are not in a class yet.');
    expect(page.root.shadowRoot.textContent).not.toContain('New class');

    joinClass.mockResolvedValue({ id: 4, name: 'Period 3', grade_level: null, teacher: { id: 1, name: 'Ms K' }, joined: true });
    listClasses.mockResolvedValueOnce({ data: [{ id: 4, name: 'Period 3', grade_level: 'grade-3', teacher: { id: 1, name: 'Ms K' }, joined_at: '2026-12-09T10:00:00Z' }] });
    const cmp = page.rootInstance as PageClasses;
    cmp.code = 'abcd efgh';
    await (cmp as unknown as { join(): Promise<void> }).join();
    await page.waitForChanges();
    expect(joinClass).toHaveBeenCalledWith('abcd efgh');
    const text = page.root.shadowRoot.textContent;
    expect(text).toContain('You joined Period 3 with Ms K.');
    expect(text).toContain('Grade 3 · Ms K');
  });

  it('says a missed code plainly', async () => {
    currentUser = { id: 2, role: 'student' };
    listClasses.mockResolvedValue({ data: [] });
    joinClass.mockRejectedValue(new ApiError(404, 'Not Found'));
    const page = await mount();
    const cmp = page.rootInstance as PageClasses;
    cmp.code = 'nope';
    await (cmp as unknown as { join(): Promise<void> }).join();
    await page.waitForChanges();
    expect(page.root.shadowRoot.textContent).toContain('That code did not match an open class.');
  });

  it('asks no API for anyone who neither teaches nor joins classes', async () => {
    for (const role of ['guardian', 'assistant', 'admin']) {
      currentUser = { id: 3, role };
      const page = await mount();
      expect(page.root.shadowRoot.textContent).toContain('Classes are for teachers');
    }
    expect(listClasses).not.toHaveBeenCalled();
  });
});
