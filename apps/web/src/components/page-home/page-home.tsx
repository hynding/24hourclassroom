import { Component, h, Listen, State } from '@stencil/core';
import { AUTHOR_ROLES, SHARE_RECIPIENT_ROLES, SUPPORTER_ROLES, hasRole } from '@24hc/shared';
import type { MyAssignment, SiteConfig, User, VisitorType } from '@24hc/shared';
import { authStore } from '../../services/auth-store';
import { navigate } from '../../services/navigate';
import { siteStore } from '../../services/site-store';
import { testsStore } from '../../services/tests-store';
import { formatDueDate } from '../../services/format';
import { UpNext, upNext } from '../../services/up-next';
import { LISTINGS } from '../../services/site-pages';
import { Audience, BANDS, audienceOf, bandOf, countVisitor, setVisitor, storedVisitor, visitorLabel } from '../../services/visitor-store';

/** Rows per list on the home page; the rest wait on /tests. */
const LIST_LIMIT = 5;

@Component({ tag: 'page-home', styleUrl: 'page-home.css', shadow: true })
export class PageHome {
  @State() site: SiteConfig = siteStore.config;
  @State() user: User | null = null;
  /** A student's to-do list; null until loaded (or for anyone else). */
  @State() upNext: UpNext | null = null;
  @State() upNextError = false;
  /** Whose list is loaded, so a re-emitted session does not refetch it. */
  private upNextFor: number | null = null;

  /** The guest's "Who's visiting?" answer (visitor-store), null until given. */
  @State() visitor: VisitorType | null = null;
  /** Showing the question again after an answer. */
  @State() asking = false;
  /** "Student" was picked; the grade band is next. */
  @State() askingBand = false;

  private unsubscribe: () => void = () => undefined;

  @Listen('visitor:changed', { target: 'window' })
  onVisitorChanged() {
    this.visitor = storedVisitor();
  }

  @Listen('site:changed', { target: 'window' })
  onSiteChanged() {
    this.site = siteStore.config;
  }

  connectedCallback() {
    this.unsubscribe = authStore.subscribe((user) => {
      this.user = user;
      this.loadUpNext();
    });
    this.user = authStore.currentUser;
    this.visitor = storedVisitor();
    this.loadUpNext();
  }

  /** The server serves assignments to students only (MyAssignmentsController). */
  private takesTests(): boolean {
    return this.user?.role === 'student';
  }

  private async loadUpNext() {
    if (!this.takesTests()) {
      this.upNext = null;
      this.upNextFor = null;
      return;
    }
    const id = this.user.id;
    if (this.upNextFor === id) {
      return;
    }
    this.upNextFor = id;
    this.upNextError = false;
    try {
      const { data } = await testsStore.myAssignments();
      if (this.user?.id === id) {
        this.upNext = upNext(data);
      }
    } catch {
      this.upNextFor = null;
      this.upNextError = true;
    }
  }

  disconnectedCallback() {
    this.unsubscribe();
  }

