import { GRADE_LEVELS, type GradeLevel } from '@24hc/shared';

/** "Grade 3", or nothing for a class with no grade set. */
export function gradeLabel(grade: GradeLevel | null | undefined): string {
  return GRADE_LEVELS.find((g) => g.value === grade)?.label ?? '';
}

/** "ABCD EFGH": a code is easier to read off a projector in two halves. Typing either form works. */
export function spacedCode(code: string): string {
  return code.length === 8 ? `${code.slice(0, 4)} ${code.slice(4)}` : code;
}
