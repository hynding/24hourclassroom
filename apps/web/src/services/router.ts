import type { User } from '@24hc/shared';

export interface ResolvedRoute {
  tag: string;
  teacherId?: number;
  testId?: number;
  attemptId?: number;
  materialId?: number;
  generationId?: number;
  courseId?: number;
  studentId?: number;
  classId?: number;
  /** Which library segment page-library is showing. */
  kind?: 'tests' | 'materials' | 'courses';
  /** Who page-audience speaks to. */
  audience?: 'teacher' | 'student' | 'parent';
  /** Which document page-legal shows. */
  legal?: 'privacy' | 'terms';
}

/** Any path the SPA has no page for: a "page not found" message, never the home page. */
const NOT_FOUND: ResolvedRoute = { tag: 'page-not-found' };

/** The site's own pages: public, indexable, no id. */
const SITE_PAGES: Record<string, ResolvedRoute> = {
  '/about': { tag: 'page-about' },
  '/for-teachers': { tag: 'page-audience', audience: 'teacher' },
  '/for-students': { tag: 'page-audience', audience: 'student' },
  '/for-parents': { tag: 'page-audience', audience: 'parent' },
  '/privacy': { tag: 'page-legal', legal: 'privacy' },
  '/terms': { tag: 'page-legal', legal: 'terms' },
};

const GUEST_ONLY = ['/login', '/register', '/forgot-password', '/reset-password'];
const AUTH_ONLY = ['/profile', '/connections', '/notifications', '/tests', '/tests/new', '/tests/generate', '/materials', '/materials/new', '/courses', '/courses/new', '/integrations', '/grading', '/classes'];
const TEACHER_PREFIX = '/teachers/';
const TESTS_PREFIX = '/tests/';
const MATERIALS_PREFIX = '/materials/';
const ATTEMPTS_PREFIX = '/attempts/';
const GENERATIONS_PREFIX = '/generations/';
const COURSES_PREFIX = '/courses/';
const STUDENTS_PREFIX = '/students/';
const CLASSES_PREFIX = '/classes/';
const TEST_SUBPAGES: Record<string, string> = {
  edit: 'page-test-editor',
  assign: 'page-test-assign',
  results: 'page-test-results',
  print: 'page-test-print',
};
const MATERIAL_SUBPAGES: Record<string, string> = {
  edit: 'page-material-form',
  share: 'page-material-share',
};

/** A course or teacher slug segment (App\Support\Slugs): never digits only. */
const SLUG_SEGMENT = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
const isSlug = (segment: string | undefined) => segment !== undefined && SLUG_SEGMENT.test(segment) && !/^\d+$/.test(segment);

/**
 * A vanity path the API must name before the SPA can route it:
 * /courses/<slug>[/tests/<id>], /teachers/<handle>[/<slug>[/tests/<id>]].
 * app-root resolves it (GET /api/resolve) and routes on the id path it gets
 * back. `/courses/new` is the one SPA route of the same shape.
 */
export function needsResolve(path: string): boolean {
  const [, top, first, second, third, fourth, ...rest] = path.replace(/\/+$/, '').split('/');
  if (rest.length > 0 || !isSlug(first)) {
    return false;
  }
  if (top === 'courses') {
    return first !== 'new' && (second === undefined || (second === 'tests' && parseId(third) !== undefined && fourth === undefined));
  }
  if (top === 'teachers') {
    return second === undefined || (isSlug(second) && (third === undefined || (third === 'tests' && parseId(fourth) !== undefined)));
  }
  return false;
}

/** Positive integer or undefined; pages render not-found off undefined. */
function parseId(segment: string | undefined): number | undefined {
  const id = Number(segment);
  return segment !== undefined && segment !== '' && Number.isInteger(id) && id > 0 ? id : undefined;
}

function testRoute(path: string): ResolvedRoute | null {
  if (!path.startsWith(TESTS_PREFIX)) {
    return null;
  }
  const [idSegment, sub, ...rest] = path.slice(TESTS_PREFIX.length).split('/');
  if (rest.length > 0) {
    return NOT_FOUND;
  }
  const testId = parseId(idSegment);
  if (sub === undefined || sub === '') {
    return { tag: 'page-test', testId };
  }
  const tag = TEST_SUBPAGES[sub];
  return tag ? { tag, testId } : NOT_FOUND;
}

