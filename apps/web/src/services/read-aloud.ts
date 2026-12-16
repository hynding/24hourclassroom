import type { GradeLevel } from '@24hc/shared';
import { speakMathIn } from './math';

/**
 * Read-aloud through the browser's own speech engine (Web Speech API,
 * `speechSynthesis`). The words are spoken on the device: nothing is sent
 * to us or to any other service, no audio is recorded, and nothing about
 * the listener is stored except two on/off switches in this browser. That
 * is what makes it safe on pages children use as guests.
 *
 * One thing speaks at a time, site-wide: starting a new reading stops the
 * last. Components that show a "Stop" state subscribe() and re-render when
 * the speaking id changes.
 *
 * No module-scope side effects (theme-store's rule): nothing touches
 * window, speechSynthesis or localStorage until a function is called.
 */

/** Per-browser reading switches: `{ readAloud?: boolean, bigView?: boolean }`. Bump the suffix on any change of shape. */
export const READING_PREFS_KEY = '24hc.reading.v1';

/** Grades whose pages turn read-aloud and the big view on by default. */
export const YOUNG_GRADES: readonly GradeLevel[] = ['kindergarten', 'grade-1', 'grade-2', 'k-2'];

export function isYoungGrade(grade: GradeLevel | null | undefined): boolean {
  return !!grade && YOUNG_GRADES.includes(grade);
}

export interface ReadingPrefs {
  /** Speaker buttons beside questions, choices, cards and guides. */
  readAloud: boolean;
  /** Bigger words and touch targets: the simpler view for young children. */
  bigView: boolean;
}

type Stored = Partial<ReadingPrefs>;

function readStored(): Stored {
  try {
    const raw = JSON.parse(window.localStorage?.getItem(READING_PREFS_KEY) ?? 'null');
    if (!raw || typeof raw !== 'object') return {};
    const out: Stored = {};
    if (typeof raw.readAloud === 'boolean') out.readAloud = raw.readAloud;
    if (typeof raw.bigView === 'boolean') out.bigView = raw.bigView;
    return out;
  } catch {
    return {};
  }
}

/**
 * The switches for a page. An explicit choice made in this browser wins;
 * otherwise both are on for K–2 content and off for everything else.
 */
export function readingPrefs(young: boolean): ReadingPrefs {
  const stored = readStored();
  return {
    readAloud: (stored.readAloud ?? young) && canSpeak(),
    bigView: stored.bigView ?? young,
  };
}

export function setReadingPref(key: keyof ReadingPrefs, on: boolean): void {
  try {
    window.localStorage?.setItem(READING_PREFS_KEY, JSON.stringify({ ...readStored(), [key]: on }));
  } catch {
    // Private mode or storage full: the switch still works for this page.
  }
  if (key === 'readAloud' && !on) {
    stopSpeaking();
  }
  notify();
}

/** Whether this browser can speak at all. Without it no speaker button is drawn. */
export function canSpeak(): boolean {
  return typeof window !== 'undefined' && 'speechSynthesis' in window && typeof (window as any).SpeechSynthesisUtterance === 'function';
}

// --- the speaking state -----------------------------------------------------

let speaking: string | null = null;
let run = 0;
const listeners = new Set<() => void>();

function notify() {
  listeners.forEach((fn) => fn());
}

/** Called on every change of what is speaking (and of the switches). Returns the unsubscribe. */
export function subscribeReading(fn: () => void): () => void {
  listeners.add(fn);
  return () => listeners.delete(fn);
}

export function speakingId(): string | null {
  return speaking;
}

/**
 * Speaks `text` (author markdown is fine: see speechText), stopping
 * whatever was speaking. Long text is queued in sentence-sized pieces,
 * because some engines go quiet partway through one long utterance.
 */
export function speak(id: string, text: string): void {
  if (!canSpeak()) return;
  const synth = window.speechSynthesis;
  synth.cancel();
  const pieces = speechChunks(speechText(text));
  if (pieces.length === 0) {
    setSpeaking(null);
    return;
  }
  const mine = ++run;
  const lang = document.documentElement.lang || 'en-US';
  pieces.forEach((piece, i) => {
    const u = new SpeechSynthesisUtterance(piece);
    u.lang = lang;
    u.rate = 0.9;
    if (i === pieces.length - 1) {
      u.onend = () => mine === run && setSpeaking(null);
    }
    u.onerror = () => mine === run && setSpeaking(null);
    synth.speak(u);
  });
  setSpeaking(id);
}

export function stopSpeaking(): void {
  run++;
  if (canSpeak()) {
    window.speechSynthesis.cancel();
  }
  setSpeaking(null);
}

