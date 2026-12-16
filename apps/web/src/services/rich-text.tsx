import { h, VNode } from '@stencil/core';
import { drawMath, hasMath, speakMathIn, splitMath } from './math';

/**
 * A deliberately small markdown subset, rendered straight to vnodes.
 *
 * Nothing here ever builds an HTML string: every run of author text becomes
 * a text node, so `<script>` in a prompt renders as the six characters
 * "<script>". That is the whole safety argument -- there is no sanitizer
 * because there is nothing to sanitize.
 *
 * Inline (always): paragraphs separated by a blank line, a single newline
 * inside a paragraph is a line break, pipe tables, **bold**, *italic* and
 * `code`. Underscore emphasis is NOT supported so a fill-in-the-blank
 * `____` survives untouched. Superscripts and subscripts are plain Unicode.
 *
 * Math (always): `\( … \)` inline and `\[ … \]` displayed, in LaTeX, drawn
 * as MathML by services/math (an allowlisted tree, never a string). Marks
 * are not read inside a formula, so `\(a*b*c\)` keeps its stars.
 *
 * Blocks (materials only, `blocks: true`): `#`/`##`/`###` headings, `-`/`*`
 * and `1.` lists one level deep, `>` quotes, ``` fences, `---` rules and
 * [text](http…) links. Images render as their alt text: the file disk is
 * private and signed, so there is no URL a document could point at.
 */
export interface RichTextOptions {
  blocks?: boolean;
}

const TABLE_RULE = /^\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)*\|?\s*$/;
const FENCE = /^```/;
const HEADING = /^(#{1,3})\s+(.*)$/;
const BULLET = /^[-*]\s+(.*)$/;
const ORDERED = /^\d+[.)]\s+(.*)$/;
const QUOTE = /^>\s?(.*)$/;
const RULE = /^-{3,}$|^\*{3,}$/;

export function renderRich(text: string, options: RichTextOptions = {}): VNode[] {
  const blocks = options.blocks === true;
  // A displayed formula may run over several lines; it is still one formula.
  const lines = (text ?? '')
    .replace(/\r\n?/g, '\n')
    .replace(/\\\[[\s\S]*?\\\]/g, (m) => m.replace(/\n/g, ' '))
    .split('\n');
  const out: VNode[] = [];
  let i = 0;

  const isTableStart = (at: number) => lines[at]?.includes('|') && TABLE_RULE.test(lines[at + 1] ?? '');

  while (i < lines.length) {
    const line = lines[i];

    if (line.trim() === '') {
      i++;
      continue;
    }

    if (blocks && FENCE.test(line)) {
      const code: string[] = [];
      i++;
      while (i < lines.length && !FENCE.test(lines[i])) {
        code.push(lines[i]);
        i++;
      }
      i++; // closing fence (or end of text)
      out.push(<pre><code>{code.join('\n')}</code></pre>);
      continue;
    }

    if (isTableStart(i)) {
      const header = cells(lines[i]);
      i += 2;
      const rows: string[][] = [];
      while (i < lines.length && lines[i].includes('|') && lines[i].trim() !== '') {
        rows.push(cells(lines[i]));
        i++;
      }
      // Wrapped so a wide table scrolls within its own box on a phone.
      out.push(
        <div class="table-scroll">
          <table>
            <thead><tr>{header.map((c) => <th>{inline(c, blocks)}</th>)}</tr></thead>
            <tbody>{rows.map((r) => <tr>{header.map((_, k) => <td>{inline(r[k] ?? '', blocks)}</td>)}</tr>)}</tbody>
          </table>
        </div>,
      );
      continue;
    }

    if (blocks) {
      const heading = HEADING.exec(line);
      if (heading) {
        const level = heading[1].length;
        const content = inline(heading[2], blocks);
        // The page already has an h1 (the material title), so `#` is an h2.
        out.push(level === 1 ? <h2>{content}</h2> : level === 2 ? <h3>{content}</h3> : <h4>{content}</h4>);
        i++;
        continue;
      }
      if (RULE.test(line.trim())) {
        out.push(<hr />);
        i++;
        continue;
      }
      if (BULLET.test(line) || ORDERED.test(line)) {
        const ordered = ORDERED.test(line);
        const matcher = ordered ? ORDERED : BULLET;
        const items: VNode[] = [];
        while (i < lines.length && matcher.test(lines[i])) {
          items.push(<li>{inline(matcher.exec(lines[i])[1], blocks)}</li>);
          i++;
        }
        out.push(ordered ? <ol>{items}</ol> : <ul>{items}</ul>);
        continue;
      }
      if (QUOTE.test(line)) {
        const quoted: string[] = [];
        while (i < lines.length && QUOTE.test(lines[i])) {
          quoted.push(QUOTE.exec(lines[i])[1]);
          i++;
        }
        out.push(<blockquote>{paragraph(quoted, blocks)}</blockquote>);
        continue;
      }
    }

    // A paragraph: every following non-blank line that does not start a
    // block of its own. A single newline becomes a line break, because
    // authors lay out data and multi-part prompts line by line.
    const para: string[] = [];
    while (i < lines.length && lines[i].trim() !== '' && !isTableStart(i) && !(blocks && startsBlock(lines[i]))) {
      para.push(lines[i]);
      i++;
    }
    out.push(paragraph(para, blocks));
  }

  return out;
}

/**
 * Prose hard-wrapped in its source (a YAML `|` description) as flowing
 * paragraphs: a line break inside a paragraph becomes a space, unless the
 * next line starts a block (list item, heading, quote, fence). Blank lines
 * still separate paragraphs. Not for guides or poems, whose breaks are meant.
 */
