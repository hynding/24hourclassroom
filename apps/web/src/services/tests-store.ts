import type { ApiClient } from '@24hc/api-client';
import type { LibraryFilters, Palette, TestInput, QuestionInput } from '@24hc/shared';
import { apiClient } from './profile-store';

/**
 * Thin, stateless pass-through so pages mock ONE module. Nothing is cached:
 * every test page re-fetches on load, which is what keeps a stale tab from
 * showing answers it should not.
 */
export class TestsStore {
  constructor(private readonly client: ApiClient) {}

  listTests(page?: number) { return this.client.listTests(page); }
  createTest(data: TestInput) { return this.client.createTest(data); }
  getTest(...args: Parameters<ApiClient['getTest']>) { return this.client.getTest(...args); }
  updateTest(id: number, data: TestInput) { return this.client.updateTest(id, data); }
  deleteTest(id: number) { return this.client.deleteTest(id); }
  publishTest(id: number) { return this.client.publishTest(id); }
  unpublishTest(id: number) { return this.client.unpublishTest(id); }
  copyTest(id: number) { return this.client.copyTest(id); }
  setTestComments(id: number, enabled: boolean) { return this.client.setTestComments(id, enabled); }
  listAssignments(testId: number) { return this.client.listAssignments(testId); }
  assignTest(testId: number, studentIds: number[], dueAt?: string | null) { return this.client.assignTest(testId, studentIds, dueAt); }
  unassign(testId: number, assignmentId: number) { return this.client.unassign(testId, assignmentId); }
  listTestAttempts(testId: number, page?: number) { return this.client.listTestAttempts(testId, page); }
  testGradebook(testId: number) { return this.client.testGradebook(testId); }
  myAssignments() { return this.client.myAssignments(); }
  studentAssignments(studentId: number) { return this.client.studentAssignments(studentId); }
  getStudentLook(studentId: number) { return this.client.getStudentLook(studentId); }
  setStudentLook(studentId: number, look: Palette | null) { return this.client.setStudentLook(studentId, look); }
  myAttempts() { return this.client.myAttempts(); }
  startAttempt(testId: number) { return this.client.startAttempt(testId); }
  getAttempt(id: number) { return this.client.getAttempt(id); }
  saveAttempt(...args: Parameters<ApiClient['saveAttempt']>) { return this.client.saveAttempt(...args); }
  checkStep(before: string, after: string) { return this.client.checkStep(before, after); }
  submitAttempt(id: number) { return this.client.submitAttempt(id); }
  gradingQueue(page?: number) { return this.client.gradingQueue(page); }
  gradeAnswer(...args: Parameters<ApiClient['gradeAnswer']>) { return this.client.gradeAnswer(...args); }
  library(filters: LibraryFilters = {}) { return this.client.library(filters); }
  uploadFigure(file: File) { return this.client.uploadFigure(file); }
  previewQuestion(question: QuestionInput) { return this.client.previewQuestion(question); }
}

export const testsStore = new TestsStore(apiClient);
