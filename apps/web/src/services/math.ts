/**
 * Math in author text: `\( … \)` inline and `\[ … \]` on its own line,
 * written in LaTeX and drawn as MathML, which browsers lay out natively and
 * screen readers read.
 *
 * Dollar signs are deliberately NOT delimiters: the elementary courses write
 * money as $5, and "$3 and $4" must stay prices.
 *
 * Safety: the LaTeX goes through Temml (MIT) to a MathML *tree*, never an
 * HTML string, and that tree is built into the page with createElementNS
 * through an allowlist of MathML elements and presentational attributes.
 * Links (`\href`), colours, classes and styles are dropped, so a formula can
 * do nothing but draw. Temml is about 170 KB, so it is loaded only on a
 * page that has math (`loadMath`). Until it arrives, and for LaTeX that
 * does not parse, the source shows as code.
 *
 * No module-scope side effects (theme-store's rule): nothing is loaded or
 * touched until a function is called.
 */

export type MathPiece = { kind: 'text'; text: string } | { kind: 'math'; tex: string; display: boolean };

const MATH = /\\\(([\s\S]*?)\\\)|\\\[([\s\S]*?)\\\]/g;

/** Whether `text` holds any `\( … \)` or `\[ … \]` math. */
export function hasMath(text: string | null | undefined): boolean {
  if (!text) return false;
  MATH.lastIndex = 0;
  return MATH.test(text);
}

/** `text` cut into runs of plain text and math. An unclosed `\(` stays text. */
export function splitMath(text: string): MathPiece[] {
  const out: MathPiece[] = [];
  let last = 0;
  MATH.lastIndex = 0;
  let m: RegExpExecArray | null;
  while ((m = MATH.exec(text)) !== null) {
    if (m.index > last) out.push({ kind: 'text', text: text.slice(last, m.index) });
    const display = m[2] !== undefined;
    out.push({ kind: 'math', tex: (display ? m[2] : m[1]).trim(), display });
    last = m.index + m[0].length;
  }
  if (last < text.length) out.push({ kind: 'text', text: text.slice(last) });
  return out;
}

/** Delimiters that open without closing, for the editor and the seed lint: [] when balanced. */
export function unclosedMath(text: string): string[] {
  const problems: string[] = [];
  const rest = (text ?? '').replace(MATH, '');
  if (rest.includes('\\(')) problems.push('A \\( has no matching \\).');
  if (rest.includes('\\)')) problems.push('A \\) has no matching \\(.');
  if (rest.includes('\\[')) problems.push('A \\[ has no matching \\].');
  if (rest.includes('\\]')) problems.push('A \\] has no matching \\[.');
  return problems;
}

// --- loading Temml ----------------------------------------------------------

interface TemmlNode {
  type?: string;
  text?: string;
  attributes?: Record<string, string>;
  children?: TemmlNode[];
}

interface Temml {
  __renderToMathMLTree(tex: string, options: Record<string, unknown>): TemmlNode;
}

let temml: Temml | null = null;
let loading: Promise<void> | null = null;

/** Whether the MathML converter has arrived. */
export function mathReady(): boolean {
  return temml !== null;
}

/** Load the converter once; resolves at once when it is already here. Never rejects. */
export function loadMath(): Promise<void> {
  if (temml) return Promise.resolve();
  if (!loading) {
    loading = import('temml')
      .then((mod: any) => {
        temml = (mod.default ?? mod) as Temml;
      })
      .catch(() => {
        // Offline or blocked: formulas keep showing as their source.
        loading = null;
      });
  }
  return loading;
}

/** For specs: hand the converter in directly. */
export function setMathConverter(converter: Temml | null): void {
  temml = converter;
  loading = null;
}

/** The parsed tree for `tex`, or null while Temml is loading or when the LaTeX does not parse. */
export function mathTree(tex: string, display: boolean): TemmlNode | null {
  if (!temml) return null;
  try {
    return temml.__renderToMathMLTree(tex, {
      displayMode: display,
      throwOnError: true,
      trust: false,
      maxSize: [10, 10],
      maxExpand: 200,
    });
  } catch {
    return null;
  }
}

// --- building MathML --------------------------------------------------------

const MATHML_NS = 'http://www.w3.org/1998/Math/MathML';

