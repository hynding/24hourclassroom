import { Component, Event, EventEmitter, h, Host, Prop, State } from '@stencil/core';
import type { GraphConfig, GraphPoint, NumberLineMark } from '@24hc/shared';
import { formatGraph, GRAPH_MARKS_MAX, GRAPH_POINTS_MAX, graphNumber, onStep, samePoint, snap } from '../../services/graph';

/** Drawing units: the longer axis of a grid, and a number line's length. */
const SIZE = 360;
const PAD = 28;
const LINE_HEIGHT = 64;

type EndKind = 'closed' | 'open' | 'arrow';

/**
 * A coordinate grid or number line drawn as our own SVG. A click or tap on
 * the drawing plots (snapped to the step) or removes what is there; every
 * plot can also be made with the form controls under it, so keyboard and
 * screen-reader users never need the drawing. Emits `graphChange` with
 * points `[[x, y], ...]` or number-line marks.
 */
@Component({ tag: 'graph-input', styleUrl: 'graph-input.css', shadow: true })
export class GraphInput {
  @Prop() graph: GraphConfig;
  @Prop() value: GraphPoint[] | NumberLineMark[] | null = null;
  @Prop() disabled = false;
  /** Print: the empty drawing only. */
  @Prop() blank = false;
  /** Names the drawing and its controls ("Question 3"). */
  @Prop() label = 'Graph';

  @Event() graphChange: EventEmitter<GraphPoint[] | NumberLineMark[]>;

  @State() x = '';
  @State() y = '';
  @State() error = '';

  private svg?: SVGSVGElement;

  private get step(): number {
    return this.graph?.step && this.graph.step > 0 ? this.graph.step : 1;
  }

  private get isLine(): boolean {
    return this.graph?.kind === 'number_line';
  }

  private points(): GraphPoint[] {
    return !this.isLine && Array.isArray(this.value) ? (this.value as GraphPoint[]).filter((p) => Array.isArray(p) && p.length === 2) : [];
  }

  private marks(): NumberLineMark[] {
    return this.isLine && Array.isArray(this.value) ? (this.value as NumberLineMark[]).filter((m) => m && typeof m === 'object' && !Array.isArray(m)) : [];
  }

  private maxPoints(): number {
    return this.graph?.kind === 'line' ? 2 : GRAPH_POINTS_MAX;
  }

  /** Cell size and drawing size, square cells. */
  private frame() {
    const [x0, x1] = this.graph.x;
    const nx = (x1 - x0) / this.step;
    if (this.isLine) {
      return { cell: SIZE / nx, w: SIZE, ht: LINE_HEIGHT };
    }
    const [y0, y1] = this.graph.y ?? [-10, 10];
    const ny = (y1 - y0) / this.step;
    const cell = SIZE / Math.max(nx, ny);
    return { cell, w: cell * nx, ht: cell * ny };
  }

  private px(x: number): number {
    return PAD + ((x - this.graph.x[0]) / this.step) * this.frame().cell;
  }

  private py(y: number): number {
    const [, y1] = this.graph.y ?? [-10, 10];
    return PAD + ((y1 - y) / this.step) * this.frame().cell;
  }

  addPoint(p: GraphPoint) {
    const points = this.points();
    if (points.some((q) => samePoint(q, p))) return;
    // A line takes two points: a third replaces the second.
    const next = points.length >= this.maxPoints() ? [...points.slice(0, this.maxPoints() - 1), p] : [...points, p];
    this.graphChange.emit(next);
  }

  removePoint(i: number) {
    this.graphChange.emit(this.points().filter((_, j) => j !== i));
  }

  setMark(i: number, patch: Partial<NumberLineMark>) {
    this.graphChange.emit(this.marks().map((m, j) => (j === i ? { ...m, ...patch } : m)));
  }

  addMark(at?: number) {
    const [x0, x1] = this.graph.x;
    const v = at ?? snap((x0 + x1) / 2, this.step, x0, x1);
    this.graphChange.emit([...this.marks(), { from: v, to: v, from_closed: true, to_closed: true }]);
  }