  private link(path: string, text: string, cls?: string) {
    return <a class={cls} href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  /** One list of open assignments, at most LIST_LIMIT long. */
  private renderOpen(title: string, cls: string, list: MyAssignment[]) {
    if (list.length === 0) {
      return null;
    }
    return [
      <h3>{title}</h3>,
      <ul class={`rows ${cls}`}>
        {list.slice(0, LIST_LIMIT).map((a) => (
          <li>
            {this.link(`/tests/${a.test.id}`, a.test.title)}
            <span class="meta">due {formatDueDate(a.due_at)}{a.latest ? ' · started' : ''}</span>
          </li>
        ))}
      </ul>,
      list.length > LIST_LIMIT && <p class="meta">and {list.length - LIST_LIMIT} more on {this.link('/tests', 'My tests')}</p>,
    ];
  }

  /**
   * A student's first screen: what is overdue, what is due this week and
   * how they did lately, so they need not dig through a year of
   * assignments on /tests.
   */
  private renderUpNext() {
    if (this.upNextError) {
      return <section class="up-next"><h2>Up next</h2><p>We could not load your assignments. {this.link('/tests', 'Open My tests')}</p></section>;
    }
    const u = this.upNext;
    if (!u) {
      return null;
    }
    const clear = u.overdue.length === 0 && u.thisWeek.length === 0;
    return (
      <section class="up-next" aria-labelledby="up-next-heading">
        <h2 id="up-next-heading">Up next</h2>
        {clear && (
          <p>
            Nothing is due this week.{' '}
            {u.laterCount > 0 ? this.link('/tests', `See all ${u.laterCount} open assignment${u.laterCount === 1 ? '' : 's'}`) : this.link('/library', 'Practise from the library')}
          </p>
        )}
        {clear && u.laterCount === 0 && u.recent.length === 0 && <p>Have a class code from your teacher? {this.link('/classes', 'Join a class')}</p>}
        {this.renderOpen('Overdue', 'overdue', u.overdue)}
        {this.renderOpen('Due this week', 'this-week', u.thisWeek)}
        {!clear && u.laterCount > 0 && <p class="meta">{u.laterCount} more due later on {this.link('/tests', 'My tests')}</p>}
        {u.recent.length > 0 && [
          <h3>Recent scores</h3>,
          <ul class="rows recent">
            {u.recent.slice(0, LIST_LIMIT).map((a) => (
              <li>
                {this.link(`/attempts/${a.latest.id}`, a.test.title)}
                <span class="score">
                  {a.latest.score === null ? 'Awaiting grade' : `${a.latest.score} / ${a.latest.max_score}`}
                  {a.latest.score !== null && a.latest.ungraded_count > 0 ? ` (${a.latest.ungraded_count} to grade)` : ''}
                </span>
              </li>
            ))}
          </ul>,
        ]}
      </section>
    );
  }

  /** Allowlist, like app-header: authors write, students take. An admin has no tests shelf. */
  private hasTests(): boolean {
    return this.user !== null && (this.authors() || this.user.role === 'student');
  }

  /** Allowlist, like app-header: authors upload, share recipients receive. */
  private hasMaterials(): boolean {
    return this.user !== null && (this.authors() || hasRole(SHARE_RECIPIENT_ROLES, this.user.role));
  }

  private authors(): boolean {
    return this.user !== null && hasRole(AUTHOR_ROLES, this.user.role);
  }

  /** Allowlist: only an author builds courses. */
  private buildsCourses(): boolean {
    return this.authors();
  }

  /** Allowlist: a tutor, assistant or guardian follows connected students. */
  private supportsStudents(): boolean {
    return this.user !== null && hasRole(SUPPORTER_ROLES, this.user.role);
  }

  private card(path: string, title: string, blurb: string, primary = false) {
    return (
      <li>
        <a class={{ card: true, primary }} href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>
          <strong>{title}</strong>
          <span>{blurb}</span>
        </a>
      </li>
    );
  }

  /** An answer to "Who's visiting?": remembered, counted once, and the page follows it. */
  private answer(type: VisitorType) {
    this.askingBand = false;
    this.asking = false;
    if (type !== this.visitor) {
      countVisitor(type);
    }
    setVisitor(type);
  }

  /** A student who said they are in kindergarten to grade 8, most of them under 13. */
  private underThirteen(): boolean {
    const band = this.visitor ? bandOf(this.visitor) : null;
    return band !== null && band !== '9-12';
  }

  private renderHero() {
    const open = this.site.registration.open;
    return (
      <header class="hero">
        <p class="kicker">{this.site.identity.name}</p>
        <h1>{LISTINGS['/'][0]}</h1>
        <p class="tagline">{this.site.identity.tagline ?? LISTINGS['/'][1]}</p>
        <p class="actions">
          {this.link('/library/courses', 'Browse free courses', 'btn-primary')}
          {/* Student accounts are for 13 and over: a K-8 student is not asked to sign up. */}
          {!this.underThirteen() && [
            open ? this.link('/register', 'Create a free account', 'btn') : this.link('/login', 'Sign in', 'btn'),
            open && this.link('/login', 'Sign in', 'btn'),
          ]}
        </p>
      </header>
    );
  }

  /**
   * "Who's visiting?": a role and, for a student, a grade band; nothing
   * else, so nothing that identifies a child. Once answered it folds to one
   * line with a way to change it.
   */
  private renderPicker() {
    const type = this.visitor;
    if (type && !this.asking) {
      return (
        <section class="who answered" aria-label="Who's visiting">
          <p>
            Showing the site for: <strong>{visitorLabel(type)}</strong>.{' '}
            <button type="button" class="link" onClick={() => { this.asking = true; }}>Change</button>
          </p>
        </section>
      );
    }
    const pressed = (t: VisitorType) => (type === t ? 'true' : 'false');
    return (
      <section class="who" aria-labelledby="who-heading">
        <h2 id="who-heading">Who's visiting?</h2>
        <p class="hint">Pick one and the site shows you where to start. Your answer stays in this browser.</p>
        <div class="choices" role="group" aria-label="I am a">
          <button type="button" aria-pressed={pressed('teacher')} onClick={() => this.answer('teacher')}>Teacher or tutor</button>
          <button type="button" aria-pressed={type?.startsWith('student-') || this.askingBand ? 'true' : 'false'} onClick={() => { this.askingBand = true; }}>Student</button>
          <button type="button" aria-pressed={pressed('parent')} onClick={() => this.answer('parent')}>Parent or guardian</button>
          <button type="button" aria-pressed={pressed('browsing')} onClick={() => this.answer('browsing')}>Just looking</button>
        </div>
        {this.askingBand && (
          <div class="choices bands" role="group" aria-label="What grade are you in?">
            <p class="question">What grade are you in?</p>
            {BANDS.map((b) => (
              <button type="button" aria-pressed={pressed(`student-${b.value}` as VisitorType)} onClick={() => this.answer(`student-${b.value}` as VisitorType)}>{b.label}</button>
            ))}
          </div>
        )}
      </section>
    );
  }

  private renderFaq() {
    return (
      <section class="faq" aria-labelledby="faq-heading">
        <h2 id="faq-heading">Questions</h2>
        <h3>Is it really free?</h3>
        <p>Yes. Every course, practice test and study material here is free to use, and so are accounts.</p>
        <h3>Do students need an account?</h3>
        <p>No. Anyone can open a public course and practise, with answers and explanations. Students 13 and over can make an account to save their progress and join a class.</p>
        <h3>Can I use these courses with my class?</h3>
        <p>Yes. Teachers copy a course into their own account, change what they like and assign it. The site's courses are shared under CC BY 4.0, so you may also print, adapt and share them with credit.</p>
        <h3>What grades are covered?</h3>
        <p>Courses run from kindergarten math to AP, and teachers add their own tests and materials in every subject. {this.link('/library/courses', 'See every course')}.</p>
        <h3>How is children's privacy protected?</h3>
        <p>Visits are counted without cookies, nothing is sold, and children under 13 use the site without an account. {this.link('/privacy', 'Read the privacy policy')}.</p>
      </section>
    );
  }

  /** The three audiences, for a visitor who has not said which they are. */
  private renderAudiences() {
    return (
      <section aria-labelledby="for-heading">
        <h2 id="for-heading">Made for the whole classroom</h2>
        <ul class="cards">
          {this.card('/for-teachers', 'For teachers', 'Copy a full-year course, assign it to a class and let it grade itself.')}
          {this.card('/for-students', 'For students', 'Practise with quizzes, flashcards and study guides, with answers and explanations.')}
          {this.card('/for-parents', 'For parents', 'Find practice for your child\'s grade and follow their progress.')}
        </ul>
      </section>
    );
  }

  /**
   * A visitor's first screen: what the site is (for them and for search),
   * "Who's visiting?", then a page arranged for the answer. A teacher or
   * parent gets their guide before every course; a student gets their own
   * grade's courses first, in their band's look (app-root's visitor layer),
   * with fewer words for young readers; anyone else gets the overview.
   */
  private renderGuest() {
    const type = this.visitor;
    const audience = type ? audienceOf(type) : null;
    const band = type ? bandOf(type) : null;
    const young = band === 'k-2' || band === '3-5';
    const more: Record<Audience, string> = { teacher: '/for-teachers', student: '/for-students', parent: '/for-parents' };
    return (
      <div class={{ guest: true, young }}>
        {this.renderHero()}
        {this.renderPicker()}
        {band && (
          <section aria-labelledby="mine-heading">
            <h2 id="mine-heading">{young ? 'Your courses' : `Courses for ${BANDS.find((b) => b.value === band)!.label.toLowerCase()}`}</h2>
            <course-catalog shelf={band} level={3} young={young}></course-catalog>
            <p class="more">{this.link('/library/courses', 'See courses for other grades')}</p>
          </section>
        )}
        {audience && (
          <section aria-labelledby="guide-heading">
            <h2 id="guide-heading">{audience === 'student' ? 'How it works' : audience === 'teacher' ? 'For teachers' : 'For parents and guardians'}</h2>
            <audience-guide audience={audience} band={band ?? undefined} level={3} brief={true}></audience-guide>
            {!young && <p>{this.link(more[audience], audience === 'student' ? 'More for students' : audience === 'teacher' ? 'More for teachers' : 'More for parents')}</p>}
          </section>
        )}
        {!audience && this.renderAudiences()}
        {!band && (
          <section aria-labelledby="courses-heading">
            <h2 id="courses-heading">Free courses by grade</h2>
            <course-catalog level={3}></course-catalog>
          </section>
        )}
        {!young && this.renderFaq()}
      </div>
    );
  }

  /** Shortcuts to the signed-in shelves, the same set the menu offers. */
  private renderMember() {
    return (
      <ul class="cards" aria-label="Your shelves">
        {this.supportsStudents() && this.card('/connections', 'Your students', 'Connect with a student to follow their assignments and scores.', true)}
        {this.hasTests() && this.card('/tests', 'Tests', this.authors() ? 'Write, assign and grade.' : 'Assigned to you, with your results.')}
        {this.hasMaterials() && this.card('/materials', 'Materials', this.authors() ? 'Upload and share study materials.' : 'Shared with you by your teachers.')}
        {this.buildsCourses() && this.card('/courses', 'Courses', 'Order your tests and materials into a course.')}
        {this.card('/library', 'Library', 'Everything published on the site.')}
        {this.card('/teachers', 'Teachers', 'Find and connect with other teachers.')}
      </ul>
    );
  }

  render() {
    if (!this.user) {
      return this.renderGuest();
    }
    const { name, tagline } = this.site.identity;
    return (
      <section>
        <h1>{name}</h1>
        {tagline && <p class="tagline">{tagline}</p>}
        {this.renderUpNext()}
        {this.renderMember()}
      </section>
    );
  }
}
