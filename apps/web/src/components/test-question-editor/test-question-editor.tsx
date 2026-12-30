import { Component, Event, EventEmitter, h, Prop, State } from '@stencil/core';
import { BLANK_MARKER, EXPRESSION_FORMS, GRAPH_KINDS, GraphConfig, GraphKind, GraphPoint, NumberLineMark, EXPRESSION_KINDS, ExpressionAnswer, ExpressionForm, ExpressionKind, MathResponse, ParamVar, ProofBlockRule, ProofRow, QUESTION_TYPES, QuestionInput, QuestionParams, QuestionSample, QuestionType, RubricRow } from '@24hc/shared';
import { blankQuestion } from '../../services/question-shapes';
import { testsStore } from '../../services/tests-store';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { assertNever } from '../../services/assert-never';
import { hasMath, unclosedMath } from '../../services/math';
import { answerView, textWithMath } from '../../services/rich-text';
import { keyFor } from '../../services/question-format';

const MAX_ACCEPTED_ANSWERS = 10;

/** Proof blocks, reasons and rows (QuestionType::maxOptions, QuestionRules::PROOF_ROWS_MAX). */
const MAX_PROOF_ITEMS = 20;

/** Letters offered for new random values, in order (no e: Euler's number; no x or y: usually the unknowns). */
const PARAM_LETTERS = 'abcdfghkmnpqrstuvwz'.split('');

/** "1, -1, 2" as numbers; anything that is not a number is dropped. */
function parseChoices(text: string): number[] {
  return text.split(/[,\s]+/).filter(Boolean).map(Number).filter((n) => Number.isFinite(n));
}

@Component({ tag: 'test-question-editor', styleUrl: 'test-question-editor.css', shadow: true })
export class TestQuestionEditor {
  @Prop({ mutable: true }) question: QuestionInput;
  @Prop() index = 0;
  @Prop() error?: string;
  /** The previous question's stimulus, offered as a one-click copy so a set shares it verbatim. */
  @Prop() previousStimulus?: string | null;
  /** Preview link for the question's current picture, when the page has one. */
  @Prop() figureUrl?: string;

  @State() uploading = false;
  @State() figureError = '';
  @State() samples: QuestionSample[] | null = null;
  @State() previewError = '';
  @State() previewing = false;

  @Event() questionChange: EventEmitter<QuestionInput>;
  @Event() questionRemove: EventEmitter<void>;
  @Event() questionMove: EventEmitter<-1 | 1>;
  /** A new picture's id and preview link, so the page can show it again after re-render. */
  @Event() figureUploaded: EventEmitter<{ id: number; url: string }>;

  async uploadFigure(file: File | undefined) {
    if (!file) {
      return;
    }
    this.uploading = true;
    this.figureError = '';
    try {
      const figure = await testsStore.uploadFigure(file);
      this.figureUploaded.emit(figure);
      this.emit({ ...this.question, figure_id: figure.id, figure_alt: this.question.figure_alt ?? '' });
    } catch (e) {
      if (recoverFromExpiredSession(e)) {
        return;
      }
      const errors = (e as { errors?: Record<string, string[]> }).errors;
      this.figureError = errors?.file?.[0] ?? 'That picture could not be uploaded.';
    } finally {
      this.uploading = false;
    }
  }

  removeFigure() {
    const { figure_id, figure_alt, ...rest } = this.question;
    this.emit(rest);
  }

  private renderFigureField() {
    const q = this.question;
    return (
      <fieldset class="figure">
        <legend>Picture (optional)</legend>
        {q.figure_id ? (
          [
            this.figureUrl && <img class="figure-preview" src={this.figureUrl} alt="" />,
            <label>
              Describe the picture for screen readers
              <input type="text" required maxLength={500} value={q.figure_alt ?? ''} onInput={(e) => this.set('figure_alt', (e.target as HTMLInputElement).value)} />
            </label>,
            <button type="button" class="btn" onClick={() => this.removeFigure()}>Remove picture</button>,
          ]
        ) : (
          <label>
            Add a PNG or JPEG
            <input type="file" accept="image/png,image/jpeg" disabled={this.uploading} onChange={(e) => this.uploadFigure((e.target as HTMLInputElement).files?.[0])} />
          </label>
        )}
        {this.uploading && <p class="muted">Uploading…</p>}
        {this.figureError && <p class="error">{this.figureError}</p>}
      </fieldset>
    );
  }

  /**
   * Keeps a local copy in sync in addition to emitting: the parent is the
   * source of truth (its next render passes a fresh `question` prop that
   * overwrites this), but several edits can fire synchronously between two
   * parent renders -- e.g. two toggleCorrect() calls in the same tick --
   * and each must see the previous edit's result, not stale data.
   */
  private emit(next: QuestionInput) {
    this.question = next;
    this.questionChange.emit(next);
  }

  setType(type: QuestionType) {
    this.emit(blankQuestion(type, this.question));
  }

  setOption(i: number, text: string) {
    const options = [...(this.question.options ?? [])];
    options[i] = text;
    this.emit({ ...this.question, options });
  }

