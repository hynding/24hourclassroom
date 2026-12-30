import { Component, Event, EventEmitter, h, Host, Prop, State, Watch } from '@stencil/core';
import type { MathResponse, StepVerdict } from '@24hc/shared';
import { testsStore } from '../../services/tests-store';

/** Steps a student may write for one question (ResponseRules::STEPS_MAX). */
const MAX_STEPS = 30;
/** Wait for a pause in typing before asking whether a step follows. */
const CHECK_MS = 900;

const VERDICT_TEXT: Record<StepVerdict, string> = {
  equal: 'Equal to the step before',
  different: 'Not equal to the step before: check this step',
  unknown: '',
};

/**
 * A student's written steps for one question, each in a `math-input`. With
 * `check`, every step is compared with the one before it (never with the
 * answer, so nothing is given away) and marked equal or not. `readonly`
 * shows the steps as math, for the review and for grading.
 */
@Component({ tag: 'work-steps', styleUrl: 'work-steps.css', shadow: true })
export class WorkSteps {
  @Prop() steps: MathResponse[] = [];
  @Prop() check = false;
  @Prop() required = false;
  @Prop() readonly = false;
  /** Names the question, for the step boxes' labels ("Question 3, step 2"). */
  @Prop() label = 'Question';

  @Event() stepsChange: EventEmitter<MathResponse[]>;

  @State() verdicts: Record<number, StepVerdict> = {};
  private checked: Record<number, string> = {};
  private timer: ReturnType<typeof setTimeout> | null = null;

  componentDidLoad() {
    this.scheduleChecks(0);
  }

  disconnectedCallback() {
    if (this.timer) clearTimeout(this.timer);
  }

  @Watch('steps')
  stepsChanged() {
    this.scheduleChecks(CHECK_MS);
  }

  private scheduleChecks(wait: number) {
    if (!this.check || this.readonly) return;
    if (this.timer) clearTimeout(this.timer);
    this.timer = setTimeout(() => void this.runChecks(), wait);
  }

  /** Ask only about pairs that changed since they were last asked about. */
  async runChecks() {
    const steps = this.steps ?? [];
    for (let i = 1; i < steps.length; i++) {
      const before = steps[i - 1]?.ascii?.trim() ?? '';
      const after = steps[i]?.ascii?.trim() ?? '';
      const key = `${before}\u0000${after}`;
      if (!before || !after) {
        this.verdicts = { ...this.verdicts, [i]: 'unknown' };
        continue;
      }
      if (this.checked[i] === key) continue;
      this.checked[i] = key;
      try {
        const { verdict } = await testsStore.checkStep(before, after);
        this.verdicts = { ...this.verdicts, [i]: verdict };
      } catch {
        delete this.checked[i];
      }
    }
  }

  private emit(steps: MathResponse[]) {
    this.stepsChange.emit(steps);
  }

  private setStep(i: number, value: MathResponse) {
    const steps = [...(this.steps ?? [])];
    steps[i] = value;
    this.emit(steps);
  }

  private addStep() {
    const steps = this.steps ?? [];
    if (steps.length < MAX_STEPS) this.emit([...steps, { ascii: '', latex: '' }]);
  }

  private removeStep(i: number) {
    this.emit((this.steps ?? []).filter((_, j) => j !== i));
    this.checked = {};
    this.verdicts = {};
  }

  render() {
    const steps = this.steps ?? [];
    if (this.readonly) {
      if (steps.length === 0) return <Host><p class="none">No work shown.</p></Host>;
      return (
        <Host>
          <p class="title">Work shown</p>
          <ol class="steps">
            {steps.map((s) => <li><rich-text inline text={s.latex ? `\\(${s.latex}\\)` : s.ascii}></rich-text></li>)}
          </ol>
        </Host>
      );
    }
    return (
      <Host>
        <p class="title">{this.required ? 'Show your work (asked for)' : 'Show your work'}</p>
        <ol class="steps">
          {steps.map((s, i) => (
            <li>
              <div class="step">
                <math-input value={s} label={`${this.label}, step ${i + 1}`} onMathChange={(e: CustomEvent<MathResponse>) => this.setStep(i, e.detail)}></math-input>
                <button type="button" class="btn" onClick={() => this.removeStep(i)} aria-label={`Remove step ${i + 1}`}>Remove</button>
              </div>
              {this.check && i > 0 && this.verdicts[i] && this.verdicts[i] !== 'unknown' && (
                <p class={`verdict ${this.verdicts[i]}`}>{this.verdicts[i] === 'equal' ? '✓ ' : '? '}{VERDICT_TEXT[this.verdicts[i]]}</p>
              )}
            </li>
          ))}
        </ol>
        <button type="button" class="btn" disabled={steps.length >= MAX_STEPS} onClick={() => this.addStep()}>{steps.length ? 'Add a step' : 'Write a step'}</button>
      </Host>
    );
  }
}
