import { Component, Event, EventEmitter, h, Host, Prop, State } from '@stencil/core';
import { mathLabel, textWithMath } from '../../services/rich-text';

/**
 * Proof blocks: the student builds a proof from a bank of statements, some
 * of them distractors. Buttons, not dragging, move every block (add, up,
 * down, remove), so a keyboard or switch user builds it the same way; a
 * status line says what each move did. Emits the chosen block indices in
 * order (authored indices: the bank's shuffle is only presentational).
 */
@Component({ tag: 'proof-builder', styleUrl: 'proof-builder.css', shadow: true })
export class ProofBuilder {
  @Prop() blocks: string[] = [];
  /** The bank's display order (option-order.ts). */
  @Prop() order: number[] = [];
  @Prop() value: number[] = [];
  @Prop() disabled = false;

  @Event() proofChange: EventEmitter<number[]>;

  @State() status = '';

  private chosen(): number[] {
    return Array.isArray(this.value) ? this.value : [];
  }

  private set(next: number[], status: string) {
    this.status = status;
    this.proofChange.emit(next);
  }

  add(block: number) {
    const proof = this.chosen();
    this.set([...proof, block], `Added as step ${proof.length + 1}.`);
  }

  move(at: number, by: -1 | 1) {
    const proof = [...this.chosen()];
    const to = at + by;
    if (to < 0 || to >= proof.length) return;
    [proof[at], proof[to]] = [proof[to], proof[at]];
    this.set(proof, `Moved to step ${to + 1}.`);
  }

  remove(at: number) {
    this.set(this.chosen().filter((_, i) => i !== at), `Step ${at + 1} put back in the blocks.`);
  }

  render() {
    const proof = this.chosen();
    const bank = (this.order.length ? this.order : this.blocks.map((_, i) => i)).filter((i) => !proof.includes(i));
    return (
      <Host>
        <div class="columns">
          <section>
            <p class="title" id="bank-title">Blocks</p>
            {bank.length === 0 ? <p class="empty">Every block is in your proof.</p> : (
              <ul class="bank" aria-labelledby="bank-title">
                {bank.map((i) => (
                  <li>
                    <span class="text">{textWithMath(this.blocks[i])}</span>
                    <button type="button" class="btn" disabled={this.disabled} onClick={() => this.add(i)} aria-label={`Add to proof: ${mathLabel(this.blocks[i]) ?? this.blocks[i]}`}>Add</button>
                  </li>
                ))}
              </ul>
            )}
          </section>
          <section>
            <p class="title" id="proof-title">Your proof</p>
            {proof.length === 0 ? <p class="empty">Add blocks in the order the proof needs them. Not every block belongs.</p> : (
              <ol class="proof" aria-labelledby="proof-title">
                {proof.map((block, at) => (
                  <li>
                    <span class="step" aria-hidden="true">{at + 1}.</span>
                    <span class="text">{textWithMath(this.blocks[block])}</span>
                    <span class="moves">
                      <button type="button" class="btn" disabled={this.disabled || at === 0} onClick={() => this.move(at, -1)} aria-label={`Move step ${at + 1} up`}>↑</button>
                      <button type="button" class="btn" disabled={this.disabled || at === proof.length - 1} onClick={() => this.move(at, 1)} aria-label={`Move step ${at + 1} down`}>↓</button>
                      <button type="button" class="btn" disabled={this.disabled} onClick={() => this.remove(at)} aria-label={`Remove step ${at + 1}`}>Remove</button>
                    </span>
                  </li>
                ))}
              </ol>
            )}
          </section>
        </div>
        <p class="status" role="status">{this.status}</p>
      </Host>
    );
  }
}
