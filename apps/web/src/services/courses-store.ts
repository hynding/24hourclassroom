import type { ApiClient } from '@24hc/api-client';
import type { CourseInput, LibraryFilters } from '@24hc/shared';
import { apiClient } from './profile-store';

/**
 * Thin, stateless pass-through so pages mock ONE module (the same reason
 * tests-store.ts exists). Nothing is cached: a course's visibility, and
 * which of its items a visitor may see, can change under the viewer.
 */
export class CoursesStore {
  constructor(private readonly client: ApiClient) {}

  listCourses(page?: number) { return this.client.listCourses(page); }
  coursesLibrary(filters: LibraryFilters = {}) { return this.client.coursesLibrary(filters); }
  courseCandidates() { return this.client.courseCandidates(); }
  /** Every public course (the home page and audience pages' lists). */
  courseCatalog() { return this.client.courseCatalog(); }
  getCourse(id: number) { return this.client.getCourse(id); }
  createCourse(data: CourseInput) { return this.client.createCourse(data); }
  updateCourse(id: number, data: CourseInput) { return this.client.updateCourse(id, data); }
  deleteCourse(id: number) { return this.client.deleteCourse(id); }
  publishCourse(id: number) { return this.client.publishCourse(id); }
  unpublishCourse(id: number) { return this.client.unpublishCourse(id); }
  setCourseSlug(id: number, slug: string | null) { return this.client.setCourseSlug(id, slug); }
  /** Resolves to the new BRANCH, not the original. */
  branchCourse(id: number) { return this.client.branchCourse(id); }
  courseGradebook(id: number) { return this.client.courseGradebook(id); }
  getPracticeTest(courseId: number, testId: number) { return this.client.getPracticeTest(courseId, testId); }
  checkPractice(courseId: number, testId: number, responses: Record<number, unknown>) { return this.client.checkPractice(courseId, testId, responses); }
}

export const coursesStore = new CoursesStore(apiClient);
