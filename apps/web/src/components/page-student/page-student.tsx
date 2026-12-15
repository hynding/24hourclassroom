import { Component, h, Prop, State, Watch } from '@stencil/core';
import { ApiError } from '@24hc/api-client';
import { hasRole, LOOK_SETTER_ROLES, STUDENT_ANSWER_VIEWER_ROLES } from '@24hc/shared';
import type { AttemptSummary, Palette, StudentAssignments, StudentLook } from '@24hc/shared';
import { authStore } from '../../services/auth-store';
import { navigate } from '../../services/navigate';
import { testsStore } from '../../services/tests-store';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { formatDueDate } from '../../services/format';

/**
 * A connected student's assignments, for a tutor, teacher assistant or
 * parent/guardian. Read-only. Titles are plain text, not links: a private
 * test 404s for anyone but its author and the student it was assigned to.
 * A parent or guardian (STUDENT_ANSWER_VIEWER_ROLES) also gets a link to
 * each submitted attempt's answers.
 */
@Component({ tag: 'page-student', styleUrl: 'page-student.css', shadow: true })
export class PageStudent {
  @Prop() studentId?: number;
  @State() result: StudentAssignments | null = null;
  @State() notFound = false;
  @State() error = false;
  /** A guardian's choice of look for this student; null until it loads or when the viewer cannot choose. */
  @State() look: StudentLook | null = null;
  @State() lookStatus = '';

  async componentWillLoad() {
    await this.load();
  }

  @Watch('studentId')
  async onStudentChange() {
    await this.load();
  }

  private async load() {
    this.result = null;
    this.notFound = false;
    this.error = false;
    if (this.studentId === undefined) {
      this.notFound = true;
      return;
    }
    try {
      this.result = await testsStore.studentAssignments(this.studentId);
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.error = true;
      }
      return;
    }
    await this.loadLook(this.studentId);
  }

  /** A parent or guardian may choose a look; a failure only hides the choice. */
  private async loadLook(studentId: number) {
    this.look = null;
    if (!hasRole(LOOK_SETTER_ROLES, authStore.currentUser?.role)) {
      return;
    }
    try {
      this.look = await testsStore.getStudentLook(studentId);
    } catch {
      this.look = null;
    }
  }

  private async chooseLook(look: Palette | null) {
    if (this.studentId === undefined) {
      return;
    }
    this.lookStatus = '';
    try {
      this.look = await testsStore.setStudentLook(this.studentId, look);
      this.lookStatus = 'Saved.';
    } catch (e) {
      if (!recoverFromExpiredSession(e)) {
        this.lookStatus = 'The look could not be saved. Please try again.';
      }
    }
  }

  private seesAnswers(): boolean {
    return hasRole(STUDENT_ANSWER_VIEWER_ROLES, authStore.currentUser?.role);
  }

  private score(a: AttemptSummary | null, prefix: string) {
    if (!a || a.score === null) {
      return null;
    }
    const path = `/attempts/${a.id}`;
    return (
      <span class="score">
        {prefix} {a.score} / {a.max_score}{a.ungraded_count ? ` (${a.ungraded_count} still to grade)` : ''}
        {this.seesAnswers() && [' · ', <a href={path} aria-label={`See answers, ${prefix.toLowerCase()} attempt`} onClick={(e) => { e.preventDefault(); navigate(path); }}>See answers</a>]}
      </span>
    );
  }

  render() {
    if (this.notFound) {
      return (
        <section>
          <h1>Not found</h1>
          <p>You can see a student's assignments once you are connected with them.</p>
        </section>
      );
    }
    if (this.error) {
      return (
        <section>
          <h1>Something went wrong</h1>
          <p>We could not load these assignments. Please try again.</p>
        </section>
      );
    }
    if (!this.result) {
      return <p>Loading…</p>;
    }
    const { student, data } = this.result;
    return (
      <section>
        <h1>{student.name}</h1>
        <h2>Assignments</h2>
        {data.length === 0 && <p>Nothing assigned yet.</p>}
        <ul class="rows">
          {data.map((a) => (
            <li key={a.id}>
              <strong>{a.test.title}</strong>
              <span class="meta">
                by {a.test.author.name} · {a.test.question_count} questions{a.due_at ? ` · due ${formatDueDate(a.due_at)}` : ''}
              </span>
              {a.latest === null ? <span class="meta">Not submitted yet</span> : [this.score(a.latest, 'Latest'), this.score(a.best, 'Best')]}
            </li>
          ))}
        </ul>
        {this.look && (
          <div class="look">
            <h2>Look</h2>
            <look-select
              value={this.look.look}
              label={`Look for ${student.name}`}
              noneLabel="No choice (the site's or their class's look)"
              hint={this.look.student_has_own
                ? `${student.name} picked their own look, which they see instead. Yours applies if they go back to the default.`
                : `${student.name} sees this look until they pick their own.`}
              onLookChange={(e) => this.chooseLook(e.detail)}
            ></look-select>
            <p class="meta" role="status">{this.lookStatus}</p>
          </div>
        )}
      </section>
    );
  }
}
