import { Component, h, Listen, Prop, State } from '@stencil/core';
import type { SiteConfig } from '@24hc/shared';
import { navigate } from '../../services/navigate';
import { LISTINGS } from '../../services/site-pages';
import { siteStore } from '../../services/site-store';
import type { Audience } from '../../services/visitor-store';

const PATHS: Record<Audience, string> = { teacher: '/for-teachers', student: '/for-students', parent: '/for-parents' };

/** Who else the site speaks to, for the "also for" links. */
const OTHERS: Record<Audience, string> = { teacher: 'Teachers', student: 'Students', parent: 'Parents' };

/**
 * /for-teachers, /for-students, /for-parents: what the site offers one
 * audience (audience-guide), every public course by grade, and the way in.
 * Landing pages for search, and where the home page sends a visitor who
 * wants more than its summary.
 */
@Component({ tag: 'page-audience', styleUrl: 'page-audience.css', shadow: true })
export class PageAudience {
  @Prop() audience: Audience = 'teacher';
  @State() site: SiteConfig = siteStore.config;

  @Listen('site:changed', { target: 'window' })
  onSiteChanged() {
    this.site = siteStore.config;
  }

  private link(path: string, text: string, cls = '') {
    return <a class={cls} href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  /** The way in: a teacher or parent account while sign-up is open; students start practising. */
  private actions() {
    const open = this.site.registration.open;
    if (this.audience === 'student') {
      return [this.link('/library/courses', 'Start practising', 'btn-primary'), this.link('/classes', 'Join a class (13 and over)', 'btn')];
    }
    return [
      open ? this.link('/register', this.audience === 'teacher' ? 'Create a free teacher account' : 'Create a free parent account', 'btn-primary') : this.link('/login', 'Sign in', 'btn-primary'),
      this.link('/library/courses', 'Browse free courses', 'btn'),
    ];
  }

  render() {
    const [title, description] = LISTINGS[PATHS[this.audience]];
    return (
      <article>
        <header class="hero">
          <h1>{title}</h1>
          <p class="lede">{description.replace('{site}', this.site.identity.name)}</p>
          <p class="actions">{this.actions()}</p>
        </header>
        <section aria-labelledby="offer">
          <h2 id="offer">What you get</h2>
          <audience-guide audience={this.audience} level={3}></audience-guide>
        </section>
        <section aria-labelledby="courses">
          <h2 id="courses">Free courses by grade</h2>
          <course-catalog level={3}></course-catalog>
        </section>
        <nav class="also" aria-label="Also on this site">
          <p>
            Also for:{' '}
            {(Object.keys(PATHS) as Audience[]).filter((a) => a !== this.audience).map((a, i) => [i > 0 ? ' · ' : '', this.link(PATHS[a], OTHERS[a])])}
            {' · '}
            {this.link('/about', 'About the site')}
          </p>
        </nav>
      </article>
    );
  }
}
