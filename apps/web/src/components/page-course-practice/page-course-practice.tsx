import { Component, h, Prop, State } from '@stencil/core';
import { answerView, textWithMath, unwrapLines } from '../../services/rich-text';
import { ApiError } from '@24hc/api-client';
import { MathResponse, PracticeResult, PracticeTest, Question } from '@24hc/shared';
import { renderFigure } from '../../services/question-figure';
import { coursesStore } from '../../services/courses-store';
import { authStore } from '../../services/auth-store';
import { adoptCanonicalPath, navigate } from '../../services/navigate';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { courseItemTitle } from '../../services/course-format';
import { practiceMeta, setPageMeta } from '../../services/page-meta';
import { setLooks } from '../../services/theme-store';
import { newSeed, optionOrder } from '../../services/option-order';
import { QuestionInput } from '../../services/question-input';
import { isYoungGrade, questionSpeech, readingPrefs, stopSpeaking, subscribeReading } from '../../services/read-aloud';
import { formatAnswer, formatResponse, isTextResponse, optionChosen, showsStimulus } from '../../services/question-format';

/**
 * Practice mode for a course's test, open to anyone who can see the course.
 * Two ways through, and the visitor can mix them: reveal any one answer as
 * they go, or finish and see every answer with a score. Responses live in
 * this component and vanish with it -- there is no autosave and no
 * attempt; "finish" is one check the server grades with the same scorer a
 * real attempt uses. For a signed-in learner that check also keeps their
 * best and latest score (`progress`), which only they ever see.
 *
 * The test's discussion and each question's sit here too: the same
 * threads as on the test's own page (target `test` / `question`), so a
 * practice page widens nobody's access. The author's comments-off switch
 * hides them from everyone else, as page-test does.
 */
@Component({ tag: 'page-course-practice', styleUrl: 'page-course-practice.css', shadow: true })
export class PageCoursePractice {
  @Prop() courseId?: number;
  @Prop() testId?: number;

  @State() test: PracticeTest | null = null;
  @State() responses: Record<number, unknown> = {};
  /** Question ids whose answer the visitor has shown. */
  @State() revealed: Record<number, boolean> = {};
  /** Written steps, kept on the page only (practice saves nothing). */
  @State() work: Record<number, MathResponse[]> = {};
  @State() result: PracticeResult | null = null;
  @State() notFound = false;
  @State() loadError = false;
  @State() busy = false;
  @State() error = '';
  /**
   * One run: its shuffle of the options (option-order.ts) and its randomized
   * numbers, which the server draws from this seed and grades by it.
   */
  private seed = newSeed();
  /** Bumped when a reading switch or the speaking state changes, to re-render. */
  @State() readingTick = 0;
  private unsubscribeReading?: () => void;

  connectedCallback() {
    this.unsubscribeReading = subscribeReading(() => this.readingTick++);
  }

  disconnectedCallback() {
    setLooks({ page: null });
    this.unsubscribeReading?.();
    stopSpeaking();
  }

