import { numericResponse } from './question-input';

describe('numericResponse', () => {
  it('keeps a plain number a number', () => {
    expect(numericResponse('42')).toBe(42);
    expect(numericResponse(' -3.5 ')).toBe(-3.5);
    expect(numericResponse('.25')).toBe(0.25);
  });

  it('sends fractions, mixed numbers and commas as text for the server to read', () => {
    expect(numericResponse('3/4')).toBe('3/4');
    expect(numericResponse('2 1/2')).toBe('2 1/2');
    expect(numericResponse('1,000')).toBe('1,000');
  });

  it('treats an empty box as no answer', () => {
    expect(numericResponse('  ')).toBeNull();
  });
});