  addOption() {
    const options = [...(this.question.options ?? []), ''];
    const { option_explanations, ...rest } = this.question;
    this.emit({ ...rest, options, ...this.rationalesFor(options.length, (r) => [...r, '']) });
  }

  removeOption(i: number) {
    const options = (this.question.options ?? []).filter((_, j) => j !== i);
    const answer = Array.isArray(this.question.answer)
      ? (this.question.answer as number[]).filter((a) => a !== i).map((a) => (a > i ? a - 1 : a))
      : Math.max(0, Math.min((this.question.answer as number) > i ? (this.question.answer as number) - 1 : (this.question.answer as number), options.length - 1));
    const { option_explanations, ...rest } = this.question;
    this.emit({ ...rest, options, answer, ...this.rationalesFor(options.length, (r) => r.filter((_, j) => j !== i)) });
  }

  toggleCorrect(i: number) {
    const current = (this.question.answer as number[]) ?? [];
    const answer = current.includes(i) ? current.filter((a) => a !== i) : [...current, i].sort((a, b) => a - b);
    this.emit({ ...this.question, answer });
  }

  /** The rationale list padded to one entry per option, so edits stay parallel. */
  private rationales(): string[] {
    const list = this.question.option_explanations ?? [];
    return (this.question.options ?? []).map((_, i) => list[i] ?? '');
  }

  /**
   * `option_explanations` must have exactly one entry per option when
   * present, and is omitted entirely when every entry is blank so a test
   * written before rationales existed round-trips byte-for-byte.
   */
  private rationalesFor(length: number, mutate: (current: string[]) => string[]): Pick<QuestionInput, 'option_explanations'> {
    if (!this.question.option_explanations) {
      return {};
    }
    const next = mutate(this.rationales()).slice(0, length);
    while (next.length < length) {
      next.push('');
    }
    return next.some((r) => r !== '') ? { option_explanations: next } : {};
  }

  setRationale(i: number, text: string) {
    const list = this.rationales();
    list[i] = text;
    const { option_explanations, ...rest } = this.question;
    this.emit(list.some((r) => r !== '') ? { ...rest, option_explanations: list } : rest);
  }

  private accepted(): string[] {
    return Array.isArray(this.question.answer) ? (this.question.answer as string[]) : [''];
  }

  setAccepted(i: number, text: string) {
    const answer = [...this.accepted()];
    answer[i] = text;
    this.emit({ ...this.question, answer });
  }

  addAccepted() {
    if (this.accepted().length >= MAX_ACCEPTED_ANSWERS) {
      return;
    }
    this.emit({ ...this.question, answer: [...this.accepted(), ''] });
  }

  removeAccepted(i: number) {
    const answer = this.accepted().filter((_, j) => j !== i);
    this.emit({ ...this.question, answer: answer.length ? answer : [''] });
  }

  private set<K extends keyof QuestionInput>(key: K, value: QuestionInput[K]) {
    this.emit({ ...this.question, [key]: value });
  }

  private renderOptions() {
    const q = this.question;
    const multi = q.type === 'multi_select';
    const rationales = this.rationales();
    return (
      <fieldset>
        <legend>Options (mark the correct {multi ? 'ones' : 'one'})</legend>
        {(q.options ?? []).map((opt, i) => (
          <div class="option-row">
            <div class="option">
              <input
                type={multi ? 'checkbox' : 'radio'}
                name={`correct-${this.index}`}
                checked={multi ? (q.answer as number[]).includes(i) : q.answer === i}
                onChange={() => (multi ? this.toggleCorrect(i) : this.set('answer', i))}
                aria-label={`Option ${i + 1} is correct`}
              />
              <input type="text" value={opt} placeholder={`Option ${i + 1}`} onInput={(e) => this.setOption(i, (e.target as HTMLInputElement).value)} />
              <button type="button" class="btn" disabled={(q.options ?? []).length <= 2} onClick={() => this.removeOption(i)}>Remove</button>
            </div>
            <textarea
              class="rationale"
              rows={2}
              value={rationales[i]}
              placeholder="Why this option is right or wrong"
              aria-label={`Why option ${i + 1} is right or wrong`}
              onInput={(e) => this.setRationale(i, (e.target as HTMLTextAreaElement).value)}
            ></textarea>
          </div>
        ))}
        <button type="button" class="btn" disabled={(q.options ?? []).length >= 8} onClick={() => this.addOption()}>Add option</button>
        {multi && (
          <label class="inline">
            <input type="checkbox" checked={q.partial_credit ?? false} onChange={(e) => this.set('partial_credit', (e.target as HTMLInputElement).checked)} />
            Partial credit
          </label>
        )}
      </fieldset>
    );
  }

  private expressionAnswer(): ExpressionAnswer {
    const a = this.question.answer as ExpressionAnswer | null;
    return a && typeof a === 'object' ? a : { kind: 'expression', value: '' };
  }

  /** Change one field of an expression answer; null or '' removes an optional one. */
  setExpression(patch: Partial<ExpressionAnswer>) {
    const next: Record<string, unknown> = { ...this.expressionAnswer(), ...patch };
    for (const key of ['latex', 'vars', 'domain', 'form', 'tolerance']) {
      const v = next[key];
      if (v === null || v === undefined || v === '' || (Array.isArray(v) && v.length === 0)) delete next[key];
    }
    if (next.kind !== 'expression') delete next.form;
    this.emit({ ...this.question, answer: next });
  }

