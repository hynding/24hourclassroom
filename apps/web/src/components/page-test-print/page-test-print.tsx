import { Component, h, Prop, State } from '@stencil/core';
import { answerView, textWithMath } from '../../services/rich-text';
import { ApiError } from '@24hc/api-client';
import { GRADE_LEVELS, Question, SUBJECTS, TestView } from '@24hc/shared';
import { renderFigure } from '../../services/question-figure';
import { testsStore } from '../../services/tests-store';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { assertNever } from '../../services/assert-never';
import { keyFor, showsStimulus } from '../../services/question-format';

const LONG_ANSWER_RULES = 8;

/** Print versions of a test with randomized numbers: each its own fixed draw. */
const PRINT_VERSIONS = ['A', 'B', 'C', 'D'];

@Component({ tag: 'page-test-print', styleUrl: 'page-test-print.css', shadow: true })
export class PageTestPrint {
  @Prop() testId?: number;

  @State() test: TestView | null = null;
  @State() notFound = false;
  @State() error = false;
  /** Set when the test has randomized numbers: which version is on the page. */
  @State() version: string | null = null;

  async componentWillLoad() {
    if (!this.testId) {
      this.notFound = true;
      return;
    }
    const asked = new URLSearchParams(window.location.search).get('version');
    try {
      const test = await testsStore.getTest(this.testId);
      // The author's own view keeps `{a}` as written; a paper needs numbers.
      if (test.questions.some((q) => q.params)) {
        await this.showVersion(PRINT_VERSIONS.includes(asked ?? '') ? asked : 'A');
      } else {
        this.test = test;
      }
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.error = true;
      }
    }
  }

  async showVersion(version: string) {
    this.test = await testsStore.getTest(this.testId, version);
    this.version = version;
    const url = new URL(window.location.href);
    url.searchParams.set('version', version);
    window.history?.replaceState?.(window.history.state, '', url.pathname + url.search);
  }

  /** The server strips answers for non-authors, so this flag alone reveals nothing. */
  private get wantsKey(): boolean {
    return new URLSearchParams(window.location.search).get('key') === '1';
  }

  private label(list: { value: string; label: string }[], value: string) {
    return list.find((o) => o.value === value)?.label ?? value;
  }

  /** The space left for a written answer -- nothing for option types, whose choices are the answer space. */
  private renderAnswerSpace(q: Question) {
    switch (q.type) {
      case 'multiple_choice':
      case 'multi_select':
      case 'fill_blank':
        return null;
      case 'true_false':
        return <p class="tf"><span>☐ True</span><span>☐ False</span></p>;
      case 'short_answer':
      case 'numeric':
      case 'expression':
        return <div class="answer-line"></div>;
      case 'long_answer':
        return <div class="answer-block">{Array.from({ length: LONG_ANSWER_RULES }, () => <div class="rule"></div>)}</div>;
      case 'proof_order':
        return <p>Write the letters of the blocks your proof uses, in order: ______________________________</p>;
      case 'proof_table': {
        const rows = Math.max(4, (Array.isArray(q.answer) ? q.answer.length : 0) + 2);
        return (
          <table class="proof-table">
            <thead><tr><th scope="col">Statement</th><th scope="col">Reason</th></tr></thead>
            <tbody>{Array.from({ length: rows }, () => <tr><td></td><td></td></tr>)}</tbody>
          </table>
        );
      }
      case 'graph':
        return <graph-input graph={q.graph} blank label={`Question ${q.position + 1}`}></graph-input>;
      default:
        return assertNever(q.type, 'question type');
    }
  }

  render() {
    if (this.notFound) {
      return <article><h1>Test not found</h1></article>;
    }
    if (this.error) {
      return <article><p>We could not load this test.</p></article>;
    }
    if (!this.test) {
      return <article><p>Loading…</p></article>;
    }
    const t = this.test;
    const hasAnswers = t.questions.some((q) => 'answer' in q);
    return (
      <article>
        <header>
          <h1>{t.title}{this.version && <span class="version"> · Version {this.version}</span>}</h1>
          {this.version && (
            <p class="no-print versions">
              <label>
                Version{' '}
                <select onInput={(e) => void this.showVersion((e.target as HTMLSelectElement).value).catch(() => (this.error = true))}>
                  {PRINT_VERSIONS.map((v) => <option value={v} selected={v === this.version}>{v}</option>)}
                </select>
              </label>{' '}
              Each version draws its own numbers for the questions with random numbers; its answer key matches.
            </p>
          )}
          <p class="meta">{this.label(SUBJECTS, t.subject)} · {this.label(GRADE_LEVELS, t.grade_level)} · {t.author.name}</p>
          <p class="name-line">Name: ______________________________ Date: ______________</p>
          {t.description && <p class="instructions">{t.description}</p>}
        </header>
        <ol class="questions">
          {t.questions.map((q, i) => (
            <li>
              {showsStimulus(t.questions, i) && <div class="stimulus"><rich-text text={q.stimulus}></rich-text></div>}
              <div class="prompt"><rich-text text={q.prompt}></rich-text> <span class="meta">({q.points} pt{q.points === 1 ? '' : 's'})</span></div>
              {renderFigure(q.figure)}
              {q.options && q.type === 'proof_table' && <p class="meta">Reasons you can use: {q.options.join('; ')}</p>}
              {q.options && q.type !== 'proof_table' && (
                <ol class="options">{q.options.map((opt) => <li>{textWithMath(opt)}</li>)}</ol>
              )}
              {q.work && <p class="meta">Show your work.</p>}
              {q.work ? <div class="answer-block">{Array.from({ length: LONG_ANSWER_RULES }, () => <div class="rule"></div>)}</div> : this.renderAnswerSpace(q)}
            </li>
          ))}
        </ol>
        {this.wantsKey && hasAnswers && (
          <section class="key">
            <h2>Answer key</h2>
            <ol>{t.questions.map((q) => <li>{answerView(q.type, keyFor(q, q.answer))}</li>)}</ol>
          </section>
        )}
        <button type="button" class="btn no-print" onClick={() => window.print()}>Print</button>
      </article>
    );
  }
}