  async componentWillLoad() {
    if (!this.courseId || !this.testId) {
      this.notFound = true;
      return;
    }
    try {
      this.test = await coursesStore.getPracticeTest(this.courseId, this.testId, this.seed);
      adoptCanonicalPath(`${this.test.course.path}/tests/${this.testId}`, `/courses/${this.courseId}/tests/${this.testId}`);
      setPageMeta(practiceMeta(this.test));
      setLooks({ page: this.test.course.look ?? null });
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.loadError = true;
      }
    }
  }

  setResponse(questionId: number, value: unknown) {
    this.responses = { ...this.responses, [questionId]: value };
  }

  toggleReveal(questionId: number) {
    this.revealed = { ...this.revealed, [questionId]: !this.revealed[questionId] };
  }

  async finish() {
    this.busy = true;
    this.error = '';
    try {
      this.result = await coursesStore.checkPractice(this.test.course.id, this.test.id, this.responses, this.seed);
      if (this.result.progress) {
        this.test = { ...this.test, progress: this.result.progress };
      }
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        // Unpublished (or the test taken out of the course) since the load.
        this.test = null;
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.error = e instanceof ApiError && e.status === 422 ? e.message : 'We could not check your answers. Please try again.';
      }
    } finally {
      this.busy = false;
    }
  }

  /** A new run: new option order and, where the test has them, new numbers. */
  async retry() {
    const seed = newSeed();
    try {
      const next = await coursesStore.getPracticeTest(this.test.course.id, this.test.id, seed);
      this.seed = seed;
      this.test = { ...next, progress: next.progress ?? this.test.progress };
    } catch (e) {
      // Keep the current numbers: the run can still be taken again as it is.
      recoverFromExpiredSession(e);
    }
    this.responses = {};
    this.revealed = {};
    this.work = {};
    this.result = null;
    this.error = '';
    window.scrollTo?.(0, 0);
  }

  /** Options are shuffled per run (option-order.ts), so "B" means something different to each reader. */
  private static readonly HINT = 'Options are shuffled for each person, so quote an option\'s words rather than its letter.';

  /** Open, or closed but this is the author come to read and clear what was said (page-test's rule). */
  private get showsComments(): boolean {
    return !!this.test && (this.test.comments_enabled || authStore.currentUser?.id === this.test.author.id);
  }

  private link(path: string, text: string) {
    return <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  private awarded(q: Question): number | null | undefined {
    return this.result?.results.find((r) => r.question_id === q.id)?.awarded;
  }

  /** right / partial / wrong / self (no scorer can mark it), or '' before finishing. */
  private status(q: Question): string {
    if (!this.result) {
      return '';
    }
    const awarded = this.awarded(q);
    if (awarded === null || awarded === undefined) {
      return 'self';
    }
    return awarded >= q.points ? 'right' : awarded > 0 ? 'partial' : 'wrong';
  }

  /** The label beside a non-option answer; only two types word it differently. */
  private answerLabel(q: Question): string {
    return q.type === 'fill_blank' ? 'Accepted answers' : q.type === 'long_answer' ? 'Model answer' : q.type === 'proof_table' ? 'Model proof' : q.type === 'proof_order' ? 'A correct order' : 'Correct answer';
  }

  /**
   * The answer, its rationale and explanation. After finishing it also
   * shows what the visitor put down; before, the inputs above already do.
   */
  private renderKey(q: Question, speak = false) {
    const finished = this.result !== null;
    const response = this.responses[q.id];
    const explained = (q.type === 'multiple_choice' || q.type === 'multi_select') && Array.isArray(q.options);
    const skipped = response === null || response === undefined || response === '' || (Array.isArray(response) && response.length === 0);
    return (
      <div class="key" id={`key-${q.id}`}>
        {explained
          ? [
              finished && skipped && <p>Your answer: <strong>{answerView(q.type, formatResponse(q, null))}</strong></p>,
              <ol class="options explained">
                {optionOrder(q, this.seed).map((i) => {
                  const picked = finished && optionChosen(response, i);
                  const correct = optionChosen(q.answer, i);
                  return (
                    <li class={{ picked, correct }}>
                      <span class="option-text">{textWithMath(q.options[i])}</span>
                      {picked && <span class="meta"> (your answer)</span>}
                      {correct && <span class="meta"> (correct)</span>}
                      {q.option_explanations?.[i] && <div class="rationale"><rich-text text={q.option_explanations[i]}></rich-text></div>}
                    </li>
                  );
                })}
              </ol>,
            ]
          : [
              finished && (isTextResponse(q.type)
                ? [<p>Your answer:</p>, <p class="response">{answerView(q.type, formatResponse(q, skipped ? null : response))}</p>]
                : <p>Your answer: <strong>{answerView(q.type, formatResponse(q, skipped ? null : response))}</strong></p>),
              <p>{this.answerLabel(q)}: {answerView(q.type, formatAnswer(q, q.answer))}</p>,
            ]}
        {q.rubric?.length > 0 && (
          <div class="rubric">
            <p>How it is marked:</p>
            <ul>{q.rubric.map((row) => <li>{row.text} ({row.points} pt{row.points === 1 ? '' : 's'})</li>)}</ul>
          </div>
        )}
        {q.explanation && (
          <div class="explanation">
            {speak && <read-aloud-button text={q.explanation} label="Read the explanation aloud"></read-aloud-button>}
            <rich-text text={q.explanation}></rich-text>
          </div>
        )}
      </div>
    );
  }

  private renderQuestion(q: Question, index: number, questions: Question[], speak: boolean) {
    const finished = this.result !== null;
    const shown = finished || !!this.revealed[q.id];
    const awarded = this.awarded(q);
    return (
      <li class={this.status(q)}>
        {showsStimulus(questions, index) && (
          <div class="stimulus">
            {speak && <read-aloud-button text={q.stimulus} label={`Read the passage for question ${index + 1} aloud`}></read-aloud-button>}
            <rich-text text={q.stimulus}></rich-text>
          </div>
        )}
        <div class="prompt">
          <span class="num">{index + 1}.</span> <rich-text text={q.prompt}></rich-text> <span class="meta">({q.points} pt{q.points === 1 ? '' : 's'})</span>
          {speak && <read-aloud-button text={questionSpeech(q, optionOrder(q, this.seed))} label={`Read question ${index + 1} aloud`}></read-aloud-button>}
        </div>
        {renderFigure(q.figure)}
        {!finished && <QuestionInput question={q} value={this.responses[q.id]} order={optionOrder(q, this.seed)} speak={speak} onChange={(value) => this.setResponse(q.id, value)} />}
        {q.work && (
          <work-steps
            steps={this.work[q.id] ?? []}
            check={q.work.check}
            required={q.work.required}
            readonly={finished}
            label={`Question ${index + 1}`}
            onStepsChange={(e: CustomEvent<MathResponse[]>) => (this.work = { ...this.work, [q.id]: e.detail })}
          ></work-steps>
        )}
        {!finished && (
          <button type="button" class="btn reveal" aria-expanded={shown ? 'true' : 'false'} aria-controls={`key-${q.id}`} onClick={() => this.toggleReveal(q.id)}>
            {shown ? 'Hide answer' : 'Show answer'}
          </button>
        )}
        {shown && this.renderKey(q, speak)}
        {finished && (
          <p class="meta mark">
            {awarded === null || awarded === undefined ? 'Not marked automatically: compare your answer with the one above.' : `${awarded} / ${q.points}`}
            {this.revealed[q.id] && ' · answer shown before finishing'}
          </p>
        )}
        {this.showsComments && <comment-thread key={`q${q.id}`} compact targetType="question" targetId={q.id} hint={PageCoursePractice.HINT}></comment-thread>}
      </li>
    );
  }

  render() {
    if (this.notFound) {
      return <section><h1>Practice not available</h1><p>This test is not part of a course available to you.</p></section>;
    }
    if (this.loadError) {
      return <section><h1>Practice</h1><p>We could not load this test. Please try again.</p></section>;
    }
    if (!this.test) {
      return <section><p>Loading…</p></section>;
    }
    const t = this.test;
    const r = this.result;
    const young = isYoungGrade(t.grade_level);
    const reading = readingPrefs(young);
    return (
      <section class={{ 'big-view': reading.bigView }}>
        <p class="crumb">{this.link(`/courses/${t.course.id}`, t.course.title)}</p>
        <h1>{courseItemTitle(t.course.title, t.title)}</h1>
        <p class="meta">
          {t.question_count} question{t.question_count === 1 ? '' : 's'} · practice mode, {t.progress ? 'your best score is saved for you' : 'nothing is saved'}
          {t.progress?.runs > 0 && t.progress.best_max > 0 && ` · your best so far: ${t.progress.best_score} / ${t.progress.best_max}`}
        </p>
        {t.description && <rich-text blocks text={unwrapLines(t.description)}></rich-text>}
        <reading-tools young={young}></reading-tools>

        {r
          ? (
            <div class="result" role="status">
              <p class="score">You scored {r.score} / {r.max_score}</p>
              {r.progress && r.progress.best_max > 0 && (
                <p class="meta">Saved. Your best on this test: {r.progress.best_score} / {r.progress.best_max} marked point{r.progress.best_max === 1 ? '' : 's'}.</p>
              )}
              {r.ungraded_count > 0 && (
                <p class="meta">{r.ungraded_count} answer{r.ungraded_count === 1 ? ' is' : 's are'} not marked automatically and not counted: compare {r.ungraded_count === 1 ? 'it' : 'them'} with the answer shown below.</p>
              )}
            </div>
          )
          : <p class="notice">Answer the questions and finish to see your results, or show any answer as you go.</p>}

        {this.error && <p class="error">{this.error}</p>}

        <ol class="questions">{t.questions.map((q, i) => this.renderQuestion(q, i, t.questions, reading.readAloud))}</ol>

        <div class="actions">
          {r
            ? <button type="button" class="btn-primary" onClick={() => this.retry()}>Try again</button>
            : <button type="button" class="btn-primary" disabled={this.busy} onClick={() => this.finish()}>Finish and see results</button>}
          {this.link(`/courses/${t.course.id}`, 'Back to the course')}
        </div>

        {this.showsComments
          ? <comment-thread key={`t${t.id}`} targetType="test" targetId={t.id} hint={PageCoursePractice.HINT}></comment-thread>
          : <p class="meta">Comments are turned off for this test.</p>}
      </section>
    );
  }
}