  private setDomain(at: 0 | 1, raw: string) {
    const a = this.expressionAnswer();
    const domain: [number, number] = [...(a.domain ?? [-10, 10])] as [number, number];
    domain[at] = Number(raw);
    this.setExpression({ domain: domain[0] === -10 && domain[1] === 10 ? undefined : domain });
  }

  private renderExpression() {
    const a = this.expressionAnswer();
    const answerValue: MathResponse = { ascii: a.value, latex: a.latex ?? undefined };
    return (
      <fieldset class="expression">
        <legend>Correct answer</legend>
        <label>
          Compare as
          <select onInput={(e) => this.setExpression({ kind: (e.target as HTMLSelectElement).value as ExpressionKind })}>
            {EXPRESSION_KINDS.map((k) => <option value={k.value} selected={k.value === a.kind}>{k.label}</option>)}
          </select>
        </label>
        <div class="field">
          <span class="field-label" aria-hidden="true">Answer</span>
          <math-input
            value={answerValue}
            label="Correct answer"
            onMathChange={(e: CustomEvent<MathResponse>) => this.setExpression({ value: e.detail.ascii, latex: e.detail.latex ?? null })}
          ></math-input>
        </div>
        <p class="hint">
          Any equal form is marked right (2(x + 3) for 2x + 6). For a list of solutions, separate them with commas: x = 2, x = −3,
          or write none. A point is written (2, −5).
        </p>
        {a.kind === 'expression' && (
          <label>
            Must be written
            <select onInput={(e) => this.setExpression({ form: ((e.target as HTMLSelectElement).value || null) as ExpressionForm | null })}>
              <option value="" selected={!a.form}>Any way</option>
              {EXPRESSION_FORMS.map((f) => <option value={f.value} selected={f.value === a.form}>{f.label}</option>)}
            </select>
          </label>
        )}
        <details class="advanced">
          <summary>Test points and tolerance</summary>
          <div class="numeric">
            <label>
              Lowest test value
              <input type="number" step="any" value={(a.domain ?? [-10, 10])[0]} onChange={(e) => this.setDomain(0, (e.target as HTMLInputElement).value)} />
            </label>
            <label>
              Highest test value
              <input type="number" step="any" value={(a.domain ?? [-10, 10])[1]} onChange={(e) => this.setDomain(1, (e.target as HTMLInputElement).value)} />
            </label>
            <label>
              Tolerance (±)
              <input type="number" step="any" min="0" value={a.tolerance ?? 0} onChange={(e) => this.setExpression({ tolerance: Number((e.target as HTMLInputElement).value) || undefined })} />
            </label>
          </div>
          <p class="hint">The answer is checked by trying both at random values in this range. Narrow it when the answer only exists for some values, like √(x − 20).</p>
        </details>
      </fieldset>
    );
  }

  private get params(): QuestionParams | null {
    return this.question.params ?? null;
  }

  /** Replace the randomized-number settings; an empty list of values turns them off. */
  setParams(next: QuestionParams | null) {
    this.samples = null;
    if (!next || Object.keys(next.vars).length === 0) {
      const { params, ...rest } = this.question;
      this.emit(rest);
      return;
    }
    const clean: QuestionParams = { vars: next.vars };
    if (next.let && Object.keys(next.let).length) clean.let = next.let;
    if (next.when && next.when.length) clean.when = next.when;
    this.emit({ ...this.question, params: clean });
  }

  private usedNames(): string[] {
    const p = this.params;
    return p ? [...Object.keys(p.vars), ...Object.keys(p.let ?? {})] : [];
  }

  addVar() {
    const name = PARAM_LETTERS.find((l) => !this.usedNames().includes(l));
    if (!name) return;
    const p = this.params ?? { vars: {} };
    this.setParams({ ...p, vars: { ...p.vars, [name]: { min: 1, max: 9 } } });
  }

  /** Rename keeping the order (object key order is the draw order). */
  private renamed<T>(record: Record<string, T>, from: string, to: string): Record<string, T> {
    return Object.fromEntries(Object.entries(record).map(([k, v]) => [k === from ? to : k, v]));
  }

  renameVar(from: string, to: string) {
    const p = this.params;
    if (!p || !/^[a-df-zA-Z]$/.test(to) || (to !== from && this.usedNames().includes(to))) return;
    this.setParams({ ...p, vars: this.renamed(p.vars, from, to) });
  }

  setVar(name: string, spec: ParamVar) {
    const p = this.params;
    if (p) this.setParams({ ...p, vars: { ...p.vars, [name]: spec } });
  }

  removeVar(name: string) {
    const p = this.params;
    if (!p) return;
    const { [name]: _gone, ...vars } = p.vars;
    this.setParams({ ...p, vars });
  }

  addLet() {
    const p = this.params;
    const name = PARAM_LETTERS.find((l) => !this.usedNames().includes(l));
    if (p && name) this.setParams({ ...p, let: { ...(p.let ?? {}), [name]: '' } });
  }