  removeMark(i: number) {
    this.graphChange.emit(this.marks().filter((_, j) => j !== i));
  }

  /** A click on the drawing: plot at the nearest step, or take away what is there. */
  private onClick(e: MouseEvent) {
    if (this.disabled || this.blank || !this.svg) return;
    const rect = this.svg.getBoundingClientRect();
    const { w, ht, cell } = this.frame();
    const scale = (w + 2 * PAD) / rect.width;
    const sx = (e.clientX - rect.left) * scale;
    const sy = (e.clientY - rect.top) * ((ht + 2 * PAD) / rect.height);
    const [x0, x1] = this.graph.x;
    const x = snap(x0 + ((sx - PAD) / cell) * this.step, this.step, x0, x1);
    if (this.isLine) {
      const marks = this.marks();
      const at = marks.findIndex((m) => m.from === x && m.to === x);
      if (at >= 0) this.removeMark(at);
      else if (marks.length < GRAPH_MARKS_MAX) this.addMark(x);
      return;
    }
    const [y0, y1] = this.graph.y ?? [-10, 10];
    const y = snap(y1 - ((sy - PAD) / cell) * this.step, this.step, y0, y1);
    const at = this.points().findIndex((p) => samePoint(p, [x, y]));
    if (at >= 0) this.removePoint(at);
    else this.addPoint([x, y]);
  }

  plotTyped() {
    const x = Number(this.x);
    const y = Number(this.y);
    const [x0, x1] = this.graph.x;
    const [y0, y1] = this.graph.y ?? [-10, 10];
    if (this.x.trim() === '' || this.y.trim() === '' || !Number.isFinite(x) || !Number.isFinite(y)) {
      this.error = 'Type both numbers.';
      return;
    }
    if (x < x0 || x > x1 || y < y0 || y > y1 || !onStep(x, this.step) || !onStep(y, this.step)) {
      this.error = `Use x from ${graphNumber(x0)} to ${graphNumber(x1)} and y from ${graphNumber(y0)} to ${graphNumber(y1)}, in steps of ${graphNumber(this.step)}.`;
      return;
    }
    this.error = '';
    this.addPoint([x, y]);
    this.x = '';
    this.y = '';
  }

  private renderGrid() {
    const { w, ht } = this.frame();
    const [x0, x1] = this.graph.x;
    const [y0, y1] = this.graph.y ?? [-10, 10];
    const xs: number[] = [];
    for (let v = x0; v <= x1 + 1e-9; v += this.step) xs.push(Math.round(v * 1e9) / 1e9);
    const ys: number[] = [];
    for (let v = y0; v <= y1 + 1e-9; v += this.step) ys.push(Math.round(v * 1e9) / 1e9);
    const every = (n: number) => Math.max(1, Math.ceil(n / 12));
    const ax = 0 >= y0 && 0 <= y1 ? this.py(0) : PAD + ht;
    const ay = 0 >= x0 && 0 <= x1 ? this.px(0) : PAD;
    return [
      ...xs.map((v) => <line class="grid" x1={this.px(v)} y1={PAD} x2={this.px(v)} y2={PAD + ht}></line>),
      ...ys.map((v) => <line class="grid" x1={PAD} y1={this.py(v)} x2={PAD + w} y2={this.py(v)}></line>),
      <line class="axis" x1={PAD} y1={ax} x2={PAD + w} y2={ax}></line>,
      <line class="axis" x1={ay} y1={PAD} x2={ay} y2={PAD + ht}></line>,
      ...xs.filter((_, i) => i % every(xs.length) === 0 && xs[i] !== 0).map((v) => <text class="tick" x={this.px(v)} y={ax + 14} text-anchor="middle">{graphNumber(v)}</text>),
      ...ys.filter((_, i) => i % every(ys.length) === 0 && ys[i] !== 0).map((v) => <text class="tick" x={ay - 5} y={this.py(v) + 4} text-anchor="end">{graphNumber(v)}</text>),
      <text class="tick" x={PAD + w + 4} y={ax + 4}>x</text>,
      <text class="tick" x={ay + 5} y={PAD - 8}>y</text>,
    ];
  }

