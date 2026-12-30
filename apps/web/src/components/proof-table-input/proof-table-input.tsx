import { Component, Event, EventEmitter, h, Host, Prop } from '@stencil/core';
import type { ProofRow } from '@24hc/shared';

/** Rows a student may write (QuestionRules::PROOF_ROWS_MAX). */
const MAX_ROWS = 20;

/**
 * A two-column proof: rows of a statement and its reason. Reasons can be
 * picked from the question's reason bank (a datalist, so typing still
 * works) or written out. Graded by hand.
 */
@Component({ tag: 'proof-table-input', styleUrl: 'proof-table-input.css', shadow: true })
export class ProofTableInput {
  @Prop() reasons: string[] = [];
  @Prop() value: ProofRow[] | null = null;
  @Prop() disabled = false;
  /** A per-question id, so two tables on a page keep their own reason lists. */
  @Prop() name = 'proof';

  @Event() proofChange: EventEmitter<ProofRow[]>;

  private rows(): ProofRow[] {
    return Array.isArray(this.value) && this.value.length ? this.value : [{ statement: '', reason: '' }];
  }

  private setRow(i: number, patch: Partial<ProofRow>) {
    this.proofChange.emit(this.rows().map((r, j) => (j === i ? { ...r, ...patch } : r)));
  }

  render() {
    const rows = this.rows();
    const list = `${this.name}-reasons`;
    return (
      <Host>
        <datalist id={list}>{this.reasons.map((r) => <option value={r}></option>)}</datalist>
        <table>
          <thead>
            <tr><th scope="col">#</th><th scope="col">Statement</th><th scope="col">Reason</th><td></td></tr>
          </thead>
          <tbody>
            {rows.map((row, i) => (
              <tr>
                <td class="num">{i + 1}</td>
                <td><input type="text" maxlength={500} value={row.statement} placeholder="Statement" disabled={this.disabled} aria-label={`Statement ${i + 1}`} onInput={(e) => this.setRow(i, { statement: (e.target as HTMLInputElement).value })} /></td>
                <td><input type="text" maxlength={300} list={list} value={row.reason} placeholder="Reason" disabled={this.disabled} aria-label={`Reason ${i + 1}`} onInput={(e) => this.setRow(i, { reason: (e.target as HTMLInputElement).value })} /></td>
                <td><button type="button" class="btn" disabled={this.disabled || rows.length <= 1} onClick={() => this.proofChange.emit(rows.filter((_, j) => j !== i))} aria-label={`Remove row ${i + 1}`}>Remove</button></td>
              </tr>
            ))}
          </tbody>
        </table>
        <button type="button" class="btn" disabled={this.disabled || rows.length >= MAX_ROWS} onClick={() => this.proofChange.emit([...rows, { statement: '', reason: '' }])}>Add a row</button>
        {this.reasons.length > 0 && <p class="hint">Reasons you can use: {this.reasons.join('; ')}. You may also write your own.</p>}
      </Host>
    );
  }
}
