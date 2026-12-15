import { Component, h, Prop, State, Watch } from '@stencil/core';
import { ApiError } from '@24hc/api-client';
import { ClassAssignment, ClassDetail, CourseSummary, GRADE_LEVELS, GradeLevel, Palette } from '@24hc/shared';
import { classesStore } from '../../services/classes-store';
import { gradeLabel, spacedCode } from '../../services/class-format';
import { coursesStore } from '../../services/courses-store';
import { saveCsv } from '../../services/csv';
import { formatDueDate } from '../../services/format';
import { navigate } from '../../services/navigate';
import { recoverFromExpiredSession } from '../../services/session-recovery';

/**
 * /classes/:id, the owner's page for one class: its code, its roster and
 * what is assigned to it. Everyone else gets "not found" (the API's 404).
 */
@Component({ tag: 'page-class', styleUrl: 'page-class.css', shadow: true })
export class PageClass {
  @Prop() classId?: number;

  @State() klass: ClassDetail | null = null;
  @State() courses: CourseSummary[] = [];
  @State() notFound = false;
  @State() error = '';
  @State() notice = '';
  @State() busy = false;
  @State() name = '';
  @State() grade: GradeLevel | '' = '';
  @State() joinOpen = true;
  @State() look: Palette | null = null;
  @State() courseId = '';
  /** Due dates being edited, by class assignment id (yyyy-mm-dd or ''). */
  @State() dues: Record<number, string> = {};

  async componentWillLoad() {
    await this.load();
  }

  @Watch('classId')
  async classChanged() {
    this.klass = null;
    this.notFound = false;
    await this.load();
  }

