import { Component, Event, EventEmitter, h, Prop } from '@stencil/core';
import { LOOK_BANDS, LOOKS } from '@24hc/shared';
import type { Palette } from '@24hc/shared';

/**
 * A labelled choice of look, grouped by grade band, with "none" first.
 * Used wherever someone chooses a look for others: a course, a class, a
 * guardian's student. The chosen look is never forced: a viewer's own wins.
 */
@Component({ tag: 'look-select', styleUrl: 'look-select.css', shadow: true })
export class LookSelect {
  @Prop() value: Palette | null = null;
  @Prop() label = 'Look';
  /** What "no look" means here, e.g. "The site's look". */
  @Prop() noneLabel = "The site's look";
  @Prop() hint?: string;
  @Prop() disabled = false;

  @Event() lookChange!: EventEmitter<Palette | null>;

  render() {
    return (
      <div class="field">
        <label htmlFor="look">{this.label}</label>
        {this.hint && <p class="hint" id="look-hint">{this.hint}</p>}
        <select
          id="look"
          aria-describedby={this.hint ? 'look-hint' : undefined}
          disabled={this.disabled}
          onChange={(e) => {
            const v = (e.target as HTMLSelectElement).value;
            this.lookChange.emit(v === '' ? null : (v as Palette));
          }}
        >
          <option value="" selected={this.value === null}>{this.noneLabel}</option>
          {LOOK_BANDS.map((band) => (
            <optgroup label={band.label}>
              {LOOKS.filter((l) => l.band === band.value).map((l) => (
                <option value={l.value} selected={this.value === l.value}>{l.label}</option>
              ))}
            </optgroup>
          ))}
        </select>
      </div>
    );
  }
}
