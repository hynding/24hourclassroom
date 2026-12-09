import { Component, h, State } from '@stencil/core';
import { ApiError } from '@24hc/api-client';
import { AUTHOR_ROLES, CLASS_MEMBER_ROLES, GRADE_LEVELS, GradeLevel, hasRole, StudentClass, TeacherClass } from '@24hc/shared';
import { authStore } from '../../services/auth-store';
import { classesStore } from '../../services/classes-store';
import { gradeLabel, spacedCode } from '../../services/class-format';
import { navigate } from '../../services/navigate';
import { recoverFromExpiredSession } from '../../services/session-recovery';

/**
 * /classes. A teacher (or tutor) sees the classes they teach and makes new
 * ones; a student joins a class with its code and sees the classes they are
 * in. Everyone else is pointed elsewhere.
 */
@Component({ tag: 'page-classes', styleUrl: 'page-classes.css', shadow: true })
export class PageClasses {
  @State() taught: TeacherClass[] = [];
  @State() joined: StudentClass[] = [];
  @State() loaded = false;
  @State() error = '';
  @State() busy = false;
  @State() name = '';
  @State() grade: GradeLevel | '' = '';
  @State() code = '';
  @State() notice = '';

  private get isTeacher(): boolean {
    return hasRole(AUTHOR_ROLES, authStore.currentUser?.role);
  }

  private get isMember(): boolean {
    return hasRole(CLASS_MEMBER_ROLES, authStore.currentUser?.role);
  }

  async componentWillLoad() {
    await authStore.load();
    await this.load();
  }

  private async load() {
    if (!this.isTeacher && !this.isMember) {
      this.loaded = true;
      return;
    }
    try {
      const { data } = await classesStore.listClasses();
      if (this.isTeacher) {
        this.taught = data as TeacherClass[];
      } else {
        this.joined = data as StudentClass[];
      }
      this.loaded = true;
    } catch (e) {
      if (!recoverFromExpiredSession(e)) {
        this.error = 'We could not load your classes.';
      }
    }
  }

  private async create() {
    if (!this.name.trim()) {
      return;
    }
    this.busy = true;
    this.error = '';
    try {
      const created = await classesStore.createClass({ name: this.name.trim(), grade_level: this.grade || null });
      navigate(`/classes/${created.id}`);
    } catch (e) {
      if (!recoverFromExpiredSession(e)) {
        this.error = e instanceof ApiError ? e.message : 'We could not make that class.';
      }
    } finally {
      this.busy = false;
    }
  }

  private async join() {
    if (!this.code.trim()) {
      return;
    }
    this.busy = true;
    this.error = '';
    this.notice = '';
    try {
      const joined = await classesStore.joinClass(this.code.trim());
      this.notice = joined.joined
        ? `You joined ${joined.name} with ${joined.teacher.name}. Its assignments are on your home page.`
        : `You are already in ${joined.name}.`;
      this.code = '';
      await this.load();
    } catch (e) {
      if (recoverFromExpiredSession(e)) {
        return;
      }
      if (e instanceof ApiError && e.status === 404) {
        this.error = 'That code did not match an open class. Check it with your teacher.';
      } else if (e instanceof ApiError && e.status === 429) {
        this.error = 'Too many tries. Wait a minute, then try again.';
      } else {
        this.error = e instanceof ApiError ? e.message : 'We could not join that class.';
      }
    } finally {
      this.busy = false;
    }
  }

  private async leave(c: StudentClass) {
    if (!window.confirm(`Leave ${c.name}? Work you have started stays yours; work you have not started from this class is taken off your list.`)) {
      return;
    }
    this.busy = true;
    try {
      await classesStore.leaveClass(c.id);
      await this.load();
    } catch (e) {
      if (!recoverFromExpiredSession(e)) {
        this.error = 'We could not leave that class.';
      }
    } finally {
      this.busy = false;
    }
  }

  private link(path: string, text: string) {
    return <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  private renderTeacher() {
    return [
      <form class="create" onSubmit={(e) => { e.preventDefault(); this.create(); }}>
        <h2>New class</h2>
        <label>
          Class name
          <input type="text" maxLength={100} required value={this.name} placeholder="Period 3 Biology" onInput={(e) => (this.name = (e.target as HTMLInputElement).value)} />
        </label>
        <label>
          Grade (optional)
          <select onChange={(e) => (this.grade = (e.target as HTMLSelectElement).value as GradeLevel | '')}>
            <option value="" selected={this.grade === ''}>No grade</option>
            {GRADE_LEVELS.map((g) => <option value={g.value} selected={this.grade === g.value}>{g.label}</option>)}
          </select>
        </label>
        <button type="submit" class="btn-primary" disabled={this.busy || !this.name.trim()}>Make class</button>
      </form>,
      <h2>Your classes</h2>,
      this.loaded && this.taught.length === 0 && (
        <p>No classes yet. Make one, then give students its code: they join with it, and everything you assign to the class reaches each of them, including students who join later.</p>
      ),
      <ul class="rows">
        {this.taught.map((c) => (
          <li>
            {this.link(`/classes/${c.id}`, c.name)}
            <span class="meta">
              {[gradeLabel(c.grade_level), `${c.student_count} student${c.student_count === 1 ? '' : 's'}`, `${c.assignment_count} test${c.assignment_count === 1 ? '' : 's'} assigned`, c.join_open ? `code ${spacedCode(c.join_code)}` : 'joining closed'].filter(Boolean).join(' · ')}
            </span>
          </li>
        ))}
      </ul>,
    ];
  }

  private renderMember() {
    return [
      <form class="join" onSubmit={(e) => { e.preventDefault(); this.join(); }}>
        <h2>Join a class</h2>
        <label>
          Class code from your teacher
          <input type="text" maxLength={20} autocomplete="off" autocapitalize="characters" spellcheck={false} value={this.code} onInput={(e) => (this.code = (e.target as HTMLInputElement).value)} />
        </label>
        <button type="submit" class="btn-primary" disabled={this.busy || !this.code.trim()}>Join</button>
      </form>,
      <h2>Your classes</h2>,
      this.loaded && this.joined.length === 0 && <p>You are not in a class yet.</p>,
      <ul class="rows">
        {this.joined.map((c) => (
          <li>
            <span>{c.name}</span>
            <span class="meta">{[gradeLabel(c.grade_level), c.teacher.name].filter(Boolean).join(' · ')}</span>
            <button type="button" class="btn" aria-label={`Leave ${c.name}`} disabled={this.busy} onClick={() => this.leave(c)}>Leave</button>
          </li>
        ))}
      </ul>,
    ];
  }

  render() {
    return (
      <section>
        <h1>Classes</h1>
        {this.error && <p class="error" role="alert">{this.error}</p>}
        {this.notice && <p class="notice" role="status">{this.notice}</p>}
        {this.isTeacher ? this.renderTeacher() : this.isMember ? this.renderMember() : <p>Classes are for teachers, tutors and their students. Find courses in the {this.link('/library/courses', 'library')}.</p>}
      </section>
    );
  }
}
