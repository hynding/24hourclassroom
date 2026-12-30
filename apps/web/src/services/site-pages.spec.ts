import type { CatalogCourse } from '@24hc/shared';
import { LISTINGS, SITE_PAGES, shelve } from './site-pages';
import { isIndexable, resolveRoute } from './router';

const course = (id: number, title: string, grade_level: string): CatalogCourse =>
  ({ id, title, grade_level, subject: 'math', path: `/courses/${id}`, test_count: 1, material_count: 1 }) as CatalogCourse;

describe('site-pages', () => {
  it('puts courses on grade-band shelves, in grade then title order, skipping empty shelves', () => {
    const shelves = shelve([
      course(1, 'AP Biology', '9-12'),
      course(2, 'Grade 2 Math', 'grade-2'),
      course(3, 'Kindergarten Math', 'kindergarten'),
      course(4, 'Algebra 1', '9-12'),
      course(5, 'Grade 5 Science', 'grade-5'),
    ]);
    expect(shelves.map((s) => [s.shelf, s.courses.map((c) => c.id)])).toEqual([
      ['k-2', [3, 2]],
      ['3-5', [5]],
      ['9-12', [4, 1]],
    ]);
  });

  it('keeps every description short enough for a search result', () => {
    for (const [path, [title, description]] of Object.entries(LISTINGS)) {
      expect([path, description.replace('{site}', '24 Hour Classroom').length <= 160]).toEqual([path, true]);
      expect(title.length).toBeGreaterThan(0);
    }
  });

  it('routes every footer page to a public, indexable page', () => {
    for (const { path } of SITE_PAGES) {
      expect([path, resolveRoute(path).tag === 'page-not-found', isIndexable(path)]).toEqual([path, false, true]);
      expect(LISTINGS[path]).toBeDefined();
    }
    expect(resolveRoute('/for-parents')).toEqual({ tag: 'page-audience', audience: 'parent' });
    expect(resolveRoute('/terms')).toEqual({ tag: 'page-legal', legal: 'terms' });
  });
});
