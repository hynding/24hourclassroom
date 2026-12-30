import { Component, h, Listen, State } from '@stencil/core';
import type { Layout } from '@24hc/shared';
import { trackPageView } from '../../services/analytics';
import { authStore } from '../../services/auth-store';
import { adoptCanonicalPath, navigate } from '../../services/navigate';
import { takeReturnPath } from '../../services/return-path';
import { needsResolve, redirectFor, resolveRoute } from '../../services/router';
import type { ResolvedRoute } from '../../services/router';
import { applyHead, resetPageMeta } from '../../services/page-meta';
import { siteStore } from '../../services/site-store';
import { slugStore } from '../../services/slug-store';
import { cachedLooks, cachedTheme, releaseInlineCanvas, setLooks } from '../../services/theme-store';
import { lookFor, storedVisitor } from '../../services/visitor-store';
import type { User } from '@24hc/shared';

@Component({ tag: 'app-root', shadow: true })
export class AppRoot {
  @State() path: string = window.location.pathname;
  @State() layout: Layout = 'stacked';
  /**
   * Vanity paths (needsResolve) to the id path they name; null when the API
   * named nothing this viewer can open, so the page renders not-found.
   * Absent while the lookup is in flight.
   */
  @State() resolved: Record<string, string | null> = {};

  private layoutEl?: HTMLAppLayoutElement;
  /** Set by a navigation; the next render hands focus to the new page. */
  private focusPending = false;

  componentDidRender() {
    if (this.focusPending && this.layoutEl) {
      this.focusPending = false;
      this.layoutEl.focusMain();
    }
  }

  private onPopState = () => {
    this.focusPending = window.location.pathname !== this.path;
    this.path = window.location.pathname;
    resetPageMeta(this.path);
    this.resolveVanity(this.path);
    this.applyGuards();
    trackPageView();
  };

  /**
   * /courses/<slug> and /teachers/<handle>[/<slug>] route on the id path the
   * API names. A retired slug's lookup names its replacement too, which the
   * address bar adopts in place.
   */
  private resolveVanity(path: string) {
    if (!needsResolve(path) || path in this.resolved) {
      return;
    }
    slugStore
      .resolve(path)
      .then(({ target, canonical }) => {
        this.resolved = { ...this.resolved, [path]: target, [canonical]: target };
        if (this.path === path && canonical !== path) {
          adoptCanonicalPath(canonical);
          this.path = canonical;
          resetPageMeta(canonical);
        }
      })
      .catch(() => {
        this.resolved = { ...this.resolved, [path]: null };
      });
  }

  componentWillLoad() {
    // Synchronous: the cache is what makes a return visit right on the first
    // frame. Palette/typeset were already applied by the inline boot script.
    this.layout = cachedTheme().layout;
    // The looks last shown in this browser, until the account says otherwise.
    setLooks({ ...cachedLooks(), visitor: lookFor(storedVisitor()) });
    resetPageMeta(this.path);
    this.resolveVanity(this.path);
    trackPageView();
  }

  async connectedCallback() {
    window.addEventListener('popstate', this.onPopState);
    // Not awaited: a hanging API must be a default-themed page, never a blank
    // one. app-layout switches by prop, so a late change remounts nothing.
    siteStore
      .load()
      .then((config) => { this.layout = config.theme.layout; })
      // A failed fetch never reaches applyTheme, so nothing else would hand
      // the boot script's inline canvas back to the stylesheet.
      .catch(() => releaseInlineCanvas());
    this.unsubscribeAuth = authStore.subscribe((user) => this.applyUserLooks(user));
    await authStore.load();
    this.applyGuards();
  }

  disconnectedCallback() {
    window.removeEventListener('popstate', this.onPopState);
    this.unsubscribeAuth();
  }

  private unsubscribeAuth: () => void = () => undefined;

  /**
   * A signed-in person's look is the one on their account; a guest keeps the
   * one picked in this browser. Logging out clears it (app-header), because
   * a school computer passes from child to child.
   */
  private applyUserLooks(user: User | null) {
    if (user) {
      // A home-page answer is a guest's: an account says who they are.
      setLooks({ own: user.look ?? null, assigned: user.assigned_look?.look ?? null, visitor: null });
    } else {
      setLooks({ visitor: lookFor(storedVisitor()) });
    }
  }

  /** The home page's "Who's visiting?" answer changed: repaint a guest in its look. */
  @Listen('visitor:changed', { target: 'window' })
  onVisitorChanged() {
    if (!authStore.currentUser) {
      setLooks({ visitor: lookFor(storedVisitor()) });
    }
  }

  // No @State snapshot here, deliberately: the only job is a side effect.
  // load() dispatches this before resolving; the head re-renders with the
  // fetched site name around whatever the current page has described.
  @Listen('site:changed', { target: 'window' })
  onSiteChanged() {
    applyHead();
  }

  private applyGuards() {
    const user = authStore.currentUser;
    // Every sign-in route ends on `/`; only a verified user can act on the
    // page they left (branching needs `verified`), so an unverified one
    // keeps the path until the verification link brings them back here.
    const target = redirectFor(this.path, user)
      ?? (this.path === '/' && user?.email_verified_at ? takeReturnPath() : null);
    if (target) {
      navigate(target);
    }
  }

