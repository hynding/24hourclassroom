import { newSpecPage } from '@stencil/core/testing';
import { h } from '@stencil/core';
import { ProofBuilder } from './proof-builder';

describe('proof-builder', () => {
  const blocks = ['Given', 'Step', 'Conclusion'];

  it('adds, moves and removes blocks with buttons and says what happened', async () => {
    const page = await newSpecPage({ components: [ProofBuilder], template: () => <proof-builder blocks={blocks} order={[2, 0, 1]} value={[]}></proof-builder> });
    const sent: number[][] = [];
    page.root.addEventListener('proofChange', (e: CustomEvent) => sent.push(e.detail));
    const root = page.root.shadowRoot;
    // The bank follows the shuffled order.
    expect(Array.from(root.querySelectorAll('.bank .text')).map((t) => t.textContent)).toEqual(['Conclusion', 'Given', 'Step']);
    (root.querySelectorAll('.bank button')[1] as HTMLButtonElement).click();
    expect(root.querySelectorAll('.bank button')[1].getAttribute('aria-label')).toContain('Given');
    expect(sent[0]).toEqual([0]);

    page.root.value = [0, 1];
    await page.waitForChanges();
    expect(Array.from(root.querySelectorAll('.bank .text')).map((t) => t.textContent)).toEqual(['Conclusion']);
    expect((root.querySelector('button[aria-label="Move step 1 up"]') as HTMLButtonElement).hasAttribute('disabled')).toBe(true);
    (root.querySelector('button[aria-label="Move step 1 down"]') as HTMLButtonElement).click();
    expect(sent[1]).toEqual([1, 0]);
    (root.querySelector('button[aria-label="Remove step 2"]') as HTMLButtonElement).click();
    expect(sent[2]).toEqual([0]);
    await page.waitForChanges();
    expect(root.querySelector('[role="status"]').textContent).toBe('Step 2 put back in the blocks.');
  });

  it('disables every button when read-only', async () => {
    const page = await newSpecPage({ components: [ProofBuilder], template: () => <proof-builder blocks={blocks} value={[0]} disabled></proof-builder> });
    const buttons = Array.from(page.root.shadowRoot.querySelectorAll('button')) as HTMLButtonElement[];
    expect(buttons.length).toBeGreaterThan(0);
    expect(buttons.every((b) => b.hasAttribute('disabled'))).toBe(true);
  });
});
