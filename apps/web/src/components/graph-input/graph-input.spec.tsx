import { newSpecPage } from '@stencil/core/testing';
import { h } from '@stencil/core';
import { GraphInput } from './graph-input';
import type { GraphConfig } from '@24hc/shared';

const grid: GraphConfig = { kind: 'points', x: [-5, 5], y: [-5, 5], step: 1 };
const numberLine: GraphConfig = { kind: 'number_line', x: [-5, 5], step: 1 };

describe('graph-input', () => {
  it('plots typed points inside the window and refuses others', async () => {
    const page = await newSpecPage({ components: [GraphInput], template: () => <graph-input graph={grid} value={[[1, 2]]} label="Question 4"></graph-input> });
    const sent: unknown[] = [];
    page.root.addEventListener('graphChange', (e: CustomEvent) => sent.push(e.detail));
    const cmp = page.rootInstance as GraphInput;
    expect(page.root.shadowRoot.querySelector('svg').getAttribute('aria-label')).toBe('Question 4: Grid, (1, 2)');
    cmp.x = '-3';
    cmp.y = '4';
    cmp.plotTyped();
    expect(sent[0]).toEqual([[1, 2], [-3, 4]]);
    cmp.x = '9';
    cmp.y = '0';
    cmp.plotTyped();
    await page.waitForChanges();
    expect(sent).toHaveLength(1);
    expect(page.root.shadowRoot.querySelector('.error').textContent).toContain('x from −5 to 5');
    (page.root.shadowRoot.querySelector('button[aria-label="Remove point (1, 2)"]') as HTMLButtonElement).click();
    expect(sent[1]).toEqual([]);
  });

  it('keeps a line to two points: a third replaces the second', async () => {
    const page = await newSpecPage({ components: [GraphInput], template: () => <graph-input graph={{ ...grid, kind: 'line' }} value={[[0, 1], [1, 3]]}></graph-input> });
    const sent: unknown[] = [];
    page.root.addEventListener('graphChange', (e: CustomEvent) => sent.push(e.detail));
    (page.rootInstance as GraphInput).addPoint([2, 5]);
    expect(sent[0]).toEqual([[0, 1], [2, 5]]);
    expect(page.root.shadowRoot.querySelector('.plot-line')).not.toBeNull();
  });

  it('edits number-line marks: a dot grows into a ray', async () => {
    const page = await newSpecPage({ components: [GraphInput], template: () => <graph-input graph={numberLine} value={[]}></graph-input> });
    const sent: any[] = [];
    page.root.addEventListener('graphChange', (e: CustomEvent) => sent.push(e.detail));
    const cmp = page.rootInstance as GraphInput;
    cmp.addMark(2);
    expect(sent[0]).toEqual([{ from: 2, to: 2, from_closed: true, to_closed: true }]);
    page.root.value = sent[0];
    await page.waitForChanges();
    const selects = page.root.shadowRoot.querySelectorAll('select');
    expect(selects).toHaveLength(2);
    (selects[1] as HTMLSelectElement).value = 'arrow';
    selects[1].dispatchEvent(new Event('input'));
    expect(sent[1]).toEqual([{ from: 2, to: null, from_closed: true, to_closed: false }]);
    page.root.value = sent[1];
    await page.waitForChanges();
    expect(page.root.shadowRoot.querySelector('svg').getAttribute('aria-label')).toBe('Graph: Number line, [2, ∞)');
    expect(page.root.shadowRoot.querySelectorAll('.plot-head')).toHaveLength(1);
  });

  it('draws only the empty window for print, and text when read-only', async () => {
    const page = await newSpecPage({ components: [GraphInput], template: () => <graph-input graph={grid} blank></graph-input> });
    expect(page.root.shadowRoot.querySelector('svg')).not.toBeNull();
    expect(page.root.shadowRoot.querySelector('.controls')).toBeNull();
    const ro = await newSpecPage({ components: [GraphInput], template: () => <graph-input graph={grid} disabled value={[[1, 1]]}></graph-input> });
    expect(ro.root.shadowRoot.querySelector('.controls')).toBeNull();
    expect(ro.root.shadowRoot.querySelector('.shown').textContent).toBe('(1, 1)');
  });
});
