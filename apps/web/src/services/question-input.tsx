import { FunctionalComponent, h } from '@stencil/core';
import { mathLabel, textWithMath } from './rich-text';
import type { GraphPoint, MathResponse, NumberLineMark, ProofRow, Question } from '@24hc/shared';
import { assertNever } from './assert-never';
import { choiceLetter } from './read-aloud';

interface QuestionInputProps {
  question: Question;
  value: unknown;
  onChange: (value: unknown) => void;
  /** Authored option indices in display order (option-order.ts); authored order when absent. */
  order?: number[];
  /** Read-aloud is on: a speaker button beside each choice (services/read-aloud.ts). */
  speak?: boolean;
}

/**
 * A choice's label, and with read-aloud on a speaker button beside it:
 * outside the label, so a tap on the speaker never ticks the choice.
 */
const withSpeaker = (on: boolean | undefined, label: any, text: string, name: string) =>
  on ? <span class="choice-row">{label}<read-aloud-button text={text} label={name}></read-aloud-button></span> : label;

/**
 * The answer control for one question, shared by a real attempt
 * (page-attempt) and practice mode (page-course-practice) so the two take
 * answers in exactly the same shapes -- the shapes AttemptGrader scores. A
 * functional component, not a tag: it renders into the caller's own shadow
 * root, where the caller's stylesheet (and its specs) can reach it.
 */
export const QuestionInput: FunctionalComponent<QuestionInputProps> = ({ question: q, value, onChange, order, speak }) => {
  // Shown in `order`, recorded by authored index: the grader never sees the shuffle.
  const shown = order ?? (q.options ?? []).map((_, i) => i);
  switch (q.type) {
    case 'multiple_choice':
      return (
        <ol class="options">
          {shown.map((i, at) => (
            <li>{withSpeaker(speak, <label><input type="radio" name={`q-${q.id}`} aria-label={mathLabel(q.options[i])} checked={value === i} onChange={() => onChange(i)} /> {textWithMath(q.options[i])}</label>, q.options[i], `Read choice ${choiceLetter(at)} aloud`)}</li>
          ))}
        </ol>
      );
    case 'multi_select': {
      const toggle = (i: number, on: boolean) => {
        const current = Array.isArray(value) ? (value as number[]) : [];
        const next = on ? [...current, i].sort((a, b) => a - b) : current.filter((x) => x !== i);
        onChange(Array.from(new Set(next)));
      };
      return (
        <ol class="options">
          {shown.map((i, at) => (
            <li>{withSpeaker(speak, <label><input type="checkbox" aria-label={mathLabel(q.options[i])} checked={Array.isArray(value) && value.includes(i)} onChange={(e) => toggle(i, (e.target as HTMLInputElement).checked)} /> {textWithMath(q.options[i])}</label>, q.options[i], `Read choice ${choiceLetter(at)} aloud`)}</li>
          ))}
        </ol>
      );
    }
    case 'true_false':
      return (
        <div class="choices">
          {withSpeaker(speak, <label><input type="radio" name={`q-${q.id}`} checked={value === true} onChange={() => onChange(true)} /> True</label>, 'True', 'Read True aloud')}
          {withSpeaker(speak, <label><input type="radio" name={`q-${q.id}`} checked={value === false} onChange={() => onChange(false)} /> False</label>, 'False', 'Read False aloud')}
        </div>
      );
    case 'short_answer':
      return <input type="text" aria-label="Your answer" value={(value as string) ?? ''} onInput={(e) => onChange((e.target as HTMLInputElement).value)} />;
    case 'numeric':
      // Text, not type=number: students type fractions (3/4), mixed numbers
      // (2 1/2) and commas (1,000), which the server reads (numberFrom).
      return <input type="text" class="numeric-answer" autocomplete="off" aria-label="Your answer" value={value === undefined || value === null ? '' : String(value)} onInput={(e) => onChange(numericResponse((e.target as HTMLInputElement).value))} />;
    case 'expression':
      return <math-input value={(value as MathResponse | string | null) ?? null} label="Your answer" onMathChange={(e: CustomEvent<MathResponse>) => onChange(e.detail)}></math-input>;
    case 'fill_blank':
      // The prompt keeps its ____ on screen; the student fills a labelled input beneath it.
      return (
        <label class="blank">
          Your answer for the blank
          <input type="text" maxlength="100" value={(value as string) ?? ''} onInput={(e) => onChange((e.target as HTMLInputElement).value)} />
        </label>
      );
    case 'long_answer':
      return <textarea rows={8} maxlength="10000" aria-label="Your answer" value={(value as string) ?? ''} onInput={(e) => onChange((e.target as HTMLTextAreaElement).value)}></textarea>;
    case 'proof_order':
      return <proof-builder blocks={q.options ?? []} order={shown} value={Array.isArray(value) ? (value as number[]) : []} onProofChange={(e: CustomEvent<number[]>) => onChange(e.detail)}></proof-builder>;
    case 'proof_table':
      return <proof-table-input name={`q-${q.id}`} reasons={q.options ?? []} value={Array.isArray(value) ? (value as ProofRow[]) : null} onProofChange={(e: CustomEvent<ProofRow[]>) => onChange(e.detail)}></proof-table-input>;
    case 'graph':
      return <graph-input graph={q.graph} label="Your answer" value={Array.isArray(value) ? (value as GraphPoint[] | NumberLineMark[]) : null} onGraphChange={(e: CustomEvent<GraphPoint[] | NumberLineMark[]>) => onChange(e.detail)}></graph-input>;
    default:
      return assertNever(q.type, 'question type');
  }
};

/** A typed numeric answer: a plain number stays a number; anything else (3/4, 1,000) goes as text. */
export function numericResponse(raw: string): number | string | null {
  const t = raw.trim();
  if (t === '') return null;
  return /^-?(\d+\.?\d*|\.\d+)$/.test(t) ? Number(t) : t;
}
