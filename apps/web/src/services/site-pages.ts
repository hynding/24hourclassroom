import type { CatalogCourse, GradeLevel } from '@24hc/shared';
import type { Band } from './visitor-store';

/**
 * Pages that need no record to describe: their title (the site name is
 * appended), search description and share-card kicker. `{site}` is the
 * site's name. App\Support\PageHead::LISTINGS holds the same rows word for
 * word, for link previews and crawlers that run no JavaScript
 * (PageHeadListingsMirrorTest reads both), so change the two together and
 * keep each row on one line.
 */
export const LISTINGS: Record<string, [string, string, string]> = {
  '/': ['Free K–12 courses, practice tests and study materials', 'Free full-year courses from kindergarten to AP, with weekly study guides, flashcards and practice tests with answers. Teachers copy, assign and grade them.', 'Free for every classroom'],
  '/library': ['Library', 'Browse every free course, practice test and study material teachers have shared, by subject and grade. No account needed.', 'Browse'],
  '/library/courses': ['Free courses', 'Free full-year courses from kindergarten math to AP Calculus, each with weekly guides, flashcards, quizzes and unit exams.', 'Browse'],
  '/library/tests': ['Practice tests', 'Free practice tests with answers and explanations, by subject and grade level.', 'Browse'],
  '/library/materials': ['Study materials', 'Free study guides, flashcards and handouts shared by teachers, by subject and grade level.', 'Browse'],
  '/teachers': ['Teachers', 'Find teachers and tutors by subject and grade, and see the courses, tests and study materials they share.', 'Browse'],
  '/about': ['About', 'What {site} is, who it is for, where its free courses come from and how it keeps students\' data private.', 'About'],
  '/for-teachers': ['Free courses and tests for teachers', 'Copy a free full-year course, assign it to a class with a join code, and let practice tests grade themselves. Built for K–12 and AP teachers.', 'For teachers'],
  '/for-students': ['Free practice tests and study guides for students', 'Practise with free quizzes, flashcards and study guides from kindergarten to AP, with answers and explanations. No account needed.', 'For students'],
  '/for-parents': ['Free learning help for parents', 'Find free practice for your child\'s grade, follow their assignments and scores, and turn on read-aloud for early readers.', 'For parents and guardians'],
  '/privacy': ['Privacy policy', 'What {site} collects, why, and what it never does: it never sells personal data and never knowingly lets a child under 13 sign up.', 'Privacy'],
  '/terms': ['Terms of use', 'The rules for using {site}: accounts, what you may share, the CC BY 4.0 licence on its courses, and the limits of its service.', 'Terms'],
};

/** The site's own pages, linked from every footer (and the sitemap). */
export const SITE_PAGES: { path: string; label: string }[] = [
  { path: '/about', label: 'About' },
  { path: '/for-teachers', label: 'For teachers' },
  { path: '/for-students', label: 'For students' },
  { path: '/for-parents', label: 'For parents' },
  { path: '/library/courses', label: 'Free courses' },
  { path: '/privacy', label: 'Privacy' },
  { path: '/terms', label: 'Terms' },
];

/** A shelf of the home page's course list: a grade band, or college. */
export type Shelf = Band | 'higher-ed';

export const SHELVES: { value: Shelf; label: string }[] = [
  { value: 'k-2', label: 'Kindergarten to grade 2' },
  { value: '3-5', label: 'Grades 3 to 5' },
  { value: '6-8', label: 'Middle school: grades 6 to 8' },
  { value: '9-12', label: 'High school and AP: grades 9 to 12' },
  { value: 'higher-ed', label: 'College' },
];

const SHELF_OF: Record<GradeLevel, Shelf> = {
  kindergarten: 'k-2',
  'grade-1': 'k-2',
  'grade-2': 'k-2',
  'k-2': 'k-2',
  'grade-3': '3-5',
  'grade-4': '3-5',
  'grade-5': '3-5',
  '3-5': '3-5',
  'grade-6': '6-8',
  'grade-7': '6-8',
  'grade-8': '6-8',
  '6-8': '6-8',
  '9-12': '9-12',
  'higher-ed': 'higher-ed',
};

/** Single grades read in grade order inside their band (Kindergarten, Grade 1, ...). */
const GRADE_ORDER: GradeLevel[] = ['kindergarten', 'grade-1', 'grade-2', 'k-2', 'grade-3', 'grade-4', 'grade-5', '3-5', 'grade-6', 'grade-7', 'grade-8', '6-8', '9-12', 'higher-ed'];

/** The catalog on its shelves, each in grade then title order; empty shelves left out. */
export function shelve(courses: CatalogCourse[]): { shelf: Shelf; label: string; courses: CatalogCourse[] }[] {
  return SHELVES.map(({ value, label }) => ({
    shelf: value,
    label,
    courses: courses
      .filter((c) => SHELF_OF[c.grade_level] === value)
      .sort((a, b) => GRADE_ORDER.indexOf(a.grade_level) - GRADE_ORDER.indexOf(b.grade_level) || a.title.localeCompare(b.title)),
  })).filter((s) => s.courses.length > 0);
}
