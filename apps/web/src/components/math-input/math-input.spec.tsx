import { newSpecPage } from '@stencil/core/testing';
import { h } from '@stencil/core';

jest.mock('../../services/math-keyboard', () => ({
  mathKeyboardReady: () => false,
  loadMathKeyboard: () => Promise.resolve(false),
}));

import { MathInput } from './math-input';

describe('math-input', () => {
  it('falls back to a labelled text box that sends what is typed', async () => {
    const page = await newSpecPage({ components: [MathInput], template: () => <math-input label="Your answer" value={{ ascii: '2x' }}></math-input> });
    const input = page.root.shadowRoot.querySelector('input') as HTMLInputElement;
    expect(input.getAttribute('aria-label')).toBe('Your answer');
    expect(input.value).toBe('2x');
    const sent = jest.fn();
    page.root.addEventListener('mathChange', (e: CustomEvent) => sent(e.detail));
    input.value = '2(x+3)';
    input.dispatchEvent(new Event('input'));
    expect(sent).toHaveBeenCalledWith({ ascii: '2(x+3)' });
  });
});
