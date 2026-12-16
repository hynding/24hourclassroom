import { Component, h, Prop, State } from '@stencil/core';
import { answerView, textWithMath } from '../../services/rich-text';
import { ApiError } from '@24hc/api-client';
import { Attempt, AttemptQuestion, hasRole, SUPPORTER_ROLES } from '@24hc/shared';
import { renderFigure } from '../../services/question-figure';
import { testsStore } from '../../services/tests-store';
import { navigate } from '../../services/navigate';
import { authStore } from '../../services/auth-store';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { optionOrder } from '../../services/option-order';
import { QuestionInput } from '../../services/question-input';
import { isYoungGrade, questionSpeech, readingPrefs, stopSpeaking, subscribeReading } from '../../services/read-aloud';
import { formatAnswer, formatResponse, isTextResponse, optionChosen, showsStimulus } from '../../services/question-format';

const AUTOSAVE_MS = 2000;

@Component({ tag: 'page-attempt', styleUrl: 'page-attempt.css', shadow: true })
export class PageAttempt {
  @Prop() attemptId?: number;

  @State() attempt: Attempt | null = null;
  @State() responses: Record<number, unknown> = {};
  @State() notFound = false;
  @State() error = '';
  @State() busy = false;
  @State() saving = false;

  private timer: ReturnType<typeof setTimeout> | null = null;
  private dirty = false;
  private inflight: Promise<void> | null = null;

  /** Bumped when a reading switch or the speaking state changes, to re-render. */
  @State() readingTick = 0;
  private unsubscribeReading?: () => void;

  connectedCallback() {
    this.unsubscribeReading = subscribeReading(() => this.readingTick++);
  }

  async componentWillLoad() {
    await this.load();
  }

  disconnectedCallback() {
    this.unsubscribeReading?.();
    stopSpeaking();
    // Clearing the timer alone DISCARDS the last edit: navigating away inside
    // the 2s debounce window left the pending change unsent. flush() already
    // clears the timer, no-ops when nothing is dirty, and swallows its own
    // failures, so firing it is safe from a teardown path that cannot await.
    void this.flush();
  }

