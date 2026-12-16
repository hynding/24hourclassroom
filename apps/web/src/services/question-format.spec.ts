import { QUESTION_TYPES, Question } from '@24hc/shared';
import { blankQuestion } from './question-shapes';
import { formatAnswer, formatResponse, isTextResponse, keyFor, optionChosen, proofOrder, showsStimulus } from './question-format';

const asQuestion = (partial: Partial<Question>): Question => ({
  id: 1, position: 0, type: 'short_answer', prompt: 'p', stimulus: null, options: null, points: 1, partial_credit: false, auto_grade: true, ...partial,
});

describe('question-format', () => {
  // The guard: every type the shared package knows must have a blank shape
  // and must format without throwing. A new type added to QUESTION_TYPES
  // fails here (and at compile time via assertNever) instead of rendering
  // nothing on the attempt, author, print and results pages.
  describe.each(QUESTION_TYPES.map((t) => [t.value] as const))('%s', (type) => {
    const blank = blankQuestion(type);
    const q = asQuestion({ type, options: blank.options ?? null, answer: blank.answer });

    it('has a blank shape of the same type', () => {
      expect(blank.type).toBe(type);
    });

    it('formats a skipped response, the blank answer and the key as strings', () => {
      expect(formatResponse(q, undefined)).toBe('(skipped)');
      expect(formatResponse(q, null)).toBe('(skipped)');
      expect(typeof formatResponse(q, blank.answer)).toBe('string');
      expect(typeof formatAnswer(q, blank.answer)).toBe('string');
      expect(typeof keyFor(q, blank.answer)).toBe('string');
      expect(typeof isTextResponse(type)).toBe('boolean');
    });
  });

  it('labels option responses and answers with the option text', () => {
    const q = asQuestion({ type: 'multiple_choice', options: ['Nucleus', 'Mitochondria'] });
    expect(formatResponse(q, 1)).toBe('Mitochondria');
    expect(formatAnswer(q, 1)).toBe('Mitochondria');
    const multi = asQuestion({ type: 'multi_select', options: ['Ribosome', 'Car', 'Golgi'] });
    expect(formatResponse(multi, [0, 2])).toBe('Ribosome, Golgi');
    expect(formatAnswer(multi, [0, 2])).toBe('Ribosome, Golgi');
    expect(formatResponse(multi, [7])).toBe('7');
  });

  it('prints letters for option types in the key', () => {
    expect(keyFor(asQuestion({ type: 'multiple_choice', options: ['a', 'b'] }), 1)).toBe('B');
    expect(keyFor(asQuestion({ type: 'multi_select', options: ['a', 'b', 'c'] }), [0, 2])).toBe('A, C');
  });

  it('spells out true / false and numeric tolerances', () => {
    const tf = asQuestion({ type: 'true_false' });
    expect(formatResponse(tf, true)).toBe('True');
    expect(formatAnswer(tf, false)).toBe('False');
    expect(keyFor(tf, true)).toBe('True');
    const num = asQuestion({ type: 'numeric' });
    expect(formatAnswer(num, { value: 2, tolerance: 0.5 })).toBe('2 ± 0.5');
    expect(formatAnswer(num, { value: 2, tolerance: 0 })).toBe('2');
    expect(keyFor(num, { value: 3 })).toBe('3');
    expect(formatResponse(num, 4)).toBe('4');
  });

  it('joins accepted fill_blank answers and keys on the canonical first one', () => {
    const q = asQuestion({ type: 'fill_blank' });
    expect(formatAnswer(q, ['mitochondria', 'mitochondrion'])).toBe('mitochondria / mitochondrion');
    expect(keyFor(q, ['mitochondria', 'mitochondrion'])).toBe('mitochondria');
    expect(formatResponse(q, 'mito')).toBe('mito');
  });

  it('passes written answers through untouched', () => {
    const q = asQuestion({ type: 'long_answer' });
    expect(formatResponse(q, 'line one\nline two')).toBe('line one\nline two');
    expect(formatAnswer(q, 'model')).toBe('model');
    expect(keyFor(q, 'model')).toBe('model');
    expect(formatAnswer(q, undefined)).toBe('');
  });

  it('knows which types carry a typed response', () => {
    expect(isTextResponse('short_answer')).toBe(true);
    expect(isTextResponse('fill_blank')).toBe(true);
    expect(isTextResponse('long_answer')).toBe(true);
    expect(isTextResponse('multiple_choice')).toBe(false);
    expect(isTextResponse('numeric')).toBe(false);
  });

  it('matches a chosen option against a single index or a list', () => {
    expect(optionChosen(1, 1)).toBe(true);
    expect(optionChosen(0, 1)).toBe(false);
    expect(optionChosen([0, 2], 2)).toBe(true);
    expect(optionChosen([0, 2], 1)).toBe(false);
    expect(optionChosen(undefined, 0)).toBe(false);
  });

  it('shows a stimulus once per run of questions that share it', () => {
    const questions = [
      { stimulus: 'Passage A' },
      { stimulus: 'Passage A' },
      { stimulus: null },
      { stimulus: 'Passage B' },
      { stimulus: '' },
      { stimulus: 'Passage A' },
    ];
    expect(questions.map((_, i) => showsStimulus(questions, i))).toEqual([true, false, false, true, false, true]);
  });

  describe('blankQuestion', () => {
    it('carries the stimulus across a type switch but leaves an empty one absent', () => {
      expect(blankQuestion('numeric', { type: 'multiple_choice', prompt: 'p', stimulus: 'Read this', answer: 0 })).toEqual({ type: 'numeric', prompt: 'p', points: 1, stimulus: 'Read this', answer: { value: 0, tolerance: 0 } });
      expect(blankQuestion('numeric', { stimulus: null })).not.toHaveProperty('stimulus');
      expect(blankQuestion('numeric', { stimulus: '' })).not.toHaveProperty('stimulus');
    });

    it('starts a fill_blank with one empty accepted answer graded automatically', () => {
      expect(blankQuestion('fill_blank', { prompt: 'The ____.' })).toEqual({ type: 'fill_blank', prompt: 'The ____.', points: 1, answer: [''], auto_grade: true });
    });

    it('defaults long_answer points to 6 unless the previous value is already 4-10', () => {
      expect(blankQuestion('long_answer')).toEqual({ type: 'long_answer', prompt: '', points: 6, answer: '' });
      expect(blankQuestion('long_answer', { points: 2 }).points).toBe(6);
      expect(blankQuestion('long_answer', { points: 8 }).points).toBe(8);
      expect(blankQuestion('long_answer', { points: 11 }).points).toBe(6);
    });
  });
});