  renameLet(from: string, to: string) {
    const p = this.params;
    if (!p?.let || !/^[a-df-zA-Z]$/.test(to) || (to !== from && this.usedNames().includes(to))) return;
    this.setParams({ ...p, let: this.renamed(p.let, from, to) });
  }

  setLet(name: string, formula: string) {
    const p = this.params;
    if (p) this.setParams({ ...p, let: { ...(p.let ?? {}), [name]: formula } });
  }

  removeLet(name: string) {
    const p = this.params;
    if (!p?.let) return;
    const { [name]: _gone, ...rest } = p.let;
    this.setParams({ ...p, let: rest });
  }

  setWhen(text: string) {
    const p = this.params;
    if (p) this.setParams({ ...p, when: text.split('\n').map((l) => l.trim()).filter(Boolean) });
  }

  async preview() {
    this.previewing = true;
    this.previewError = '';
    try {
      this.samples = (await testsStore.previewQuestion(this.question)).samples;
    } catch (e) {
      if (recoverFromExpiredSession(e)) return;
      const errors = (e as { errors?: Record<string, string[]> }).errors;
      this.previewError = errors ? Object.values(errors)[0]?.[0] ?? 'This question cannot be drawn yet.' : 'The preview could not be loaded.';
      this.samples = null;
    } finally {
      this.previewing = false;
    }
  }

  private renderVar(name: string, spec: ParamVar) {
    const isList = 'choices' in spec;
    return (
      <div class="param-row">
        <label class="param-name">
          Name
          <input type="text" maxlength={1} value={name} onChange={(e) => this.renameVar(name, (e.target as HTMLInputElement).value.trim())} />
        </label>
        <label>
          Drawn from
          <select onInput={(e) => this.setVar(name, (e.target as HTMLSelectElement).value === 'list' ? { choices: [1, -1] } : { min: 1, max: 9 })}>
            <option value="range" selected={!isList}>a range</option>
            <option value="list" selected={isList}>a list</option>
          </select>
        </label>
        {'choices' in spec ? (
          <label class="param-choices">
            Numbers to choose from
            <input type="text" value={spec.choices.join(', ')} onChange={(e) => this.setVar(name, { choices: parseChoices((e.target as HTMLInputElement).value) })} />
          </label>
        ) : (
          [
            <label>
              Lowest
              <input type="number" step="any" value={spec.min} onChange={(e) => this.setVar(name, { ...spec, min: Number((e.target as HTMLInputElement).value) })} />
            </label>,
            <label>
              Highest
              <input type="number" step="any" value={spec.max} onChange={(e) => this.setVar(name, { ...spec, max: Number((e.target as HTMLInputElement).value) })} />
            </label>,
            <label>
              Step
              <input type="number" step="any" min="0" value={spec.step ?? 1} onChange={(e) => {
                const step = Number((e.target as HTMLInputElement).value);
                const { step: _old, ...rest } = spec;
                this.setVar(name, step === 1 || !step ? rest : { ...rest, step });
              }} />
            </label>,
          ]
        )}
        <button type="button" class="btn" onClick={() => this.removeVar(name)} aria-label={`Remove random value ${name}`}>Remove</button>
      </div>
    );
  }

  private renderParams() {
    const p = this.params;
    return (
      <details class="params" open={!!p}>
        <summary>Random numbers{p ? ` (${Object.keys(p.vars).join(', ')})` : ''}</summary>
        <p class="hint">
          Each student, practice run and print version gets its own numbers. Write {'{a}'} in the question for a value and {'{+a}'} for a
          signed term (x {'{+b}'} reads x + 3 or x − 3). A number answer may be a formula such as a*b; a math expression answer may use {'{a}'} too.
        </p>
        {p && Object.entries(p.vars).map(([name, spec]) => this.renderVar(name, spec))}
        <button type="button" class="btn" onClick={() => this.addVar()}>Add a random value</button>
        {p && (
          <div class="param-more">
            <p class="hint">Worked-out values use the ones above: c = a*b.</p>
            {Object.entries(p.let ?? {}).map(([name, formula]) => (
              <div class="param-row">
                <label class="param-name">
                  Name
                  <input type="text" maxlength={1} value={name} onChange={(e) => this.renameLet(name, (e.target as HTMLInputElement).value.trim())} />
                </label>
                <label class="param-formula">
                  Formula
                  <input type="text" value={formula} onChange={(e) => this.setLet(name, (e.target as HTMLInputElement).value)} />
                </label>
                <button type="button" class="btn" onClick={() => this.removeLet(name)} aria-label={`Remove worked-out value ${name}`}>Remove</button>
              </div>
            ))}
            <button type="button" class="btn" onClick={() => this.addLet()}>Add a worked-out value</button>
            <label>
              Conditions every draw meets, one per line (a != b, c {'>'} 0)
              <textarea rows={2} value={(p.when ?? []).join('\n')} onChange={(e) => this.setWhen((e.target as HTMLTextAreaElement).value)}></textarea>
            </label>
            <button type="button" class="btn" disabled={this.previewing} onClick={() => void this.preview()}>Show sample draws</button>
            {this.previewError && <p class="error">{this.previewError}</p>}
            {this.samples && (
              <ol class="samples">
                {this.samples.map((s) => (
                  <li>
                    <p class="hint">{Object.entries(s.values).map(([k, v]) => `${k} = ${v}`).join(', ')}</p>
                    <rich-text text={s.prompt}></rich-text>
                    <p>Answer: {answerView(this.question.type, keyFor({ ...this.question, options: s.options, answer: s.answer } as any, s.answer))}</p>
                  </li>
                ))}
              </ol>
            )}
          </div>
        )}
      </details>
    );
  }