  private renderPlot() {
    const points = this.points();
    const shapes = [];
    if (this.graph.kind === 'line' && points.length === 2 && !samePoint(points[0], points[1])) {
      const [a, b] = points.map(([x, y]) => [this.px(x), this.py(y)]);
      const dx = b[0] - a[0];
      const dy = b[1] - a[1];
      const len = Math.hypot(dx, dy);
      const k = (4 * SIZE) / len;
      shapes.push(<line class="plot-line" clip-path="url(#plot-area)" x1={a[0] - dx * k} y1={a[1] - dy * k} x2={b[0] + dx * k} y2={b[1] + dy * k}></line>);
    }
    return [...shapes, ...points.map(([x, y]) => <circle class="dot" cx={this.px(x)} cy={this.py(y)} r={6}></circle>)];
  }

  private renderNumberLine() {
    const { w } = this.frame();
    const [x0, x1] = this.graph.x;
    const xs: number[] = [];
    for (let v = x0; v <= x1 + 1e-9; v += this.step) xs.push(Math.round(v * 1e9) / 1e9);
    const every = Math.max(1, Math.ceil(xs.length / 12));
    const y = PAD + 8;
    const left = PAD - 18;
    const right = PAD + w + 18;
    const marks = this.marks();
    return [
      <line class="axis" x1={left} y1={y} x2={right} y2={y}></line>,
      <polygon class="axis-head" points={`${left - 2},${y} ${left + 8},${y - 5} ${left + 8},${y + 5}`}></polygon>,
      <polygon class="axis-head" points={`${right + 2},${y} ${right - 8},${y - 5} ${right - 8},${y + 5}`}></polygon>,
      ...xs.map((v, i) => [
        <line class="axis" x1={this.px(v)} y1={y - 6} x2={this.px(v)} y2={y + 6}></line>,
        i % every === 0 && <text class="tick" x={this.px(v)} y={y + 22} text-anchor="middle">{graphNumber(v)}</text>,
      ]),
      ...marks.map((m) => {
        const a = m.from === null ? left : this.px(m.from);
        const b = m.to === null ? right : this.px(m.to);
        return [
          a !== b && <line class="plot-line" x1={a} y1={y} x2={b} y2={y}></line>,
          m.from === null && <polygon class="plot-head" points={`${left - 4},${y} ${left + 8},${y - 7} ${left + 8},${y + 7}`}></polygon>,
          m.to === null && <polygon class="plot-head" points={`${right + 4},${y} ${right - 8},${y - 7} ${right - 8},${y + 7}`}></polygon>,
          m.from !== null && <circle class={m.from_closed ? 'dot' : 'dot open'} cx={a} cy={y} r={6}></circle>,
          m.to !== null && m.to !== m.from && <circle class={m.to_closed ? 'dot' : 'dot open'} cx={b} cy={y} r={6}></circle>,
        ];
      }),
    ];
  }

  private renderDrawing() {
    const { w, ht } = this.frame();
    const shown = this.blank ? 'blank' : formatGraph(this.graph, this.value);
    const kind = this.isLine ? 'Number line' : 'Grid';
    return (
      <svg
        ref={(el) => (this.svg = el as SVGSVGElement)}
        class={{ drawing: true, live: !this.disabled && !this.blank }}
        viewBox={`0 0 ${w + 2 * PAD} ${this.isLine ? ht : ht + 2 * PAD}`}
        role="img"
        aria-label={`${this.label}: ${kind}, ${shown}`}
        onClick={(e) => this.onClick(e)}
      >
        <defs>
          <clipPath id="plot-area"><rect x={PAD} y={PAD} width={w} height={ht}></rect></clipPath>
        </defs>
        {this.isLine ? this.renderNumberLine() : [this.renderGrid(), !this.blank && this.renderPlot()]}
      </svg>
    );
  }

  private endKind(m: NumberLineMark, end: 'from' | 'to'): EndKind {
    return m[end] === null ? 'arrow' : m[`${end}_closed`] ? 'closed' : 'open';
  }

