import { gradeLabel, spacedCode } from './class-format';

describe('class-format', () => {
  it('labels a grade, and nothing for no grade', () => {
    expect(gradeLabel('grade-3')).toBe('Grade 3');
    expect(gradeLabel('9-12')).toBe('9-12');
    expect(gradeLabel(null)).toBe('');
  });

  it('splits an 8-character code in two halves', () => {
    expect(spacedCode('ABCDEFGH')).toBe('ABCD EFGH');
    expect(spacedCode('ABC')).toBe('ABC');
  });
});
