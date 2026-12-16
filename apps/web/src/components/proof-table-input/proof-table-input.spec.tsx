import { newSpecPage } from '@stencil/core/testing';
import { h } from '@stencil/core';
import { ProofTableInput } from './proof-table-input';

describe('proof-table-input', () => {
  it('edits, adds and removes rows and offers the reason bank', async () => {
    const page = await newSpecPage({
      components: [ProofTableInput],
      template: () => <proof-table-input name="q-7" reasons={['Given', 'Reflexive property']} value={[{ statement: 'AB = CD', reason: 'Given' }]}></proof-table-input>,
    });
    const sent: unknown[] = [];
    page.root.addEventListener('proofChange', (e: CustomEvent) => sent.push(e.detail));
    const root = page.root.shadowRoot;
    expect(Array.from(root.querySelectorAll('datalist#q-7-reasons option')).map((o) => o.getAttribute('value'))).toEqual(['Given', 'Reflexive property']);
    const reason = root.querySelector('input[aria-label="Reason 1"]') as HTMLInputElement;
    expect(reason.getAttribute('list')).toBe('q-7-reasons');
    reason.value = 'Reflexive property';
    reason.dispatchEvent(new Event('input'));
    expect(sent[0]).toEqual([{ statement: 'AB = CD', reason: 'Reflexive property' }]);
    (Array.from(root.querySelectorAll('button')).find((b) => b.textContent === 'Add a row') as HTMLButtonElement).click();
    expect(sent[1]).toEqual([{ statement: 'AB = CD', reason: 'Given' }, { statement: '', reason: '' }]);
    expect((root.querySelector('button[aria-label="Remove row 1"]') as HTMLButtonElement).hasAttribute('disabled')).toBe(true);
  });

  it('starts with one empty row', async () => {
    const page = await newSpecPage({ components: [ProofTableInput], template: () => <proof-table-input value={null}></proof-table-input> });
    expect(page.root.shadowRoot.querySelectorAll('tbody tr').length).toBe(1);
  });
});
