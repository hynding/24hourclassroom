import { Component, h, Prop, State } from '@stencil/core';
import { canSpeak, speakingId, subscribeReading, toggleSpeaking } from '../../services/read-aloud';

let nextId = 0;

/**
 * A speaker button that reads `text` aloud on the device
 * (services/read-aloud.ts) and turns into "Stop" while it speaks. Draws
 * nothing in a browser that cannot speak. `label` is what a screen reader
 * hears ("Read question 3 aloud"); the visible word is "Listen", or "Stop".
 */
@Component({ tag: 'read-aloud-button', styleUrl: 'read-aloud-button.css', shadow: true })
export class ReadAloudButton {
  /** Author markdown or plain text. */
  @Prop() text = '';
  @Prop() label = 'Read aloud';

  @State() speaking = false;

  private readonly id = `ra-${++nextId}`;
  private unsubscribe?: () => void;

  connectedCallback() {
    this.unsubscribe = subscribeReading(() => {
      this.speaking = speakingId() === this.id;
    });
    this.speaking = speakingId() === this.id;
  }

  disconnectedCallback() {
    this.unsubscribe?.();
  }

  private onClick = (e: Event) => {
    // Never also tick the choice or flip the card this button sits beside.
    e.preventDefault();
    e.stopPropagation();
    toggleSpeaking(this.id, this.text);
  };

  render() {
    if (!canSpeak() || !this.text) {
      return null;
    }
    return (
      <button type="button" class="btn speak" aria-label={this.speaking ? 'Stop reading' : this.label} aria-pressed={this.speaking ? 'true' : 'false'} onClick={this.onClick}>
        <svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
          {this.speaking
            ? <path d="M7 7h10v10H7z" />
            : [<path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z" />, <path d="M15.5 9a4 4 0 0 1 0 6" />, <path d="M18 6.5a7.5 7.5 0 0 1 0 11" />]}
        </svg>
        <span class="word" aria-hidden="true">{this.speaking ? 'Stop' : 'Listen'}</span>
      </button>
    );
  }
}
