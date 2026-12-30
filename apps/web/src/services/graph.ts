import type { GraphConfig, GraphPoint, NumberLineMark } from '@24hc/shared';

/** Mirrors App\Support\Math\Graph: at most this many points, and marks on a number line. */
export const GRAPH_POINTS_MAX = 10;
export const GRAPH_MARKS_MAX = 5;

const EPS = 1e-9;

/** A number as the views write it: no trailing zeros, a real minus sign. */
export function graphNumber(v: number): string {
  const s = String(Math.round(v * 1e6) / 1e6);
  return s.startsWith('-') ? `−${s.slice(1)}` : s;
}

export function samePoint(a: GraphPoint, b: GraphPoint): boolean {
  return Math.abs(a[0] - b[0]) < EPS && Math.abs(a[1] - b[1]) < EPS;
}

/** The nearest multiple of `step`, kept inside [min, max]. */
export function snap(v: number, step: number, min: number, max: number): number {
  const s = Math.round(v / step) * step;
  return Math.min(max, Math.max(min, Math.round(s * 1e9) / 1e9));
}

export function onStep(v: number, step: number): boolean {
  const k = v / step;
  return Math.abs(k - Math.round(k)) < 1e-6;
}

function markText(m: NumberLineMark): string {
  if (m.from !== null && m.from === m.to) return `{${graphNumber(m.from)}}`;
  return `${m.from_closed ? '[' : '('}${m.from === null ? '−∞' : graphNumber(m.from)}, ${m.to === null ? '∞' : graphNumber(m.to)}${m.to_closed ? ']' : ')'}`;
}

/** "(2, 3), (−1, 4)", "the line through (0, 1) and (1, 3)", or "[2, ∞)": as App\Support\Math\Graph::format. */
export function formatGraph(graph: GraphConfig | null | undefined, value: unknown): string {
  if (!Array.isArray(value) || value.length === 0) return '(nothing plotted)';
  if (graph?.kind === 'number_line') {
    return (value as NumberLineMark[]).map((m) => (m && typeof m === 'object' ? markText(m) : '?')).join(' and ');
  }
  const points = (value as GraphPoint[]).map((p) => (Array.isArray(p) && p.length === 2 ? `(${graphNumber(p[0])}, ${graphNumber(p[1])})` : '?'));
  return graph?.kind === 'line' && points.length === 2 ? `the line through ${points[0]} and ${points[1]}` : points.join(', ');
}
