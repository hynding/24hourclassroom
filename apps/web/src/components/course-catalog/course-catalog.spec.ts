import { newSpecPage } from '@stencil/core/testing';

const courseCatalog = jest.fn();
jest.mock('../../services/courses-store', () => ({ coursesStore: { courseCatalog: () => courseCatalog() } }));
const navigate = jest.fn();
jest.mock('../../services/navigate', () => ({ navigate: (p: string) => navigate(p) }));

import { resetCatalog } from '../../services/catalog-store';
import { CourseCatalog } from './course-catalog';

const data = [
  { id: 1, title: 'AP Biology', subject: 'science', grade_level: '9-12', path: '/courses/ap-biology', test_count: 40, material_count: 1 },
  { id: 2, title: 'Grade 3 Math', subject: 'math', grade_level: 'grade-3', path: '/courses/2', test_count: 1, material_count: 33 },
];

describe('course-catalog', () => {
  beforeEach(() => {
    resetCatalog();
    courseCatalog.mockReset().mockResolvedValue({ data });
  });

  it('shelves every public course by grade, linking each at its canonical address', async () => {
    const page = await newSpecPage({ components: [CourseCatalog], html: '<course-catalog level="3"></course-catalog>' });
    const root = page.root.shadowRoot;
    expect(Array.from(root.querySelectorAll('h3')).map((h) => h.textContent)).toEqual(['Grades 3 to 5', 'High school and AP: grades 9 to 12']);
    const links = Array.from(root.querySelectorAll('a.course'));
    expect(links.map((a) => a.getAttribute('href'))).toEqual(['/courses/2', '/courses/ap-biology']);
    expect(links[1].textContent).toContain('Science · 40 practice tests · 1 study material');
    (links[1] as HTMLAnchorElement).click();
    expect(navigate).toHaveBeenCalledWith('/courses/ap-biology');
  });

  it('shows one shelf in few words for a young student, and asks the API once', async () => {
    const page = await newSpecPage({ components: [CourseCatalog], html: '<course-catalog shelf="3-5" young></course-catalog><course-catalog></course-catalog>' });
    const root = page.body.querySelector('course-catalog').shadowRoot;
    expect(root.querySelectorAll('a.course')).toHaveLength(1);
    expect(root.querySelector('.meta').textContent).toBe('Math');
    expect(courseCatalog).toHaveBeenCalledTimes(1);
  });

  it('says so when nothing is published, and when the list cannot load', async () => {
    courseCatalog.mockResolvedValue({ data: [] });
    let page = await newSpecPage({ components: [CourseCatalog], html: '<course-catalog shelf="k-2"></course-catalog>' });
    expect(page.root.shadowRoot.textContent).toContain('No courses have been published for these grades yet.');

    resetCatalog();
    courseCatalog.mockRejectedValue(new Error('offline'));
    page = await newSpecPage({ components: [CourseCatalog], html: '<course-catalog></course-catalog>' });
    expect(page.root.shadowRoot.querySelector('a').getAttribute('href')).toBe('/library/courses');
  });
});