describe('expression answers', () => {
  const q = asQuestion({ type: 'expression', answer: { kind: 'expression', value: '2x + 6', latex: '2x+6' } });

  it('shows a response as LaTeX math when the keyboard sent it, else as typed', () => {
    expect(formatResponse(q, { ascii: '2(x+3)', latex: '2\\left(x+3\\right)' })).toBe('\\(2\\left(x+3\\right)\\)');
    expect(formatResponse(q, { ascii: '2(x+3)' })).toBe('2(x+3)');
  });

  it('shows the key from its LaTeX', () => {
    expect(formatAnswer(q, q.answer)).toBe('\\(2x+6\\)');
    expect(keyFor(q, q.answer)).toBe('\\(2x+6\\)');
  });

  it('is not a free-text response', () => {
    expect(isTextResponse('expression')).toBe(false);
  });
});

describe('proof answers', () => {
  const blocks = ['Given', 'Step A', 'Step B', 'Conclusion', 'Distractor'];
  const rules = [{ block: 3, after: [1, 2] }, { block: 0, after: [] }, { block: 2, after: [0] }, { block: 1, after: [0] }];
  const q = asQuestion({ type: 'proof_order', options: blocks, answer: rules });

  it('orders the blocks so every rule holds, lowest block first where free', () => {
    expect(proofOrder(rules)).toEqual([0, 1, 2, 3]);
    expect(proofOrder([{ block: 1, after: [] }, { block: 0, after: [1] }])).toEqual([1, 0]);
  });

  it('shows a response and the key as steps, and the key as letters', () => {
    expect(formatResponse(q, [0, 2, 1, 3])).toBe('Given → Step B → Step A → Conclusion');
    expect(formatAnswer(q, rules)).toBe('Given → Step A → Step B → Conclusion');
    expect(keyFor(q, rules)).toBe('A, B, C, D');
  });

  it('shows a two-column proof as numbered rows and treats it as free text', () => {
    const t = asQuestion({ type: 'proof_table', options: ['Given'], answer: [{ statement: 'AB = CD', reason: 'Given' }] });
    expect(formatAnswer(t, t.answer)).toBe('1. AB = CD (Given)');
    expect(formatResponse(t, [{ statement: 'x', reason: '' }, { statement: '', reason: '' }])).toBe('1. x (no reason)');
    expect(isTextResponse('proof_table')).toBe(true);
  });
});

describe('graph answers', () => {
  it('reads points, a line and number-line marks', () => {
    const pts = asQuestion({ type: 'graph', graph: { kind: 'points', x: [-5, 5], y: [-5, 5] }, answer: [[2, 3], [-1, 4]] });
    expect(formatAnswer(pts, pts.answer)).toBe('(2, 3), (−1, 4)');
    expect(formatResponse(pts, [])).toBe('(nothing plotted)');
    const line = asQuestion({ type: 'graph', graph: { kind: 'line', x: [-5, 5], y: [-5, 5] }, answer: [[0, 1], [1, 3]] });
    expect(keyFor(line, line.answer)).toBe('the line through (0, 1) and (1, 3)');
    const nl = asQuestion({ type: 'graph', graph: { kind: 'number_line', x: [-5, 5] }, answer: [{ from: null, to: 1, from_closed: false, to_closed: false }, { from: 3, to: 3, from_closed: true, to_closed: true }] });
    expect(formatAnswer(nl, nl.answer)).toBe('(−∞, 1) and {3}');
    expect(isTextResponse('graph')).toBe(false);
  });
});