/**
 * A sibling of testRoute(), not a parameterised helper: testRoute() is
 * hardcoded to its prefix, sub-page map and `testId` key, and generalising it
 * would churn three call sites for no gain.
 */
function materialRoute(path: string): ResolvedRoute | null {
  if (!path.startsWith(MATERIALS_PREFIX)) {
    return null;
  }
  const [idSegment, sub, ...rest] = path.slice(MATERIALS_PREFIX.length).split('/');
  if (rest.length > 0) {
    return NOT_FOUND;
  }
  const materialId = parseId(idSegment);
  if (sub === undefined || sub === '') {
    return { tag: 'page-material', materialId };
  }
  const tag = MATERIAL_SUBPAGES[sub];
  return tag ? { tag, materialId } : NOT_FOUND;
}

/**
 * /courses/:id, /courses/:id/edit, and practice mode at
 * /courses/:id/tests/:testId -- the one three-segment route, so it gets its
 * own sibling rather than a flag on testRoute()'s shape.
 */
function courseRoute(path: string): ResolvedRoute | null {
  if (!path.startsWith(COURSES_PREFIX)) {
    return null;
  }
  const [idSegment, sub, testSegment, ...rest] = path.slice(COURSES_PREFIX.length).split('/');
  const courseId = parseId(idSegment);
  if (sub === undefined || sub === '') {
    return { tag: 'page-course', courseId };
  }
  if (sub === 'edit' && testSegment === undefined) {
    return { tag: 'page-course-editor', courseId };
  }
  if (sub === 'tests' && rest.length === 0) {
    return { tag: 'page-course-practice', courseId, testId: parseId(testSegment) };
  }
  return NOT_FOUND;
}

/** Public even logged out, so exempt from the verification gate. */
function isPublic(path: string): boolean {
  if (path in SITE_PAGES || path === '/appearance' || path === '/teachers' || path.startsWith(TEACHER_PREFIX) || path === '/library' || path === '/library/tests' || path === '/library/materials' || path === '/library/courses') {
    return true;
  }
  // '/tests/new', '/tests/generate' and '/materials/new' parse through their
  // helpers as a (bogus) /:prefix/:id with id "new"/"generate" -- the same
  // shape as /tests/abc -- which would otherwise read as the public
  // single-item view. All three are distinct, auth-only routes (see
  // AUTH_ONLY), so exclude them before consulting either helper.
  if (path === '/tests/new' || path === '/tests/generate' || path === '/materials/new' || path === '/courses/new') {
    return false;
  }
  const course = courseRoute(path);
  if (course !== null) {
    return course.tag === 'page-course' || course.tag === 'page-course-practice';
  }
  const test = testRoute(path);
  if (test !== null) {
    return test.tag === 'page-test' || test.tag === 'page-test-print';
  }
  const material = materialRoute(path);
  return material !== null && material.tag === 'page-material';
}

function isAuthOnly(path: string): boolean {
  if (AUTH_ONLY.includes(path) || path.startsWith(CLASSES_PREFIX) || path.startsWith(ATTEMPTS_PREFIX) || path.startsWith(GENERATIONS_PREFIX) || path.startsWith(STUDENTS_PREFIX)) {
    return true;
  }
  const test = testRoute(path);
  if (test !== null && ['page-test-editor', 'page-test-assign', 'page-test-results'].includes(test.tag)) {
    return true;
  }
  const course = courseRoute(path);
  if (course !== null && course.tag === 'page-course-editor') {
    return true;
  }
  const material = materialRoute(path);
  return material !== null && ['page-material-form', 'page-material-share'].includes(material.tag);
}

