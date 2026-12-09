import { Component, h, Prop, State } from '@stencil/core';
import { canSpeak, readingPrefs, ReadingPrefs, setReadingPref, subscribeReading } from '../../services/read-aloud';

/**
 * The two reading switches above a practice test, an attempt or a
 * material: "Read aloud" (speaker buttons, services/read-aloud.ts) and
 * "Big buttons" (the simpler view with larger words and touch targets).
 * Both start on for K–2 content (`young`) and off elsewhere; a click is
 * remembered in this browser and applies on every page. The page reads the
 * same switches with readingPrefs() and re-renders on subscribeReading().
 */
@Component({ tag: 'reading-tools', styleUrl: 'reading-tools.css', shadow: true })
export class ReadingTools {
  @Prop() young = false;

  @State() prefs: ReadingPrefs = { readAloud: false, bigView: false };

  private unsubscribe?: () => void;

  connectedCallback() {
    this.prefs = readingPrefs(this.young);
    this.unsubscribe = subscribeReading(() => {
      this.prefs = readingPrefs(this.young);
    });
  }

  disconnectedCallback() {
    this.unsubscribe?.();
  }

  private toggle(key: keyof ReadingPrefs) {
    setReadingPref(key, !this.prefs[key]);
  }

  render() {
    const { readAloud, bigView } = this.prefs;
    return (
      <div class="tools" role="group" aria-label="Reading help">
        {canSpeak() && (
          <button type="button" class={readAloud ? 'btn-primary' : 'btn'} aria-pressed={readAloud ? 'true' : 'false'} onClick={() => this.toggle('readAloud')}>
            Read aloud
          </button>
        )}
        <button type="button" class={bigView ? 'btn-primary' : 'btn'} aria-pressed={bigView ? 'true' : 'false'} onClick={() => this.toggle('bigView')}>
          Big buttons
        </button>
      </div>
    );
  }
}