  private async load() {
    if (!this.classId) {
      this.notFound = true;
      return;
    }
    try {
      this.show(await classesStore.getClass(this.classId));
      this.courses = await this.allCourses();
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.error = 'We could not load this class.';
      }
    }
  }

  private async allCourses(): Promise<CourseSummary[]> {
    const out: CourseSummary[] = [];
    for (let page = 1; page <= 10; page++) {
      const result = await coursesStore.listCourses(page > 1 ? page : undefined);
      out.push(...result.data.filter((c) => c.test_count > 0));
      if (page >= result.meta.last_page) {
        break;
      }
    }
    return out;
  }

  private show(klass: ClassDetail) {
    this.klass = klass;
    this.name = klass.name;
    this.grade = klass.grade_level ?? '';
    this.joinOpen = klass.join_open;
    this.look = klass.look ?? null;
    this.dues = Object.fromEntries(klass.assignments.map((a) => [a.id, a.due_at ? a.due_at.slice(0, 10) : '']));
  }

  private async run(work: () => Promise<void>, failure: string) {
    this.busy = true;
    this.error = '';
    this.notice = '';
    try {
      await work();
    } catch (e) {
      if (!recoverFromExpiredSession(e)) {
        this.error = e instanceof ApiError && e.status === 422 ? e.message : failure;
      }
    } finally {
      this.busy = false;
    }
  }

  private refresh = async () => {
    this.show(await classesStore.getClass(this.klass.id));
  };

  private save = () => this.run(async () => {
    this.show(await classesStore.updateClass(this.klass.id, { name: this.name.trim(), grade_level: this.grade || null, join_open: this.joinOpen, look: this.look }));
    this.notice = 'Saved.';
  }, 'We could not save this class.');

  private rotate = () => {
    if (!window.confirm('Make a new code? The old one stops working at once. Students already in the class stay in it.')) {
      return;
    }
    return this.run(async () => {
      await classesStore.rotateCode(this.klass.id);
      await this.refresh();
    }, 'We could not make a new code.');
  };

  private assignCourse = () => {
    const id = Number(this.courseId);
    if (!id) {
      return;
    }
    return this.run(async () => {
      const result = await classesStore.assignCourse(this.klass.id, id);
      this.courseId = '';
      await this.refresh();
      this.notice = result.tests === 0
        ? 'The class already has every test in that course.'
        : `Assigned ${result.tests} test${result.tests === 1 ? '' : 's'} to the class.`;
    }, 'We could not assign that course.');
  };

  private saveDue = (a: ClassAssignment) => this.run(async () => {
    const due = this.dues[a.id];
    await classesStore.setDue(this.klass.id, a.id, due ? due : null);
    await this.refresh();
    this.notice = `Due date saved for "${a.test.title}".`;
  }, 'We could not save that due date.');

  private unassign = (a: ClassAssignment) => {
    if (!window.confirm(`Take "${a.test.title}" off this class? Students who have not started it lose it; anyone who has started keeps their work.`)) {
      return;
    }
    return this.run(async () => {
      await classesStore.unassign(this.klass.id, a.id);
      await this.refresh();
    }, 'We could not remove that test.');
  };

  private unassignCourse = (course: { id: number; title: string }) => {
    if (!window.confirm(`Take every test from "${course.title}" off this class? Students who have not started a test lose it; anyone who has started keeps their work.`)) {
      return;
    }
    return this.run(async () => {
      await classesStore.unassignCourse(this.klass.id, course.id);
      await this.refresh();
    }, 'We could not remove that course.');
  };

  private removeStudent = (student: { id: number; name: string }) => {
    if (!window.confirm(`Take ${student.name} out of this class? Work they have started stays; this class's work they have not started is taken off their list. You stay connected.`)) {
      return;
    }
    return this.run(async () => {
      await classesStore.removeStudent(this.klass.id, student.id);
      await this.refresh();
    }, 'We could not remove that student.');
  };

  private downloadGradebook = () => this.run(async () => {
    saveCsv(await classesStore.gradebook(this.klass.id));
  }, 'We could not build the gradebook.');

  private deleteClass = () => {
    if (!window.confirm(`Delete ${this.klass.name}? Students keep the work they have started; this class's work nobody has started is taken off their lists. This cannot be undone.`)) {
      return;
    }
    return this.run(async () => {
      await classesStore.deleteClass(this.klass.id);
      navigate('/classes');
    }, 'We could not delete this class.');
  };

  private link(path: string, text: string) {
    return <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  /** Courses the class has tests from, in the order they first appear. */
  private get assignedCourses(): { id: number; title: string }[] {
    const seen = new Map<number, { id: number; title: string }>();
    for (const a of this.klass.assignments) {
      if (a.course && !seen.has(a.course.id)) {
        seen.set(a.course.id, a.course);
      }
    }
    return [...seen.values()];
  }

  private renderAssignment(a: ClassAssignment, total: number) {
    return (
      <li>
        <span class="title">{this.link(`/tests/${a.test.id}/results`, a.test.title)}</span>
        <span class="meta">
          {[a.course ? a.course.title : '', `${a.submitted_count} of ${total} submitted`, a.due_at ? `due ${formatDueDate(a.due_at)}` : 'no due date'].filter(Boolean).join(' · ')}
        </span>
        <span class="controls">
          <input
            type="date"
            aria-label={`Due date for ${a.test.title}`}
            value={this.dues[a.id] ?? ''}
            onInput={(e) => (this.dues = { ...this.dues, [a.id]: (e.target as HTMLInputElement).value })}
          />
          <button type="button" class="btn" aria-label={`Save due date for ${a.test.title}`} disabled={this.busy} onClick={() => this.saveDue(a)}>Save date</button>
          <button type="button" class="btn" aria-label={`Remove ${a.test.title} from the class`} disabled={this.busy} onClick={() => this.unassign(a)}>Remove</button>
        </span>
      </li>
    );
  }

  render() {
    if (this.notFound) {
      return <section><h1>Class not found</h1><p>{this.link('/classes', 'Back to your classes')}</p></section>;
    }
    if (!this.klass) {
      return <section><h1>Class</h1><p>{this.error || 'Loading…'}</p></section>;
    }
    const k = this.klass;
    const total = k.students.length;
    return (
      <section>
        <p class="back">{this.link('/classes', 'All classes')}</p>
        <h1>{k.name}</h1>
        {k.grade_level && <p class="meta">{gradeLabel(k.grade_level)}</p>}
        {this.error && <p class="error" role="alert">{this.error}</p>}
        {this.notice && <p class="notice" role="status">{this.notice}</p>}

        <div class="code-box">
          <h2>Class code</h2>
          {k.join_open ? (
            <p class="code">{spacedCode(k.join_code)}</p>
          ) : (
            <p>Joining is closed. Turn it back on below to let students join.</p>
          )}
          <p class="meta">Students sign in, open Classes and type this code. Everything assigned to the class reaches them, including students who join later.</p>
          <button type="button" class="btn" disabled={this.busy} onClick={this.rotate}>New code</button>
        </div>

        <h2>Assigned to the class</h2>
        <form class="assign" onSubmit={(e) => { e.preventDefault(); this.assignCourse(); }}>
          <label>
            Assign a course's tests
            <select onChange={(e) => (this.courseId = (e.target as HTMLSelectElement).value)}>
              <option value="" selected={this.courseId === ''}>Choose a course</option>
              {this.courses.map((c) => <option value={String(c.id)} selected={this.courseId === String(c.id)}>{c.title} ({c.test_count} test{c.test_count === 1 ? '' : 's'})</option>)}
            </select>
          </label>
          <button type="submit" class="btn-primary" disabled={this.busy || !this.courseId}>Assign course</button>
        </form>
        <p class="meta">To assign one test, open it and choose Assign. A course's tests come in without due dates; set them below.</p>
        {this.assignedCourses.length > 0 && (
          <ul class="courses">
            {this.assignedCourses.map((c) => (
              <li>
                <span>{this.link(`/courses/${c.id}`, c.title)}</span>
                <button type="button" class="btn" aria-label={`Remove every test from ${c.title}`} disabled={this.busy} onClick={() => this.unassignCourse(c)}>Remove course</button>
              </li>
            ))}
          </ul>
        )}
        {k.assignments.length === 0 && <p>Nothing assigned yet.</p>}
        <ul class="rows">{k.assignments.map((a) => this.renderAssignment(a, total))}</ul>

        <h2>Students ({total})</h2>
        {total === 0 && <p>Nobody has joined yet. Share the class code.</p>}
        <ul class="rows">
          {k.students.map((s) => (
            <li>
              <span class="title">{s.name}</span>
              <span class="meta">joined {formatDueDate(s.joined_at)}</span>
              <button type="button" class="btn" aria-label={`Remove ${s.name} from the class`} disabled={this.busy} onClick={() => this.removeStudent(s)}>Remove</button>
            </li>
          ))}
        </ul>
        {total > 0 && k.assignments.length > 0 && (
          <p><button type="button" class="btn" disabled={this.busy} onClick={this.downloadGradebook}>Download gradebook (CSV)</button></p>
        )}

        <form class="settings" onSubmit={(e) => { e.preventDefault(); this.save(); }}>
          <h2>Settings</h2>
          <label>
            Class name
            <input type="text" maxLength={100} required value={this.name} onInput={(e) => (this.name = (e.target as HTMLInputElement).value)} />
          </label>
          <label>
            Grade
            <select onChange={(e) => (this.grade = (e.target as HTMLSelectElement).value as GradeLevel | '')}>
              <option value="" selected={this.grade === ''}>No grade</option>
              {GRADE_LEVELS.map((g) => <option value={g.value} selected={this.grade === g.value}>{g.label}</option>)}
            </select>
          </label>
          <label class="check">
            <input type="checkbox" checked={this.joinOpen} onChange={(e) => (this.joinOpen = (e.target as HTMLInputElement).checked)} />
            Let students join with the code
          </label>
          <look-select
            value={this.look}
            label="Look for this class"
            hint="Your students see it until they pick their own look (a parent's choice comes first)."
            disabled={this.busy}
            onLookChange={(e) => (this.look = e.detail)}
          ></look-select>
          <button type="submit" class="btn-primary" disabled={this.busy || !this.name.trim()}>Save</button>
        </form>

        <p><button type="button" class="btn" disabled={this.busy} onClick={this.deleteClass}>Delete class</button></p>
      </section>
    );
  }
}
