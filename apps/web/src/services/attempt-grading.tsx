import { FunctionalComponent, h } from '@stencil/core';
import { answerView } from './rich-text';
import { Attempt, AttemptQuestion, MANUAL_GRADE_TYPES } from '@24hc/shared';
import { formatAnswer, formatResponse, isTextResponse, showsStimulus } from './question-format';

interface Props {
  attempt: Attempt;
  busy: boolean;
  /** `awarded` null: the ticked rubric rows set the points. */
  onGrade: (attemptId: number, answerId: number, awarded: number | null, rubricMarks?: number[]) => void;
}

function renderResponse(q: AttemptQuestion) {
  if (isTextResponse(q.type)) {
    return [<p>Response:</p>, <p class="response">{answerView(q.type, formatResponse(q, q.response))}</p>];
  }
  return <p>Response: <strong>{answerView(q.type, formatResponse(q, q.response))}</strong></p>;
}

/**
 * Hand grading for every type the server lets a grader override; for a
 * fill_blank that replaces the automatic score. The explanation sits beside
 * the form because it is what the grader marks against.
 */
function renderGrading(attempt: Attempt, q: AttemptQuestion, busy: boolean, onGrade: Props['onGrade']) {
  if (!(q.gradable_by_hand ?? MANUAL_GRADE_TYPES.includes(q.type)) || !q.answer_id) {
    return null;
  }
  const rubric = q.graded_answer?.rubric ?? q.rubric ?? [];
  const marks = q.rubric_marks ?? [];
  // Ticking a row writes the rows' total into the points box, which the
  // grader may still change.
  const retotal = (form: HTMLFormElement) => {
    const boxes = Array.from(form.querySelectorAll<HTMLInputElement>('input[name="rubric"]'));
    const total = boxes.filter((b) => b.checked).reduce((sum, b) => sum + rubric[Number(b.value)].points, 0);
    (form.querySelector('input[type="number"]') as HTMLInputElement).value = String(total);
  };
  return (
    <div class="grading">
      <form class="grade" onSubmit={(e) => {
        e.preventDefault();
        const form = e.target as HTMLFormElement;
        const input = form.querySelector('input[type="number"]') as HTMLInputElement;
        const ticked = Array.from(form.querySelectorAll<HTMLInputElement>('input[name="rubric"]')).filter((b) => b.checked).map((b) => Number(b.value));
        onGrade(attempt.id, q.answer_id, input.value === '' ? null : Number(input.value), rubric.length ? ticked : undefined);
      }}>
        {rubric.length > 0 && (
          <fieldset class="rubric">
            <legend>Rubric</legend>
            {rubric.map((row, i) => (
              <label class="inline">
                <input type="checkbox" name="rubric" value={String(i)} checked={marks.includes(i)} onChange={(e) => retotal((e.target as HTMLInputElement).form)} />
                {row.text} ({row.points} pt{row.points === 1 ? '' : 's'})
              </label>
            ))}
          </fieldset>
        )}
        <label>
          Points
          <input type="number" step="0.25" min="0" max={q.graded_answer?.points ?? q.points} value={q.awarded ?? ''} />
        </label>
        <button type="submit" class="btn" disabled={busy}>Save grade</button>
      </form>
      {q.explanation && (
        <div class="accept">
          <h4>What to accept</h4>
          <rich-text text={q.explanation}></rich-text>
        </div>
      )}
    </div>
  );
}

/**
 * One attempt's answers with the grading form under each hand-gradable one,
 * shared by the test's results page and the grading queue. The host page's
 * stylesheet carries the `.answers`/`.grading` rules (shadow DOM).
 */
export const GradedAnswers: FunctionalComponent<Props> = ({ attempt, busy, onGrade }) => {
  // An unsubmitted attempt carries no `answer`/`graded_answer`/`awarded`,
  // so the answers list rendered a literal "Expected: undefined". There is
  // nothing to grade until the student submits -- say so instead.
  if (!attempt.submitted_at) {
    return <p class="meta">In progress — not yet submitted.</p>;
  }
  return (
    <ol class="answers">
      {attempt.questions.map((q, i) => (
        <li>
          {showsStimulus(attempt.questions, i) && <div class="stimulus"><rich-text text={q.stimulus}></rich-text></div>}
          <div class="prompt"><rich-text text={q.prompt}></rich-text></div>
          {renderResponse(q)}
          {(q.work || (q.steps && q.steps.length > 0)) && <work-steps readonly steps={q.steps ?? []}></work-steps>}
          <p class="meta">Expected: {answerView(q.type, formatAnswer(q, q.graded_answer?.answer ?? q.answer))} · {q.awarded ?? '—'} / {q.graded_answer?.points ?? q.points}</p>
          {renderGrading(attempt, q, busy, onGrade)}
        </li>
      ))}
    </ol>
  );
};
