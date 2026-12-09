import type { ApiClient } from '@24hc/api-client';
import type { ClassInput } from '@24hc/shared';
import { apiClient } from './profile-store';

/**
 * Thin, stateless pass-through so pages mock ONE module (the same reason
 * tests-store.ts exists). Nothing is cached: a roster changes whenever a
 * student types the code.
 */
export class ClassesStore {
  constructor(private readonly client: ApiClient) {}

  listClasses() { return this.client.listClasses(); }
  createClass(input: ClassInput) { return this.client.createClass(input); }
  getClass(id: number) { return this.client.getClass(id); }
  updateClass(id: number, input: Partial<ClassInput>) { return this.client.updateClass(id, input); }
  deleteClass(id: number) { return this.client.deleteClass(id); }
  rotateCode(id: number) { return this.client.rotateClassCode(id); }
  joinClass(code: string) { return this.client.joinClass(code); }
  leaveClass(id: number) { return this.client.leaveClass(id); }
  removeStudent(id: number, studentId: number) { return this.client.removeClassStudent(id, studentId); }
  assignTest(id: number, testId: number, dueAt?: string | null) { return this.client.assignToClass(id, { test_id: testId, due_at: dueAt }); }
  assignCourse(id: number, courseId: number) { return this.client.assignToClass(id, { course_id: courseId }); }
  setDue(id: number, assignmentId: number, dueAt: string | null) { return this.client.setClassAssignmentDue(id, assignmentId, dueAt); }
  unassign(id: number, assignmentId: number) { return this.client.unassignFromClass(id, assignmentId); }
  unassignCourse(id: number, courseId: number) { return this.client.unassignCourseFromClass(id, courseId); }
  gradebook(id: number) { return this.client.classGradebook(id); }
}

export const classesStore = new ClassesStore(apiClient);