export function resolveRoute(rawPath: string): ResolvedRoute {
  // '/about/' is '/about' (PageHead accepts the slash too).
  const path = rawPath.length > 1 ? rawPath.replace(/\/+$/, '') || '/' : rawPath;
  if (path in SITE_PAGES) {
    return { ...SITE_PAGES[path] };
  }
  if (path === '/teachers') {
    return { tag: 'page-teachers' };
  }
  if (path.startsWith(TEACHER_PREFIX)) {
    return { tag: 'page-teacher-profile', teacherId: parseId(path.slice(TEACHER_PREFIX.length)) };
  }
  if (path === '/tests') {
    return { tag: 'page-tests' };
  }
  if (path === '/tests/new') {
    return { tag: 'page-test-editor', testId: undefined };
  }
  // Before testRoute(): otherwise "generate" parses as a test id and this
  // resolves to the public page-test.
  if (path === '/tests/generate') {
    return { tag: 'page-test-generate' };
  }
  if (path === '/integrations') {
    return { tag: 'page-integrations' };
  }
  if (path === '/appearance') {
    return { tag: 'page-appearance' };
  }
  if (path === '/grading') {
    return { tag: 'page-grading' };
  }
  if (path === '/classes') {
    return { tag: 'page-classes' };
  }
  if (path.startsWith(CLASSES_PREFIX)) {
    const [idSegment, ...rest] = path.slice(CLASSES_PREFIX.length).split('/');
    return rest.length > 0 ? NOT_FOUND : { tag: 'page-class', classId: parseId(idSegment) };
  }
  if (path === '/materials') {
    return { tag: 'page-materials' };
  }
  if (path === '/materials/new') {
    return { tag: 'page-material-form', materialId: undefined };
  }
  if (path === '/library') {
    return { tag: 'page-library-index' };
  }
  if (path === '/library/tests') {
    return { tag: 'page-library', kind: 'tests' };
  }
  if (path === '/library/materials') {
    return { tag: 'page-library', kind: 'materials' };
  }
  if (path === '/library/courses') {
    return { tag: 'page-library', kind: 'courses' };
  }
  if (path === '/courses') {
    return { tag: 'page-courses' };
  }
  // Before courseRoute(): otherwise "new" parses as a (bogus) course id.
  if (path === '/courses/new') {
    return { tag: 'page-course-editor', courseId: undefined };
  }
  const course = courseRoute(path);
  if (course) {
    return course;
  }
  const test = testRoute(path);
  if (test) {
    return test;
  }
  const material = materialRoute(path);
  if (material) {
    return material;
  }
  if (path.startsWith(ATTEMPTS_PREFIX)) {
    const [idSegment, ...rest] = path.slice(ATTEMPTS_PREFIX.length).split('/');
    return rest.length > 0 ? NOT_FOUND : { tag: 'page-attempt', attemptId: parseId(idSegment) };
  }
  if (path.startsWith(GENERATIONS_PREFIX)) {
    const [idSegment, ...rest] = path.slice(GENERATIONS_PREFIX.length).split('/');
    return rest.length > 0 ? NOT_FOUND : { tag: 'page-generation', generationId: parseId(idSegment) };
  }
  if (path.startsWith(STUDENTS_PREFIX)) {
    const [idSegment, ...rest] = path.slice(STUDENTS_PREFIX.length).split('/');
    return rest.length > 0 ? NOT_FOUND : { tag: 'page-student', studentId: parseId(idSegment) };
  }

  switch (path) {
    case '/login':
      return { tag: 'page-login' };
    case '/register':
      return { tag: 'page-register' };
    case '/register/role':
      return { tag: 'page-register-role' };
    case '/auth/google/return':
      return { tag: 'page-oauth-return' };
    case '/forgot-password':
      return { tag: 'page-forgot-password' };
    case '/reset-password':
      return { tag: 'page-reset-password' };
    case '/verify-email':
      return { tag: 'page-verify-email' };
    case '/profile':
      return { tag: 'page-profile' };
    case '/connections':
      return { tag: 'page-connections' };
    case '/notifications':
      return { tag: 'page-notifications' };
    case '/':
    case '/index.html':
      return { tag: 'page-home' };
    default:
      return NOT_FOUND;
  }
}

/**
 * Pages a search engine may list: the logged-out-readable views, minus the
 * print view (a duplicate of the test page) and every form. `/` is the
 * home page, matched by path; an unknown path is page-not-found. A page that turns out to be private when it
 * loads (an author viewing their own draft) says so through page-meta.
 */
const INDEXABLE_TAGS = ['page-about', 'page-audience', 'page-legal', 'page-teachers', 'page-teacher-profile', 'page-library-index', 'page-library', 'page-course', 'page-course-practice', 'page-test', 'page-material'];

export function isIndexable(path: string): boolean {
  if (path === '/') {
    return true;
  }
  return INDEXABLE_TAGS.includes(resolveRoute(path).tag) && isPublic(path);
}

export function redirectFor(path: string, user: User | null): string | null {
  if (user && GUEST_ONLY.includes(path)) {
    return '/';
  }
  if (!user && isAuthOnly(path)) {
    return '/login';
  }
  if (user && !user.email_verified_at && path !== '/verify-email' && !isPublic(path)) {
    return '/verify-email';
  }
  return null;
}