  /** The path to route on: a vanity path's id path once named; null while it is being looked up. */
  private routedPath(): string | null {
    if (!needsResolve(this.path)) {
      return this.path;
    }
    const target = this.resolved[this.path];
    if (target === undefined) {
      return null;
    }
    // Not found: the vanity path itself routes to the page with no id.
    return target ?? this.path;
  }

  render() {
    const routed = this.routedPath();
    const route = routed === null ? null : resolveRoute(routed);
    if (route === null) {
      return (
        <app-layout layout={this.layout} ref={(el) => (this.layoutEl = el)}>
          <app-banner slot="banner"></app-banner>
          <app-header slot="header" orientation={this.layout === 'rail' ? 'vertical' : 'horizontal'}></app-header>
          <app-footer slot="footer"></app-footer>
        </app-layout>
      );
    }
    return (
      <app-layout layout={this.layout} bare={route.tag === 'page-test-print'} ref={(el) => (this.layoutEl = el)}>
        <app-banner slot="banner"></app-banner>
        <app-header slot="header" orientation={this.layout === 'rail' ? 'vertical' : 'horizontal'}></app-header>
        {this.renderPage(route)}
        <app-footer slot="footer"></app-footer>
      </app-layout>
    );
  }

  private renderPage(route: ResolvedRoute) {
    switch (route.tag) {
      case 'page-about':
        return <page-about></page-about>;
      case 'page-audience':
        return <page-audience audience={route.audience}></page-audience>;
      case 'page-legal':
        return <page-legal kind={route.legal}></page-legal>;
      case 'page-teachers':
        return <page-teachers></page-teachers>;
      case 'page-teacher-profile':
        return <page-teacher-profile teacherId={route.teacherId}></page-teacher-profile>;
      case 'page-tests':
        return <page-tests></page-tests>;
      case 'page-test-editor':
        return <page-test-editor testId={route.testId}></page-test-editor>;
      case 'page-test':
        return <page-test testId={route.testId}></page-test>;
      case 'page-test-assign':
        return <page-test-assign testId={route.testId}></page-test-assign>;
      case 'page-test-results':
        return <page-test-results testId={route.testId}></page-test-results>;
      case 'page-test-print':
        return <page-test-print testId={route.testId}></page-test-print>;
      case 'page-attempt':
        return <page-attempt attemptId={route.attemptId}></page-attempt>;
      case 'page-materials':
        return <page-materials></page-materials>;
      case 'page-material':
        return <page-material materialId={route.materialId}></page-material>;
      case 'page-material-form':
        return <page-material-form materialId={route.materialId}></page-material-form>;
      case 'page-material-share':
        return <page-material-share materialId={route.materialId}></page-material-share>;
      case 'page-courses':
        return <page-courses></page-courses>;
      case 'page-course':
        return <page-course courseId={route.courseId}></page-course>;
      case 'page-course-editor':
        return <page-course-editor courseId={route.courseId}></page-course-editor>;
      case 'page-course-practice':
        return <page-course-practice courseId={route.courseId} testId={route.testId}></page-course-practice>;
      case 'page-library-index':
        return <page-library-index></page-library-index>;
      case 'page-library':
        return <page-library kind={route.kind ?? 'tests'}></page-library>;
      case 'page-classes':
        return <page-classes></page-classes>;
      case 'page-class':
        return <page-class classId={route.classId}></page-class>;
      case 'page-grading':
        return <page-grading></page-grading>;
      case 'page-appearance':
        return <page-appearance></page-appearance>;
      case 'page-integrations':
        return <page-integrations></page-integrations>;
      case 'page-test-generate':
        return <page-test-generate></page-test-generate>;
      case 'page-generation':
        return <page-generation generationId={route.generationId}></page-generation>;
      case 'page-profile':
        return <page-profile></page-profile>;
      case 'page-connections':
        return <page-connections></page-connections>;
      case 'page-student':
        return <page-student studentId={route.studentId}></page-student>;
      case 'page-notifications':
        return <page-notifications></page-notifications>;
      case 'page-login':
        return <page-login></page-login>;
      case 'page-register':
        return <page-register></page-register>;
      case 'page-register-role':
        return <page-register-role></page-register-role>;
      case 'page-oauth-return':
        return <page-oauth-return></page-oauth-return>;
      case 'page-forgot-password':
        return <page-forgot-password></page-forgot-password>;
      case 'page-reset-password':
        return <page-reset-password></page-reset-password>;
      case 'page-verify-email':
        return <page-verify-email></page-verify-email>;
      case 'page-not-found':
        return (
          <section>
            <h1>Page not found</h1>
            <p>There is no page at this address. It may have moved, or the link may have a typo.</p>
            <p>
              <a href="/" onClick={(e) => { e.preventDefault(); navigate('/'); }}>Go to the home page</a>
              {' or '}
              <a href="/library" onClick={(e) => { e.preventDefault(); navigate('/library'); }}>browse the library</a>.
            </p>
          </section>
        );
      default:
        return <page-home></page-home>;
    }
  }
}
