import {
  READING_PREFS_KEY,
  canSpeak,
  isYoungGrade,
  questionSpeech,
  readingPrefs,
  setReadingPref,
  speak,
  speakingId,
  speechChunks,
  speechText,
  stopSpeaking,
  subscribeReading,
  toggleSpeaking,
} from './read-aloud';

class FakeUtterance {
  lang = '';
  rate = 1;
  onend: (() => void) | null = null;
  onerror: (() => void) | null = null;
  constructor(public text: string) {}
}

function installSpeech() {
  const spoken: FakeUtterance[] = [];
  const synth = { speak: jest.fn((u: FakeUtterance) => spoken.push(u)), cancel: jest.fn() };
  (window as any).speechSynthesis = synth;
  (window as any).SpeechSynthesisUtterance = FakeUtterance;
  (global as any).SpeechSynthesisUtterance = FakeUtterance;
  return { spoken, synth };
}

function removeSpeech() {
  delete (window as any).speechSynthesis;
  delete (window as any).SpeechSynthesisUtterance;
  delete (global as any).SpeechSynthesisUtterance;
}

describe('read-aloud', () => {
  beforeEach(() => {
    window.localStorage.clear();
    removeSpeech();
  });

  afterAll(removeSpeech);

  it('treats only K–2 grades as young', () => {
    expect(['kindergarten', 'grade-1', 'grade-2', 'k-2'].every((g) => isYoungGrade(g as any))).toBe(true);
    expect(['grade-3', '3-5', '9-12', 'higher-ed'].some((g) => isYoungGrade(g as any))).toBe(false);
    expect(isYoungGrade(null)).toBe(false);
  });

  it('turns both switches on for young content by default, and remembers an explicit choice', () => {
    installSpeech();
    expect(readingPrefs(true)).toEqual({ readAloud: true, bigView: true });
    expect(readingPrefs(false)).toEqual({ readAloud: false, bigView: false });
    setReadingPref('bigView', false);
    expect(readingPrefs(true)).toEqual({ readAloud: true, bigView: false });
    setReadingPref('readAloud', true);
    expect(readingPrefs(false)).toEqual({ readAloud: true, bigView: false });
    expect(JSON.parse(window.localStorage.getItem(READING_PREFS_KEY))).toEqual({ bigView: false, readAloud: true });
  });

  it('never offers read-aloud in a browser that cannot speak', () => {
    expect(canSpeak()).toBe(false);
    expect(readingPrefs(true).readAloud).toBe(false);
    expect(readingPrefs(true).bigView).toBe(true);
  });

  it('ignores a corrupt stored value', () => {
    window.localStorage.setItem(READING_PREFS_KEY, '{nope');
    expect(readingPrefs(false).bigView).toBe(false);
    window.localStorage.setItem(READING_PREFS_KEY, '{"bigView":"yes"}');
    expect(readingPrefs(true).bigView).toBe(true);
  });

  it('turns author markdown into words to speak', () => {
    expect(speechText('What is **6 × 4**?')).toBe('What is 6 times 4?');
    expect(speechText('12 ÷ 3 = ____')).toBe('12 divided by 3 equals blank.');
    expect(speechText('| Pet | Votes |\n|---|---|\n| Cat | 5 |')).toBe('Pet, Votes. Cat, 5.');
    expect(speechText('# Week 1\n\n- Count the *dots*\n- See [the guide](https://example.com)')).toBe('Week 1. Count the dots. See the guide.');
    expect(speechText('10 − 3 ≤ 8')).toBe('10 minus 3 is less than or equal to 8.');
  });

  it('cuts long text into sentence-sized pieces', () => {
    const text = Array.from({ length: 20 }, (_, i) => `Sentence number ${i} is here.`).join(' ');
    const pieces = speechChunks(text, 100);
    expect(pieces.length).toBeGreaterThan(3);
    expect(pieces.every((p) => p.length <= 100)).toBe(true);
    expect(pieces.join(' ')).toBe(text);
    const long = speechChunks(`${'word '.repeat(80)}end.`, 60);
    expect(long.every((p) => p.length <= 60)).toBe(true);
  });

  it('reads a question with its choices in the order shown, never the picture', () => {
    const q = { type: 'multiple_choice', prompt: 'How many apples?', options: ['3', '4', '5', '6'], figure: { alt: 'Five apples' } };
    expect(questionSpeech(q, [2, 0, 3, 1])).toBe('How many apples?\nA: 5\nB: 3\nC: 6\nD: 4');
    expect(questionSpeech({ type: 'true_false', prompt: '2 + 2 = 4' })).toBe('2 + 2 = 4\nTrue or false?');
    expect(questionSpeech({ type: 'multi_select', prompt: 'Pick even numbers.', options: ['2', '3'] })).toContain('Choose all that are right.');
    expect(questionSpeech(q)).not.toContain('Five apples');
  });

  it('speaks one thing at a time and tells subscribers', () => {
    const { spoken, synth } = installSpeech();
    const seen: (string | null)[] = [];
    const off = subscribeReading(() => seen.push(speakingId()));
    speak('a', 'First. Second.');
    expect(speakingId()).toBe('a');
    expect(spoken.map((u) => u.text)).toEqual(['First. Second.']);
    speak('b', 'Other.');
    expect(synth.cancel).toHaveBeenCalled();
    expect(speakingId()).toBe('b');
    // The first reading's end no longer counts once another started.
    spoken[0].onend?.();
    expect(speakingId()).toBe('b');
    spoken[1].onend?.();
    expect(speakingId()).toBeNull();
    toggleSpeaking('c', 'Again.');
    toggleSpeaking('c', 'Again.');
    expect(speakingId()).toBeNull();
    expect(seen).toEqual(['a', 'b', null, 'c', null]);
    off();
  });

  it('stops speaking when read-aloud is switched off', () => {
    installSpeech();
    speak('a', 'Hello.');
    setReadingPref('readAloud', false);
    expect(speakingId()).toBeNull();
    stopSpeaking();
  });
});
