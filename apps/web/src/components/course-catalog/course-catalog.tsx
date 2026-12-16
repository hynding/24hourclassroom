import { Component, h, Prop, State } from '@stencil/core';
import type { CatalogCourse } from '@24hc/shared';
import { loadCatalog } from '../../services/catalog-store';
import { SUBJECTS } from '@24hc/shared';
import { navigate } from '../../services/navigate';
import { shelve, type Shelf } from '../../services/site-pages';

const subjectLabel = (value: string) => SUBJECTS.find((s) => s.value === value)?.label ?? value;
const plural = (n: number, one: string) => `${n} ${one}${n === 1 ? '' : 's'}`;

/**
 * Every public course on shelves by grade band, each a plain link at its
 * canonical address: what a newcomer most wants, and the internal links a
 * search engine follows from the home page. One request for the whole
 * catalog (GET /api/library/catalog), shared by every shelf on the page.
 */
@Component({ tag: 'course-catalog', styleUrl: 'course-catalog.css', shadow: true })
export class CourseCatalog {
  /** Only this shelf (a grade band); every shelf when unset. */
  @Prop() shelf?: Shelf;
  /** Heading level of each shelf's title. */
  @Prop() level: 2 | 3 = 2;
  /** Bigger cards and fewer words, for young readers. */
  @Prop({ reflect: true }) young = false;

  @State() courses: CatalogCourse[] | null = null;
  @State() failed = false;

  async componentWillLoad() {
    try {
      this.courses = await loadCatalog();
    } catch {
      this.failed = true;
    }
  }

  private link(path: string, content: any, cls?: string) {
    return <a class={cls} href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{content}</a>;
  }

  render() {
    if (this.failed) {
      return <p>The course list could not load. {this.link('/library/courses', 'Browse every course in the library')}</p>;
    }
    if (this.courses === null) {
      return <p class="loading">Loading courses…</p>;
    }
    const shelves = shelve(this.courses).filter((s) => !this.shelf || s.shelf === this.shelf);
    if (shelves.length === 0) {
      return <p>No courses have been published for {this.shelf ? 'these grades' : 'the library'} yet. {this.link('/library', 'See what is in the library')}</p>;
    }
    const Heading = `h${this.level}`;
    return shelves.map((s) => (
      <section class="shelf" aria-labelledby={`shelf-${s.shelf}`}>
        <Heading id={`shelf-${s.shelf}`}>{s.label}</Heading>
        <ul class="courses">
          {s.courses.map((c) => (
            <li>
              {this.link(c.path, [
                <span class="title">{c.title}</span>,
                <span class="meta">{subjectLabel(c.subject)}{this.young ? '' : ` · ${plural(c.test_count, 'practice test')} · ${plural(c.material_count, 'study material')}`}</span>,
              ], 'course')}
            </li>
          ))}
        </ul>
      </section>
    ));
  }
}
