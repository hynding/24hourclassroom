import { newSpecPage } from '@stencil/core/testing';
import { h } from '@stencil/core';

const checkStep = jest.fn();
jest.mock('../../services/tests-store', () => ({ testsStore: { checkStep: (...a: unknown[]) => checkStep(...a) } }));
jest.mock('../../services/math-keyboard', () => ({ mathKeyboardReady: () => false, loadMathKeyboard: () => Promise.resolve(false) }));

import { WorkSteps } from './work-steps';
import { MathInput } from '../math-input/math-input';

describe('work-steps', () => {
  beforeEach(() => checkStep.mockReset());

  it('adds and removes steps, labelling each box', async () => {
    const page = await newSpecPage({ components: [WorkSteps, MathInput], template: () => <work-steps label="Question 2" steps={[{ ascii: '2x=4' }]}></work-steps> });
    const sent: unknown[] = [];
    page.root.addEventListener('stepsChange', (e: CustomEvent) => sent.push(e.detail));
    const root = page.root.shadowRoot;
    expect((root.querySelector('math-input') as any).label).toBe('Question 2, step 1');
    (Array.from(root.querySelectorAll('button')).find((b) => b.textContent === 'Add a step') as HTMLButtonElement).click();
    expect(sent[0]).toEqual([{ ascii: '2x=4' }, { ascii: '', latex: '' }]);
    (root.querySelector('button[aria-label="Remove step 1"]') as HTMLButtonElement).click();
    expect(sent[1]).toEqual([]);
  });

  it('marks each step against the one before when checking is on', async () => {
    checkStep.mockImplementation((_b: string, a: string) => Promise.resolve({ verdict: a === 'x=2' ? 'equal' : 'different' }));
    const page = await newSpecPage({ components: [WorkSteps, MathInput], template: () => <work-steps check steps={[{ ascii: '2x=4' }, { ascii: 'x=2' }, { ascii: 'x=3' }]}></work-steps> });
    await (page.rootInstance as WorkSteps).runChecks();
    await page.waitForChanges();
    expect(checkStep).toHaveBeenCalledWith('2x=4', 'x=2');
    expect(checkStep).toHaveBeenCalledWith('x=2', 'x=3');
    const verdicts = Array.from(page.root.shadowRoot.querySelectorAll('.verdict')).map((p) => p.textContent);
    expect(verdicts).toEqual(['✓ Equal to the step before', '? Not equal to the step before: check this step']);
    // Unchanged pairs are not asked again.
    await (page.rootInstance as WorkSteps).runChecks();
    expect(checkStep).toHaveBeenCalledTimes(2);
  });

  it('shows the steps read-only, or says none were shown', async () => {
    const page = await newSpecPage({ components: [WorkSteps], template: () => <work-steps readonly steps={[]}></work-steps> });
    expect(page.root.shadowRoot.textContent).toContain('No work shown.');
  });
});
