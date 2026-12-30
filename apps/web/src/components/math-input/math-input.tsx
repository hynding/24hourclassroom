import { Component, Event, EventEmitter, h, Host, Prop, State, Watch } from '@stencil/core';
import type { MathResponse } from '@24hc/shared';
import { loadMathKeyboard, mathKeyboardReady } from '../../services/math-keyboard';

/**
 * One math answer: MathLive's `<math-field>`, with its on-screen keyboard
 * on touch screens, emitting `{ascii, latex}` on every change. `ascii` is
 * what the server grades (App\Support\Math\MathExpr reads it); `latex` is
 * what views draw back. Until MathLive loads, or if it cannot, a plain text
 * box takes the same answer typed as 2(x+3) or sqrt(x).
 */
@Component({ tag: 'math-input', styleUrl: 'math-input.css', shadow: true })
export class MathInput {
  /** The current answer: the keyboard's object, or text typed before it loaded. */
  @Prop() value: MathResponse | string | null = null;

  /** The control's accessible name (the visible prompt is elsewhere). */
  @Prop() label = 'Your answer';

  @Prop() disabled = false;

  @Event() mathChange: EventEmitter<MathResponse>;

  @State() keyboard = mathKeyboardReady();

  private field?: HTMLElement & { value: string; getValue(format: string): string; menuItems?: unknown[]; readOnly?: boolean; hasFocus?(): boolean };

  componentWillLoad() {
    if (!this.keyboard) {
      void loadMathKeyboard().then((ok) => {
        this.keyboard = ok;
      });
    }
  }

  @Watch('value')
  valueChanged() {
    this.syncField();
  }

  private latexOf(): string {
    const v = this.value;
    if (v && typeof v === 'object') return v.latex ?? v.ascii ?? '';
    return typeof v === 'string' ? v : '';
  }

  private asciiOf(): string {
    const v = this.value;
    if (v && typeof v === 'object') return v.ascii ?? '';
    return typeof v === 'string' ? v : '';
  }

  /**
   * Put the answer into the field when it changed from outside (a reload, a
   * reset). Never while the student is typing in it: the value coming back is
   * an echo of an earlier keystroke, and writing it would drop the newer ones.
   */
  private syncField() {
    const f = this.field;
    if (!f || f.hasFocus?.()) return;
    const latex = this.latexOf();
    if (f.value !== latex) f.value = latex;
  }

  private attach = (el: any) => {
    if (!el || el === this.field) return;
    this.field = el;
    el.menuItems = [];
    el.setAttribute('math-virtual-keyboard-policy', 'auto');
    this.syncField();
  };

  private onFieldInput = () => {
    const f = this.field;
    if (!f) return;
    this.mathChange.emit({ ascii: f.getValue('ascii-math'), latex: f.value });
  };

  render() {
    if (!this.keyboard) {
      return (
        <Host>
          <input
            type="text"
            class="typed"
            aria-label={this.label}
            value={this.asciiOf()}
            disabled={this.disabled}
            autocomplete="off"
            spellcheck={false}
            onInput={(e) => this.mathChange.emit({ ascii: (e.target as HTMLInputElement).value })}
          />
        </Host>
      );
    }
    return (
      <Host>
        {/* MathLive's own custom element, so not in Stencil's JSX types. */}
        {h('math-field' as any, { ref: this.attach, 'aria-label': this.label, readOnly: this.disabled, onInput: this.onFieldInput })}
      </Host>
    );
  }
}
