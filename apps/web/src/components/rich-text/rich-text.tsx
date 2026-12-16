import { Component, forceUpdate, h, Host, Prop, Watch } from '@stencil/core';
import { renderRich, mathInline } from '../../services/rich-text';
import { hasMath, loadMath, mathReady } from '../../services/math';

/**
 * Author text -- a prompt, a stimulus, a rationale, a study guide -- in the
 * markdown subset `services/rich-text` understands. Vnodes only; see that
 * file for why there is no sanitizer.
 *
 * Text with math waits for the MathML converter before its first render
 * (a page with no math never loads it); a later change that brings math
 * loads it and redraws.
 */
@Component({ tag: 'rich-text', styleUrl: 'rich-text.css', shadow: true })
export class RichText {
  @Prop() text = '';

  /** Headings, lists, quotes, fences, rules and links: on for materials, off for questions. */
  @Prop() blocks = false;

  /** Math only, no marks or paragraphs, drawn in a span: for answer choices inside a label. */
  @Prop({ reflect: true }) inline = false;

  componentWillLoad() {
    return this.ensureMath();
  }

  @Watch('text')
  textChanged() {
    if (hasMath(this.text) && !mathReady()) {
      void this.ensureMath().then(() => forceUpdate(this));
    }
  }

  private ensureMath(): Promise<void> {
    return hasMath(this.text) && !mathReady() ? loadMath() : Promise.resolve();
  }

  render() {
    if (this.inline) {
      return <Host>{mathInline(this.text)}</Host>;
    }
    return <div class="rich">{renderRich(this.text, { blocks: this.blocks })}</div>;
  }
}