  /** Steps off, welcome or asked for; switching off drops the step check too. */
  setWorkMode(mode: 'off' | 'optional' | 'required') {
    const { work, ...rest } = this.question;
    this.emit(mode === 'off' ? rest : { ...rest, work: { required: mode === 'required', check: work?.check ?? true } });
  }

  setStepCheck(check: boolean) {
    const work = this.question.work;
    if (work) this.emit({ ...this.question, work: { ...work, check } });
  }

  setRubric(rows: RubricRow[]) {
    const { rubric, ...rest } = this.question;
    this.emit(rows.length ? { ...rest, rubric: rows } : rest);
  }

  private renderWork() {
    const q = this.question;
    const mode = !q.work ? 'off' : q.work.required ? 'required' : 'optional';
    const rubric = q.rubric ?? [];
    const total = rubric.reduce((sum, r) => sum + (Number(r.points) || 0), 0);
    const points = q.points ?? 1;
    return (
      <details class="work" open={!!q.work || rubric.length > 0}>
        <summary>Shown work and rubric</summary>
        <label>
          Written steps
          <select onInput={(e) => this.setWorkMode((e.target as HTMLSelectElement).value as 'off' | 'optional' | 'required')}>
            <option value="off" selected={mode === 'off'}>None</option>
            <option value="optional" selected={mode === 'optional'}>Welcome</option>
            <option value="required" selected={mode === 'required'}>Asked for</option>
          </select>
        </label>
        {q.work && (
          <label class="inline">
            <input type="checkbox" checked={q.work.check} onChange={(e) => this.setStepCheck((e.target as HTMLInputElement).checked)} />
            Tell students whether each step is equal to the one before (never compared with the answer)
          </label>
        )}
        <p class="hint">
          A rubric shares out the question's points; with one, you grade the question by hand by ticking rows. Its rows must add up to {points} point{points === 1 ? '' : 's'}
          {rubric.length > 0 && ` (now ${total})`}.
        </p>
        {rubric.map((row, i) => (
          <div class="param-row">
            <label class="param-formula">
              Rubric row {i + 1}
              <input type="text" maxlength={300} value={row.text} onInput={(e) => this.setRubric(rubric.map((r, j) => (j === i ? { ...r, text: (e.target as HTMLInputElement).value } : r)))} />
            </label>
            <label>
              Points
              <input type="number" step="any" min="0" value={row.points} onInput={(e) => this.setRubric(rubric.map((r, j) => (j === i ? { ...r, points: Number((e.target as HTMLInputElement).value) } : r)))} />
            </label>
            <button type="button" class="btn" onClick={() => this.setRubric(rubric.filter((_, j) => j !== i))} aria-label={`Remove rubric row ${i + 1}`}>Remove</button>
          </div>
        ))}
        <button type="button" class="btn" disabled={rubric.length >= 10} onClick={() => this.setRubric([...rubric, { text: '', points: 1 }])}>Add a rubric row</button>
      </details>
    );
  }

  private renderBlanks() {
    const q = this.question;
    const accepted = this.accepted();
    return (
      <fieldset class="blanks">
        <legend>Accepted answers (the first is the one students see as correct)</legend>
        <p class="hint">The prompt must contain {BLANK_MARKER} where the blank goes.</p>
        {accepted.map((text, i) => (
          <div class="option">
            <input type="text" maxlength="100" value={text} placeholder={`Accepted answer ${i + 1}`} aria-label={`Accepted answer ${i + 1}`} onInput={(e) => this.setAccepted(i, (e.target as HTMLInputElement).value)} />
            <button type="button" class="btn" disabled={accepted.length <= 1} onClick={() => this.removeAccepted(i)}>Remove</button>
          </div>
        ))}
        <button type="button" class="btn" disabled={accepted.length >= MAX_ACCEPTED_ANSWERS} onClick={() => this.addAccepted()}>Add accepted answer</button>
        <label class="inline">
          <input type="checkbox" checked={q.auto_grade ?? true} onChange={(e) => this.set('auto_grade', (e.target as HTMLInputElement).checked)} />
          Grade automatically
        </label>
      </fieldset>
    );
  }

  private proofRules(): ProofBlockRule[] {
    return Array.isArray(this.question.answer) ? (this.question.answer as ProofBlockRule[]).filter((r) => r && typeof r === 'object') : [];
  }