/** Speak, or stop when this same thing is already speaking. */
export function toggleSpeaking(id: string, text: string): void {
  if (speaking === id) {
    stopSpeaking();
  } else {
    speak(id, text);
  }
}

function setSpeaking(id: string | null) {
  if (speaking !== id) {
    speaking = id;
    notify();
  }
}

// --- text -------------------------------------------------------------------

const SYMBOLS: [RegExp, string][] = [
  [/_{3,}/g, ' blank '],
  [/×/g, ' times '],
  [/÷/g, ' divided by '],
  [/−/g, ' minus '],
  [/≠/g, ' is not equal to '],
  [/≤/g, ' is less than or equal to '],
  [/≥/g, ' is greater than or equal to '],
  [/ = /g, ' equals '],
  [/→/g, ': '],
];

/**
 * Author markdown (rich-text's subset) as words to speak: marks and table
 * rules dropped, cells and lines turned into pauses, a fill-in's ____ read
 * as "blank", formulas read as words (services/math), and the math signs a
 * voice might skip or misread spelled out.
 */
export function speechText(markdown: string): string {
  // Formulas first, as words ("x squared"), before any mark is stripped.
  const lines = speakMathIn(markdown ?? '').replace(/\r\n?/g, '\n').split('\n');
  const spoken = lines
    .filter((line) => !/^\s*\|?\s*:?-{3,}/.test(line) && !/^```/.test(line) && !/^(-{3,}|\*{3,})$/.test(line.trim()))
    .map((line) => {
      let t = line
        .replace(/^#{1,3}\s+/, '')
        .replace(/^>\s?/, '')
        .replace(/^[-*]\s+/, '')
        .replace(/!?\[([^\]]*)\]\([^)]*\)/g, '$1')
        .replace(/\*\*|`/g, '')
        .replace(/(^|\s)\*(\S[^*]*)\*/g, '$1$2')
        .replace(/\\\|/g, '\u0000')
        .replace(/^\s*\|/, '')
        .replace(/\|\s*$/, '')
        .replace(/\s*\|\s*/g, ', ')
        .replace(/\u0000/g, '|');
      for (const [pattern, words] of SYMBOLS) {
        t = t.replace(pattern, words);
      }
      t = t.replace(/\s+/g, ' ').trim();
      // A line that ends without punctuation still gets a pause.
      return t && !/[.!?:;,]$/.test(t) ? `${t}.` : t;
    })
    .filter((t) => t !== '');
  return spoken.join(' ');
}

/** Sentence-sized pieces of at most about `max` characters. */
export function speechChunks(text: string, max = 200): string[] {
  const sentences = text.match(/[^.!?]+[.!?]+["')\]]*\s*|[^.!?]+$/g) ?? [];
  const out: string[] = [];
  let current = '';
  for (const raw of sentences) {
    const s = raw.trim();
    if (!s) continue;
    if (current && (current.length + 1 + s.length) > max) {
      out.push(current);
      current = '';
    }
    if (s.length > max) {
      // One very long sentence: split at commas, then at spaces.
      for (const part of s.split(/(?<=,)\s+/)) {
        let rest = part;
        while (rest.length > max) {
          const cut = rest.lastIndexOf(' ', max);
          const at = cut > 0 ? cut : max;
          out.push(rest.slice(0, at).trim());
          rest = rest.slice(at).trim();
        }
        if (current && current.length + 1 + rest.length > max) {
          out.push(current);
          current = rest;
        } else {
          current = current ? `${current} ${rest}` : rest;
        }
      }
      continue;
    }
    current = current ? `${current} ${s}` : s;
  }
  if (current) out.push(current);
  return out;
}

/** The letter list-style: upper-alpha draws beside the option shown at `position`. */
export function choiceLetter(position: number): string {
  return String.fromCharCode(65 + position);
}

/**
 * A question as it is read aloud: the prompt, then each choice with the
 * letter it shows at (the shuffled order, not the authored one). The
 * picture's alt text is left out on purpose: it may state the very counts
 * the child is asked to find, and a screen reader already reads it to
 * anyone who cannot see the picture.
 */
export function questionSpeech(q: { type: string; prompt: string; options?: string[] | null }, order?: number[]): string {
  const parts = [q.prompt];
  if ((q.type === 'multiple_choice' || q.type === 'multi_select') && Array.isArray(q.options)) {
    const shown = order ?? q.options.map((_, i) => i);
    if (q.type === 'multi_select') parts.push('Choose all that are right.');
    shown.forEach((i, position) => parts.push(`${choiceLetter(position)}: ${q.options[i]}`));
  } else if (q.type === 'true_false') {
    parts.push('True or false?');
  }
  return parts.join('\n');
}