/** MathML Core's presentation elements. Anything else is dropped, children and all. */
const ELEMENTS = new Set([
  'math', 'mrow', 'mi', 'mn', 'mo', 'mtext', 'mspace', 'ms', 'mfrac', 'msqrt', 'mroot', 'mstyle', 'merror',
  'mpadded', 'mphantom', 'msub', 'msup', 'msubsup', 'munder', 'mover', 'munderover', 'mmultiscripts',
  'mprescripts', 'none', 'mtable', 'mtr', 'mtd', 'menclose', 'semantics', 'annotation',
]);

/** Attributes that only change layout. No href, style, class, id or event handler can pass. */
const ATTRIBUTES = new Set([
  'display', 'displaystyle', 'scriptlevel', 'mathvariant', 'mathsize', 'dir',
  'stretchy', 'fence', 'separator', 'lspace', 'rspace', 'minsize', 'maxsize', 'symmetric', 'largeop',
  'movablelimits', 'accent', 'accentunder', 'form', 'linethickness', 'width', 'height', 'depth', 'voffset',
  'columnalign', 'rowalign', 'columnspacing', 'rowspacing', 'columnlines', 'rowlines', 'frame', 'framespacing',
  'equalrows', 'equalcolumns', 'notation', 'encoding',
]);

/**
 * Fill `host` with the formula's MathML. Called from a ref, so the vdom never
 * owns these nodes; `data-tex` makes a repeat call with the same formula free.
 */
export function drawMath(host: HTMLElement | null | undefined, tex: string, display: boolean): void {
  if (!host) return;
  const key = `${display ? 'D' : 'I'}${tex}`;
  const tree = mathTree(tex, display);
  const state = tree ? `math:${key}` : `source:${key}`;
  if (host.getAttribute('data-tex') === state) return;
  const doc = host.ownerDocument;
  const built = tree ? build(doc, tree) : null;
  while (host.firstChild) host.removeChild(host.firstChild);
  if (built) {
    host.appendChild(built);
    host.classList.remove('math-source');
  } else {
    // Loading, or LaTeX that does not parse: the source itself, styled as code.
    host.appendChild(doc.createTextNode(tex));
    host.classList.add('math-source');
  }
  host.setAttribute('data-tex', state);
}

function build(doc: Document, node: TemmlNode): Node | null {
  if (typeof node.text === 'string' && !node.type) {
    return doc.createTextNode(node.text);
  }
  const children = (node.children ?? []).map((c) => build(doc, c)).filter((c): c is Node => c !== null);
  if (!node.type) {
    // Temml's document fragment: its children stand in its place.
    const fragment = doc.createDocumentFragment();
    children.forEach((c) => fragment.appendChild(c));
    return fragment;
  }
  if (!ELEMENTS.has(node.type)) return null;
  const el = doc.createElementNS(MATHML_NS, node.type);
  for (const [name, value] of Object.entries(node.attributes ?? {})) {
    if (ATTRIBUTES.has(name) && typeof value === 'string' && value.length <= 64) {
      el.setAttribute(name, value);
    }
  }
  children.forEach((c) => el.appendChild(c));
  return el;
}

// --- speaking ---------------------------------------------------------------

const SPOKEN_OPERATORS: Record<string, string> = {
  '+': ' plus ', '−': ' minus ', '-': ' minus ', '×': ' times ', '⋅': ' times ', '·': ' times ', '÷': ' divided by ',
  '=': ' equals ', '≠': ' is not equal to ', '<': ' is less than ', '>': ' is greater than ',
  '≤': ' is less than or equal to ', '≥': ' is greater than or equal to ', '±': ' plus or minus ',
  '≈': ' is about ', '∠': ' angle ', '△': ' triangle ', '≅': ' is congruent to ', '∼': ' is similar to ',
  '∥': ' is parallel to ', '⊥': ' is perpendicular to ', '°': ' degrees ', '∞': ' infinity ', '→': ' approaches ',
  '∈': ' is in ', '∪': ' union ', '∩': ' intersect ', '(': ' (', ')': ') ', ',': ', ', '|': ' absolute value ',
};