  /** Put a block in the proof (after the last block in it) or take it out as a distractor. */
  setInProof(i: number, inProof: boolean) {
    const rules = this.proofRules();
    if (inProof) {
      const last = rules.length ? rules[rules.length - 1].block : null;
      this.emit({ ...this.question, answer: [...rules, { block: i, after: last === null ? [] : [last] }] });
    } else {
      this.emit({ ...this.question, answer: rules.filter((r) => r.block !== i).map((r) => ({ ...r, after: r.after.filter((a) => a !== i) })) });
    }
  }

  /** "1, 3" (block numbers as shown) → the blocks this one must come after. */
  setProofAfter(i: number, raw: string) {
    const inProof = new Set(this.proofRules().map((r) => r.block));
    const after = Array.from(new Set(raw.split(/[,\s]+/).filter(Boolean).map((n) => Number(n) - 1)))
      .filter((n) => Number.isInteger(n) && n !== i && inProof.has(n))
      .sort((a, b) => a - b);
    this.emit({ ...this.question, answer: this.proofRules().map((r) => (r.block === i ? { ...r, after } : r)) });
  }

  addProofBlock() {
    const options = [...(this.question.options ?? []), ''];
    const { option_explanations, ...rest } = this.question;
    this.emit({ ...rest, options, ...this.rationalesFor(options.length, (r) => [...r, '']) });
  }

  removeProofBlock(i: number) {
    const options = (this.question.options ?? []).filter((_, j) => j !== i);
    const shift = (n: number) => (n > i ? n - 1 : n);
    const answer = this.proofRules()
      .filter((r) => r.block !== i)
      .map((r) => ({ block: shift(r.block), after: r.after.filter((a) => a !== i).map(shift) }));
    const { option_explanations, ...rest } = this.question;
    this.emit({ ...rest, options, answer, ...this.rationalesFor(options.length, (r) => r.filter((_, j) => j !== i)) });
  }

  private renderProofOrder() {
    const q = this.question;
    const options = q.options ?? [];
    const rules = this.proofRules();
    const rationales = this.rationales();
    return (
      <fieldset class="proof-blocks">
        <legend>Proof blocks</legend>
        <p class="hint">
          Write each statement with its reason. Tick the blocks that belong in the proof and, for each, the numbers of the blocks that must come
          before it; any order that keeps those rules is marked right. Unticked blocks are distractors.
        </p>
        {options.map((opt, i) => {
          const rule = rules.find((r) => r.block === i);
          return (
            <div class="option-row">
              <div class="option">
                <span class="block-number" aria-hidden="true">{i + 1}.</span>
                <input type="text" value={opt} placeholder={`Block ${i + 1}`} aria-label={`Block ${i + 1}`} onInput={(e) => this.setOption(i, (e.target as HTMLInputElement).value)} />
                <button type="button" class="btn" disabled={options.length <= 2} onClick={() => this.removeProofBlock(i)}>Remove</button>
              </div>
              <div class="block-rule">
                <label class="inline">
                  <input type="checkbox" checked={!!rule} onChange={(e) => this.setInProof(i, (e.target as HTMLInputElement).checked)} />
                  In the proof
                </label>
                {rule && (
                  <label class="inline">
                    Comes after blocks
                    <input
                      type="text"
                      class="after"
                      value={rule.after.map((a) => a + 1).join(', ')}
                      placeholder="none"
                      onChange={(e) => this.setProofAfter(i, (e.target as HTMLInputElement).value)}
                    />
                  </label>
                )}
              </div>
              <textarea
                class="rationale"
                rows={2}
                value={rationales[i]}
                placeholder={rule ? 'Why it belongs here (optional)' : 'Why it does not belong (optional)'}
                aria-label={`Note on block ${i + 1}`}
                onInput={(e) => this.setRationale(i, (e.target as HTMLTextAreaElement).value)}
              ></textarea>
            </div>
          );
        })}
        <button type="button" class="btn" disabled={options.length >= MAX_PROOF_ITEMS} onClick={() => this.addProofBlock()}>Add block</button>
        <label class="inline">
          <input type="checkbox" checked={q.partial_credit ?? false} onChange={(e) => this.set('partial_credit', (e.target as HTMLInputElement).checked)} />
          Partial credit
        </label>
      </fieldset>
    );
  }

  private proofRows(): ProofRow[] {
    return Array.isArray(this.question.answer) ? (this.question.answer as ProofRow[]).filter((r) => r && typeof r === 'object') : [];
  }

  setProofRow(i: number, patch: Partial<ProofRow>) {
    const answer = this.proofRows().map((r, j) => (j === i ? { ...r, ...patch } : r));
    this.emit({ ...this.question, answer });
  }

  addProofRow() {
    this.emit({ ...this.question, answer: [...this.proofRows(), { statement: '', reason: '' }] });
  }

  removeProofRow(i: number) {
    const answer = this.proofRows().filter((_, j) => j !== i);
    this.emit({ ...this.question, answer: answer.length ? answer : [{ statement: '', reason: '' }] });
  }

  /** Reasons are options without rationales: removing one leaves the model proof's text alone. */
  removeReason(i: number) {
    const { option_explanations, ...rest } = this.question;
    this.emit({ ...rest, options: (this.question.options ?? []).filter((_, j) => j !== i) });
  }