  private async load() {
    if (!this.attemptId) {
      this.notFound = true;
      return;
    }
    try {
      this.attempt = await testsStore.getAttempt(this.attemptId);
      this.responses = Object.fromEntries(
        this.attempt.questions.filter((q) => q.response !== null && q.response !== undefined).map((q) => [q.id, q.response]),
      );
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.error = 'We could not load this attempt.';
      }
    }
  }

  setResponse(questionId: number, value: unknown) {
    this.responses = { ...this.responses, [questionId]: value };
    this.dirty = true;
    if (this.timer) {
      clearTimeout(this.timer);
    }
    // Shares the caller's single 60/min throttle bucket with everything
    // else, so never save more often than once per pause in typing.
    this.timer = setTimeout(() => this.flush(), AUTOSAVE_MS);
  }

  private async flush(): Promise<void> {
    if (this.timer) {
      clearTimeout(this.timer);
      this.timer = null;
    }
    // A save already in flight must finish (and clear/keep `dirty`) before
    // this call decides whether there is anything left to send -- otherwise
    // a change made while the request was in the air both starts a second,
    // overlapping save AND gets its own `dirty = false` clobbered by the
    // first request's completion.
    //
    // This has to be a loop, not a single await: when two callers (e.g. a
    // timer flush and submit()'s flush) are both parked on the same
    // `inflight`, they both resume the instant it settles. `this.inflight =
    // (async () => { ... })()` assigns synchronously -- the IIFE runs up to
    // its first await before flush() returns control -- so whichever waiter
    // resumes first and finds itself still dirty starts a new save and
    // publishes a NEW `inflight` before the second waiter's loop re-checks.
    // The second waiter then joins THAT promise instead of racing it, and
    // wakes up to find `dirty` already false, so it sends nothing.
    while (this.inflight) {
      await this.inflight;
    }
    if (!this.dirty || !this.attempt) {
      return;
    }
    const attempt = this.attempt;
    // Responses is replaced wholesale on every setResponse(), so capturing
    // the reference here gives a sound "nothing changed since I started"
    // token: if `this.responses` still IS `sent` when the request resolves,
    // no edit landed while it was in flight and it is safe to clear dirty.
    const sent = this.responses;
    this.saving = true;
    this.inflight = (async () => {
      try {
        await testsStore.saveAttempt(attempt.id, sent);
        if (this.responses === sent) {
          this.dirty = false;
        }
      } catch (e) {
        // A 429 (or any transient failure) is retried on the next change;
        // the student is never told their autosave failed mid-question. A
        // 409 means the attempt was submitted elsewhere -- reload to show it.
        if (e instanceof ApiError && e.status === 409) {
          await this.load();
        } else {
          recoverFromExpiredSession(e);
        }
      } finally {
        this.saving = false;
        this.inflight = null;
      }
    })();
    await this.inflight;
  }

  // A keystroke that raced the submit (typed after flush() sent its last
  // save, before submitAttempt settled) must not fire a save against an
  // attempt that is already graded server-side -- whether submit() itself
  // succeeded or a 409 revealed it was already submitted elsewhere.
  private settle() {
    if (this.timer) {
      clearTimeout(this.timer);
      this.timer = null;
    }
    this.dirty = false;
  }

  async submit() {
    // Bare `confirm` is unusable here: Stencil's spec testing wipes any
    // override set before mount() (newSpecPage resets the mock window), and
    // once bound the bare global never re-reads a later reassignment anyway
    // -- go through `window.confirm` so a test-time override is honoured.
    if (!this.attempt || !window.confirm('Submit this attempt? You can start another one afterwards.')) {
      return;
    }
    this.busy = true;
    this.error = '';
    try {
      await this.flush();
      this.attempt = await testsStore.submitAttempt(this.attempt.id);
      this.settle();
    } catch (e) {
      if (e instanceof ApiError && e.status === 409) {
        await this.load();
        this.settle();
      } else if (!recoverFromExpiredSession(e)) {
        this.error = 'We could not submit this attempt. Please try again.';
      }
    } finally {
      this.busy = false;
    }
  }

  /**
   * Someone else's attempt: a parent or guardian reading a connected
   * student's review (or a grader who followed a link). The review then says
   * "Sam's answer", and the way back is the student's page, not the test.
   */
  private viewingOther(): boolean {
    const me = authStore.currentUser;
    return !!me && !!this.attempt && me.id !== this.attempt.student.id;
  }

  private answerLabel(): string {
    return this.viewingOther() ? `${this.attempt.student.name}'s answer` : 'Your answer';
  }

  private renderInput(q: AttemptQuestion, speak: boolean) {
    return <QuestionInput question={q} value={this.responses[q.id]} order={this.order(q)} speak={speak} onChange={(value) => this.setResponse(q.id, value)} />;
  }

  /** Shuffled per attempt: the same order on every reload and in the review, a new one on a retake. */
  private order(q: AttemptQuestion): number[] {
    return optionOrder(q, `attempt-${this.attemptId}`);
  }

  private stimulus(questions: AttemptQuestion[], i: number, speak = false) {
    if (!showsStimulus(questions, i)) {
      return null;
    }
    return (
      <div class="stimulus">
        {speak && <read-aloud-button text={questions[i].stimulus} label={`Read the passage for question ${i + 1} aloud`}></read-aloud-button>}
        <rich-text text={questions[i].stimulus}></rich-text>
      </div>
    );
  }

  /** Each option with the student's pick and the correct one marked, plus its rationale when written. */
  private renderExplainedOptions(q: AttemptQuestion, answer: unknown) {
    // No option carries "(your answer)" when nothing was picked, so say so
    // in words; otherwise a skipped item reads as if it was answered.
    const skipped = q.response === null || q.response === undefined || (Array.isArray(q.response) && q.response.length === 0);
    return [
      skipped && <p>{this.answerLabel()}: <strong>{answerView(q.type, formatResponse(q, null))}</strong></p>,
      <ol class="options explained">
        {this.order(q).map((i) => {
          const picked = optionChosen(q.response, i);
          const correct = optionChosen(answer, i);
          return (
            <li class={{ picked, correct }}>
              <span class="option-text">{textWithMath(q.options[i])}</span>
              {picked && <span class="meta"> ({this.viewingOther() ? `${this.attempt.student.name}'s answer` : 'your answer'})</span>}
              {correct && <span class="meta"> (correct)</span>}
              {q.option_explanations[i] && <div class="rationale"><rich-text text={q.option_explanations[i]}></rich-text></div>}
            </li>
          );
        })}
      </ol>,
    ];
  }

  private renderAnswerLines(q: AttemptQuestion, answer: unknown) {
    const label = q.type === 'long_answer' ? 'Model answer' : 'Correct answer';
    if (isTextResponse(q.type)) {
      return [
        <p>{this.answerLabel()}:</p>,
        <p class="response">{answerView(q.type, formatResponse(q, q.response))}</p>,
        <p>{label}: {answerView(q.type, formatAnswer(q, answer))}</p>,
      ];
    }
    return [
      <p>{this.answerLabel()}: <strong>{answerView(q.type, formatResponse(q, q.response))}</strong></p>,
      <p>{label}: {answerView(q.type, formatAnswer(q, answer))}</p>,
    ];
  }

  private renderReview(q: AttemptQuestion, index: number, questions: AttemptQuestion[]) {
    const answer = q.graded_answer?.answer ?? q.answer;
    const points = q.graded_answer?.points ?? q.points;
    const status = q.awarded === null || q.awarded === undefined ? 'pending' : Number(q.awarded) >= points ? 'right' : Number(q.awarded) > 0 ? 'partial' : 'wrong';
    const explained = (q.type === 'multiple_choice' || q.type === 'multi_select') && Array.isArray(q.option_explanations) && Array.isArray(q.options);
    return (
      <li class={status}>
        {this.stimulus(questions, index)}
        <div class="prompt"><span class="num">{index + 1}.</span> <rich-text text={q.prompt}></rich-text></div>
        {renderFigure(q.figure)}
        {explained ? this.renderExplainedOptions(q, answer) : this.renderAnswerLines(q, answer)}
        <p class="meta">{q.awarded === null || q.awarded === undefined ? 'Awaiting grading' : `${q.awarded} / ${points}`}</p>
        {q.explanation && <div class="explanation"><rich-text text={q.explanation}></rich-text></div>}
      </li>
    );
  }

  render() {
    if (this.notFound) {
      return <section><h1>Attempt not found</h1></section>;
    }
    if (!this.attempt) {
      return <section><p>{this.error || 'Loading…'}</p></section>;
    }
    const a = this.attempt;
    if (a.submitted_at) {
      return (
        <section>
          <h1>{a.test.title}</h1>
          {this.viewingOther() && <p class="meta">{a.student.name}'s submitted attempt</p>}
          <p class="score">
            {a.score} / {a.max_score}
            {a.ungraded_count > 0 && ` · ${a.ungraded_count} answer${a.ungraded_count === 1 ? '' : 's'} awaiting grading`}
          </p>
          <ol class="review">{a.questions.map((q, i) => this.renderReview(q, i, a.questions))}</ol>
          {this.viewingOther() && hasRole(SUPPORTER_ROLES, authStore.currentUser?.role)
            ? <a href={`/students/${a.student.id}`} onClick={(e) => { e.preventDefault(); navigate(`/students/${a.student.id}`); }}>Back to {a.student.name}</a>
            : <a href={`/tests/${a.test.id}`} onClick={(e) => { e.preventDefault(); navigate(`/tests/${a.test.id}`); }}>Back to test</a>}
        </section>
      );
    }
    const young = isYoungGrade(a.test.grade_level);
    const reading = readingPrefs(young);
    const speak = reading.readAloud;
    return (
      <section class={{ 'big-view': reading.bigView }}>
        <h1>{a.test.title}</h1>
        <p class="meta">{this.saving ? 'Saving…' : 'Your answers save automatically.'}</p>
        <reading-tools young={young}></reading-tools>
        {this.error && <p class="error">{this.error}</p>}
        <ol class="questions">
          {a.questions.map((q, i) => (
            <li>
              {this.stimulus(a.questions, i, speak)}
              <div class="prompt">
                <span class="num">{i + 1}.</span> <rich-text text={q.prompt}></rich-text> <span class="meta">({q.points} pt{q.points === 1 ? '' : 's'})</span>
                {speak && <read-aloud-button text={questionSpeech(q, this.order(q))} label={`Read question ${i + 1} aloud`}></read-aloud-button>}
              </div>
              {renderFigure(q.figure)}
              {this.renderInput(q, speak)}
            </li>
          ))}
        </ol>
        <button type="button" class="btn-primary" disabled={this.busy} onClick={() => this.submit()}>Submit</button>
      </section>
    );
  }
}