const SPOKEN_LETTERS: Record<string, string> = {
  'π': 'pi', 'θ': 'theta', 'α': 'alpha', 'β': 'beta', 'γ': 'gamma', 'δ': 'delta', 'Δ': 'delta', 'λ': 'lambda',
  'μ': 'mu', 'σ': 'sigma', 'Σ': 'sum', 'ϕ': 'phi', 'φ': 'phi', 'ω': 'omega', 'Ω': 'omega', '∫': 'the integral of',
};

/**
 * A formula as words for read-aloud: "x squared plus 1, over the square root
 * of 3". Plain, not MathSpeak, because it is read to children by the
 * browser's own voice; screen readers read the MathML itself.
 */
export function speakMath(tex: string): string {
  const tree = mathTree(tex, false);
  const words = tree ? say(tree) : fallbackSpeech(tex);
  return words.replace(/\s+/g, ' ').replace(/\s+([,)])/g, '$1').replace(/\(\s+/g, '(').trim();
}

function say(node: TemmlNode): string {
  if (typeof node.text === 'string' && !node.type) {
    return [...node.text].map((ch) => SPOKEN_OPERATORS[ch] ?? (SPOKEN_LETTERS[ch] ? ` ${SPOKEN_LETTERS[ch]} ` : ch)).join('');
  }
  const kids = node.children ?? [];
  const part = (i: number) => (kids[i] ? say(kids[i]) : '');
  switch (node.type) {
    case 'mfrac':
      return ` ${part(0)}, over ${part(1)}, `;
    case 'msqrt':
      return ` the square root of ${kids.map(say).join('')}, `;
    case 'mroot':
      return ` the root ${part(1)} of ${part(0)}, `;
    case 'msup': {
      const power = part(1).trim();
      if (power === '2') return `${part(0)} squared `;
      if (power === '3') return `${part(0)} cubed `;
      if (power === '∘' || power === '°' || power === 'degrees') return `${part(0)} degrees `;
      if (power === 'prime' || power === '′') return `${part(0)} prime `;
      return `${part(0)} to the power ${power}, `;
    }
    case 'msub':
      return `${part(0)} sub ${part(1)} `;
    case 'msubsup':
      return `${part(0)} sub ${part(1)} to the power ${part(2)}, `;
    case 'mover': {
      const accent = part(1).trim();
      if (accent === '¯' || accent === '‾' || accent === '―') return ` segment ${part(0)} `;
      if (accent === '→' || accent === '⃗') return ` vector ${part(0)} `;
      if (accent === '↔') return ` line ${part(0)} `;
      return `${part(0)} ${accent} `;
    }
    case 'mi': {
      const text = kids.map(say).join('').trim();
      // A run of letters in an <mi> is a function name (sin, log) or a single variable.
      return ` ${text} `;
    }
    case 'semantics':
      return part(0);
    case 'annotation':
      return '';
    default:
      return kids.map(say).join('');
  }
}

/** When Temml is not here: the source with its commands spelled as words, good enough to hear. */
function fallbackSpeech(tex: string): string {
  return tex
    .replace(/\\frac\{([^{}]*)\}\{([^{}]*)\}/g, ' $1 over $2 ')
    .replace(/\\sqrt\{([^{}]*)\}/g, ' the square root of $1 ')
    .replace(/\^2\b/g, ' squared ')
    .replace(/\^\{?([^{}\s]+)\}?/g, ' to the power $1 ')
    .replace(/\\(le|leq)\b/g, ' is less than or equal to ')
    .replace(/\\(ge|geq)\b/g, ' is greater than or equal to ')
    .replace(/\\(times|cdot)\b/g, ' times ')
    .replace(/\\div\b/g, ' divided by ')
    .replace(/\\pi\b/g, ' pi ')
    .replace(/\\theta\b/g, ' theta ')
    .replace(/\\[a-zA-Z]+/g, ' ')
    .replace(/[{}]/g, ' ')
    .replace(/\+/g, ' plus ')
    .replace(/=/g, ' equals ');
}

/** Author text with each formula replaced by its spoken words, for read-aloud. */
export function speakMathIn(text: string): string {
  if (!hasMath(text)) return text;
  return splitMath(text)
    .map((p) => (p.kind === 'text' ? p.text : ` ${speakMath(p.tex)} `))
    .join('')
    .replace(/[ \t]+/g, ' ')
    .replace(/ ([.,;:!?])/g, '$1')
    .trim();
}