  private renderProofTable() {
    const q = this.question;
    const reasons = q.options ?? [];
    const rows = this.proofRows();
    return (
      <div class="proof-table-editor">
        <fieldset>
          <legend>Reasons students can pick from</legend>
          <p class="hint">Students may also type their own reason. You grade the proof by hand.</p>
          {reasons.map((r, i) => (
            <div class="option">
              <input type="text" value={r} aria-label={`Reason ${i + 1}`} onInput={(e) => this.setOption(i, (e.target as HTMLInputElement).value)} />
              <button type="button" class="btn" disabled={reasons.length <= 1} onClick={() => this.removeReason(i)}>Remove</button>
            </div>
          ))}
          <button type="button" class="btn" disabled={reasons.length >= MAX_PROOF_ITEMS} onClick={() => this.set('options', [...reasons, ''])}>Add reason</button>
        </fieldset>
        <fieldset>
          <legend>Model proof (shown to you when grading)</legend>
          {rows.map((row, i) => (
            <div class="proof-row">
              <span class="block-number" aria-hidden="true">{i + 1}.</span>
              <input type="text" value={row.statement} placeholder="Statement" aria-label={`Statement ${i + 1}`} onInput={(e) => this.setProofRow(i, { statement: (e.target as HTMLInputElement).value })} />
              <input type="text" value={row.reason} placeholder="Reason" aria-label={`Reason for statement ${i + 1}`} onInput={(e) => this.setProofRow(i, { reason: (e.target as HTMLInputElement).value })} />
              <button type="button" class="btn" disabled={rows.length <= 1} onClick={() => this.removeProofRow(i)}>Remove</button>
            </div>
          ))}
          <button type="button" class="btn" disabled={rows.length >= MAX_PROOF_ITEMS} onClick={() => this.addProofRow()}>Add a row</button>
        </fieldset>
      </div>
    );
  }

  private graphConfig(): GraphConfig {
    return this.question.graph ?? { kind: 'points', x: [-10, 10], y: [-10, 10], step: 1 };
  }

  /** A new window or kind clears the key, which may no longer fit it. */
  setGraph(patch: Partial<GraphConfig>) {
    const current = this.graphConfig();
    const next: GraphConfig = { ...current, ...patch };
    if (next.kind === 'number_line') {
      delete next.y;
    } else if (!next.y) {
      next.y = [-10, 10];
    }
    const keepAnswer = next.kind === current.kind && patch.x === undefined && patch.y === undefined && patch.step === undefined;
    this.emit({ ...this.question, graph: next, answer: keepAnswer ? this.question.answer : [] });
  }

  private setRange(axis: 'x' | 'y', at: 0 | 1, raw: string) {
    const v = Number(raw);
    if (raw.trim() === '' || !Number.isFinite(v)) return;
    const range = [...(this.graphConfig()[axis] ?? [-10, 10])] as [number, number];
    range[at] = v;
    this.setGraph({ [axis]: range });
  }

  private renderGraph() {
    const g = this.graphConfig();
    const range = (axis: 'x' | 'y') => {
      const r = g[axis] ?? [-10, 10];
      return [
        <label>
          {axis} from
          <input type="number" class="range" value={r[0]} onChange={(e) => this.setRange(axis, 0, (e.target as HTMLInputElement).value)} />
        </label>,
        <label>
          {axis} to
          <input type="number" class="range" value={r[1]} onChange={(e) => this.setRange(axis, 1, (e.target as HTMLInputElement).value)} />
        </label>,
      ];
    };
    return (
      <fieldset class="graph-settings">
        <legend>Graph</legend>
        <div class="numeric">
          <label>
            Students plot
            <select onInput={(e) => this.setGraph({ kind: (e.target as HTMLSelectElement).value as GraphKind })}>
              {GRAPH_KINDS.map((k) => <option value={k.value} selected={k.value === g.kind}>{k.label}</option>)}
            </select>
          </label>
          {range('x')}
          {g.kind !== 'number_line' && range('y')}
          <label>
            Step
            <input type="number" class="range" min="0" step="any" value={g.step ?? 1} onChange={(e) => { const v = Number((e.target as HTMLInputElement).value); if (v > 0) this.setGraph({ step: v }); }} />
          </label>
        </div>
        <p class="hint">At most 40 steps across an axis. Plot the right answer below: it is the key.</p>
        <graph-input
          graph={g}
          label="Correct answer"
          value={Array.isArray(this.question.answer) ? (this.question.answer as GraphPoint[] | NumberLineMark[]) : null}
          onGraphChange={(e: CustomEvent<GraphPoint[] | NumberLineMark[]>) => this.set('answer', e.detail)}
        ></graph-input>
      </fieldset>
    );
  }