export function unwrapLines(text: string): string {
  const lines = text.split('\n');
  let out = lines[0] ?? '';
  let inFence = FENCE.test(out);
  for (let k = 1; k < lines.length; k++) {
    const prev = lines[k - 1].trim();
    const line = lines[k];
    const joins = !inFence && prev !== '' && line.trim() !== '' && !startsBlock(line) && !HEADING.test(prev) && !RULE.test(prev) && !FENCE.test(prev);
    out += joins ? ' ' + line.trimStart() : '\n' + line;
    if (FENCE.test(line)) {
      inFence = !inFence;
    }
  }
  return out;
}

function startsBlock(line: string): boolean {
  return FENCE.test(line) || HEADING.test(line) || BULLET.test(line) || ORDERED.test(line) || QUOTE.test(line) || RULE.test(line.trim());
}

function paragraph(lines: string[], blocks: boolean): VNode {
  const children: (VNode | string)[] = [];
  lines.forEach((l, k) => {
    if (k > 0) {
      children.push(<br />);
    }
    children.push(...inline(l, blocks));
  });
  return <p>{children}</p>;
}

/** A row's cells. `\|` is a literal bar inside a cell (|x|, as GitHub tables allow), not a divider. */
function cells(row: string): string[] {
  let r = row.trim();
  if (r.startsWith('|')) {
    r = r.slice(1);
  }
  if (r.endsWith('|') && !r.endsWith('\\|')) {
    r = r.slice(0, -1);
  }
  // A scan, not a lookbehind split: Safari before 16.4 cannot parse `(?<!`.
  const out: string[] = [];
  let cell = '';
  for (let i = 0; i < r.length; i++) {
    if (r[i] === '\\' && r[i + 1] === '|') {
      cell += '|';
      i++;
    } else if (r[i] === '|') {
      out.push(cell.trim());
      cell = '';
    } else {
      cell += r[i];
    }
  }
  out.push(cell.trim());
  return out;
}

// Order matters: bold before italic so `**x**` is not read as two italics.
const INLINE = /(\*\*([^*\n]+)\*\*)|(\*([^*\n]+)\*)|(`([^`\n]+)`)|(!?\[([^\]\n]*)\]\(([^)\s]+)\))/g;

/** One formula: an empty span the math service fills (the vdom never owns its children). */
export function mathNode(tex: string, display: boolean): VNode {
  // A displayed formula scrolls sideways on a narrow screen, so it takes focus (WCAG 2.1.1).
  return <span class={display ? 'math math-display' : 'math'} tabindex={display ? 0 : undefined} key={`${display ? 'D' : 'I'}${tex}`} ref={(el) => drawMath(el, tex, display)}></span>;
}

/** Text with its formulas drawn and nothing else read: for answer choices, where `*` is a times sign. */
export function mathInline(text: string): (VNode | string)[] {
  return splitMath(text ?? '').map((p) => (p.kind === 'text' ? p.text : mathNode(p.tex, p.display)));
}

function inline(text: string, blocks: boolean): (VNode | string)[] {
  const out: (VNode | string)[] = [];
  for (const piece of splitMath(text)) {
    if (piece.kind === 'math') {
      out.push(mathNode(piece.tex, piece.display));
    } else {
      out.push(...marks(piece.text, blocks));
    }
  }
  return out;
}

function marks(text: string, blocks: boolean): (VNode | string)[] {
  const out: (VNode | string)[] = [];
  let last = 0;
  INLINE.lastIndex = 0;
  let m: RegExpExecArray | null;
  while ((m = INLINE.exec(text)) !== null) {
    if (m.index > last) {
      out.push(text.slice(last, m.index));
    }
    if (m[1]) {
      out.push(<strong>{m[2]}</strong>);
    } else if (m[3]) {
      out.push(<em>{m[4]}</em>);
    } else if (m[5]) {
      out.push(<code>{m[6]}</code>);
    } else {
      const label = m[8];
      const target = m[9];
      const isImage = m[7].startsWith('!');
      // Only http(s) links, only in block mode; everything else -- an
      // image, a javascript: URL, a link inside a question -- is its label.
      if (!isImage && blocks && /^https?:\/\//i.test(target)) {
        out.push(<a href={target} rel="noopener noreferrer" target="_blank">{label}</a>);
      } else {
        out.push(label);
      }
    }
    last = m.index + m[0].length;
  }
  if (last < text.length) {
    out.push(text.slice(last));
  }
  return out;
}

/**
 * An answer choice or other short plain text: itself when it has no math
 * (so nothing changes for the thousands of choices without any), else a
 * `rich-text` in inline mode, which loads the math converter and redraws.
 */
export function textWithMath(text: string): VNode | string {
  return hasMath(text) ? <rich-text inline text={text}></rich-text> : text;
}

/**
 * The accessible name for a control whose visible label is a choice with
 * math in it. The formula sits in rich-text's shadow root, where a label's
 * name computation cannot reach, so the control names itself in words.
 */
export function mathLabel(text: string): string | undefined {
  return hasMath(text) ? speakMathIn(text) : undefined;
}

/**
 * A formatted answer or response on a review page: drawn as math for an
 * `expression` question (services/question-format gives it as \( latex \)),
 * left as the plain text it is for every other type, so a student's typed
 * short answer is never read as LaTeX.
 */
export function answerView(type: string, text: string): VNode | string {
  return type === 'expression' || type === 'proof_order' || type === 'proof_table' ? textWithMath(text) : text;
}