  private setEnd(i: number, end: 'from' | 'to', kind: EndKind) {
    const m = this.marks()[i];
    const [x0, x1] = this.graph.x;
    const fallback = m[end === 'from' ? 'to' : 'from'] ?? snap((x0 + x1) / 2, this.step, x0, x1);
    this.setMark(i, kind === 'arrow' ? { [end]: null, [`${end}_closed`]: false } : { [end]: m[end] ?? fallback, [`${end}_closed`]: kind === 'closed' });
  }

  private setEndValue(i: number, end: 'from' | 'to', raw: string) {
    const v = Number(raw);
    if (raw.trim() === '' || !Number.isFinite(v)) return;
    const [x0, x1] = this.graph.x;
    this.setMark(i, { [end]: snap(v, this.step, x0, x1) });
  }

  private renderEnd(m: NumberLineMark, i: number, end: 'from' | 'to') {
    const name = end === 'from' ? 'Left end' : 'Right end';
    const kind = this.endKind(m, end);
    return (
      <span class="end">
        <label>
          {name}
          <select onInput={(e) => this.setEnd(i, end, (e.target as HTMLSelectElement).value as EndKind)}>
            <option value="closed" selected={kind === 'closed'}>closed dot (included)</option>
            <option value="open" selected={kind === 'open'}>open dot (not included)</option>
            <option value="arrow" selected={kind === 'arrow'}>arrow (keeps going)</option>
          </select>
        </label>
        {kind !== 'arrow' && (
          <input
            type="number"
            step={this.step}
            min={this.graph.x[0]}
            max={this.graph.x[1]}
            value={m[end] ?? ''}
            aria-label={`Mark ${i + 1}, ${name.toLowerCase()} at`}
            onChange={(e) => this.setEndValue(i, end, (e.target as HTMLInputElement).value)}
          />
        )}
      </span>
    );
  }

  private renderControls() {
    if (this.isLine) {
      const marks = this.marks();
      return (
        <div class="controls">
          {marks.map((m, i) => (
            <fieldset class="mark">
              <legend>Mark {i + 1}</legend>
              {this.renderEnd(m, i, 'from')}
              {this.renderEnd(m, i, 'to')}
              <button type="button" class="btn" onClick={() => this.removeMark(i)}>Remove mark {i + 1}</button>
            </fieldset>
          ))}
          <button type="button" class="btn" disabled={marks.length >= GRAPH_MARKS_MAX} onClick={() => this.addMark()}>Add a mark</button>
          <p class="hint">Tap the line to put a dot there, or tap a dot to take it away. A dot can grow into a segment or ray by changing its ends.</p>
        </div>
      );
    }
    const points = this.points();
    return (
      <div class="controls">
        {points.length > 0 && (
          <ul class="points">
            {points.map((p, i) => (
              <li>
                ({graphNumber(p[0])}, {graphNumber(p[1])})
                <button type="button" class="btn" onClick={() => this.removePoint(i)} aria-label={`Remove point (${graphNumber(p[0])}, ${graphNumber(p[1])})`}>Remove</button>
              </li>
            ))}
          </ul>
        )}
        <div class="typed">
          <label>x<input type="number" step={this.step} value={this.x} onInput={(e) => (this.x = (e.target as HTMLInputElement).value)} /></label>
          <label>y<input type="number" step={this.step} value={this.y} onInput={(e) => (this.y = (e.target as HTMLInputElement).value)} /></label>
          <button type="button" class="btn" onClick={() => this.plotTyped()}>Plot point</button>
        </div>
        {this.error && <p class="error" role="alert">{this.error}</p>}
        <p class="hint">
          {this.graph.kind === 'line' ? 'Plot two points on the line; the line is drawn through them. ' : ''}
          Tap the grid to plot a point, or tap a point to take it away.
        </p>
      </div>
    );
  }

  render() {
    if (!this.graph || !Array.isArray(this.graph.x)) return null;
    return (
      <Host>
        {this.renderDrawing()}
        {!this.blank && (this.disabled ? <p class="shown">{formatGraph(this.graph, this.value)}</p> : this.renderControls())}
      </Host>
    );
  }
}