  private renderAnswer() {
    const q = this.question;
    switch (q.type) {
      case 'multiple_choice':
      case 'multi_select':
        return this.renderOptions();
      case 'true_false':
        return (
          <label>
            Correct answer
            <select onInput={(e) => this.set('answer', (e.target as HTMLSelectElement).value === 'true')}>
              <option value="true" selected={q.answer === true}>True</option>
              <option value="false" selected={q.answer === false}>False</option>
            </select>
          </label>
        );
      case 'short_answer':
        return (
          <label>
            Expected answer (shown to you when grading)
            <input type="text" value={q.answer as string} onInput={(e) => this.set('answer', (e.target as HTMLInputElement).value)} />
          </label>
        );
      case 'numeric': {
        const a = q.answer as { value: number | string; tolerance?: number };
        return (
          <div class="numeric">
            {q.params ? (
              <label>
                Value or formula
                <input
                  type="text"
                  class="formula"
                  value={String(a.value ?? '')}
                  onInput={(e) => {
                    const raw = (e.target as HTMLInputElement).value.trim();
                    this.set('answer', { ...a, value: raw !== '' && Number.isFinite(Number(raw)) ? Number(raw) : raw });
                  }}
                />
              </label>
            ) : (
              <label>
                Value
                <input type="number" step="any" value={a.value} onInput={(e) => this.set('answer', { ...a, value: Number((e.target as HTMLInputElement).value) })} />
              </label>
            )}
            <label>
              Tolerance (±)
              <input type="number" step="any" min="0" value={a.tolerance ?? 0} onInput={(e) => this.set('answer', { ...a, tolerance: Number((e.target as HTMLInputElement).value) })} />
            </label>
          </div>
        );
      }
      case 'fill_blank':
        return this.renderBlanks();
      case 'expression':
        return this.renderExpression();
      case 'proof_order':
        return this.renderProofOrder();
      case 'proof_table':
        return this.renderProofTable();
      case 'graph':
        return this.renderGraph();
      case 'long_answer':
        return (
          <label>
            Model answer (shown to you when grading)
            <textarea class="model-answer" rows={4} value={(q.answer as string) ?? ''} onInput={(e) => this.set('answer', (e.target as HTMLTextAreaElement).value)}></textarea>
          </label>
        );
      default:
        return assertNever(q.type, 'question type');
    }
  }

  /** What the student will see, drawn as they type, whenever the question has math anywhere. */
  private renderMathPreview() {
    const q = this.question;
    const texts = [q.stimulus ?? '', q.prompt ?? '', ...(q.options ?? []), q.explanation ?? '', ...(q.option_explanations ?? []).map((t) => t ?? '')];
    if (!texts.some((t) => hasMath(t) || unclosedMath(t).length > 0)) {
      return null;
    }
    const problems = Array.from(new Set(texts.flatMap((t) => unclosedMath(t))));
    return (
      <div class="math-preview">
        <p class="hint"><strong>Preview</strong></p>
        {problems.map((p) => <p class="error">{p}</p>)}
        {q.stimulus && <rich-text text={q.stimulus}></rich-text>}
        <rich-text text={q.prompt}></rich-text>
        {q.options && q.options.length > 0 && <ol class="preview-options">{q.options.map((o) => <li>{textWithMath(o)}</li>)}</ol>}
      </div>
    );
  }

  render() {
    const q = this.question;
    if (!q) {
      return null;
    }
    // Only long_answer is range-limited (4-10, server-validated).
    const longAnswer = q.type === 'long_answer';
    return (
      <div class="question">
        <div class="head">
          <strong>Question {this.index + 1}</strong>
          <button type="button" class="btn" onClick={() => this.questionMove.emit(-1)} aria-label="Move up">↑</button>
          <button type="button" class="btn" onClick={() => this.questionMove.emit(1)} aria-label="Move down">↓</button>
          <button type="button" class="btn" onClick={() => this.questionRemove.emit()}>Remove</button>
        </div>
        {this.error && <p class="error">{this.error}</p>}
        <label>
          Type
          <select onInput={(e) => this.setType((e.target as HTMLSelectElement).value as QuestionType)}>
            {QUESTION_TYPES.map((t) => <option value={t.value} selected={t.value === q.type}>{t.label}</option>)}
          </select>
        </label>
        <label>
          Stimulus (shared passage or data, optional)
          <textarea class="stimulus" rows={4} value={q.stimulus ?? ''} onInput={(e) => this.set('stimulus', (e.target as HTMLTextAreaElement).value || null)}></textarea>
        </label>
        {this.previousStimulus && (
          <button type="button" class="btn copy-stimulus" onClick={() => this.set('stimulus', this.previousStimulus)}>Copy stimulus from previous question</button>
        )}
        <label>
          Prompt
          <textarea value={q.prompt} onInput={(e) => this.set('prompt', (e.target as HTMLTextAreaElement).value)}></textarea>
        </label>
        <p class="hint">Math: write LaTeX between \( and \), like \(x^2 + \frac{1}{2}\), or between \[ and \] on its own line.</p>
        {this.renderMathPreview()}
        {this.renderFigureField()}
        {this.renderAnswer()}
        {this.renderParams()}
        {this.renderWork()}
        <label>
          Points
          <input type="number" min={longAnswer ? 4 : 1} max={longAnswer ? 10 : 100} value={q.points ?? 1} onInput={(e) => this.set('points', Number((e.target as HTMLInputElement).value))} />
        </label>
        <label>
          Explanation (shown after submitting)
          <textarea value={q.explanation ?? ''} onInput={(e) => this.set('explanation', (e.target as HTMLTextAreaElement).value || null)}></textarea>
        </label>
      </div>
    );
  }
}
