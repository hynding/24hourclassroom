/**
 * MathLive (MIT): the `<math-field>` web component with its on-screen math
 * keyboard, for answers students write as math. It is large (~800 KB), so
 * it loads only when a page draws a `math-input`, as its own chunk.
 *
 * Its fonts are copied to /assets/mathlive/fonts by stencil.config.ts. Key
 * sounds are off (a classroom of clicking keyboards), and the menu that
 * offers colours and text styles is removed: neither means anything in an
 * answer.
 *
 * No module-scope side effects: nothing loads until loadMathKeyboard().
 */
let loading: Promise<boolean> | null = null;
let ready = false;

export function mathKeyboardReady(): boolean {
  return ready;
}

/** Load and configure MathLive once. Resolves false (and the caller keeps a text box) when it cannot load. */
export function loadMathKeyboard(): Promise<boolean> {
  if (ready) return Promise.resolve(true);
  if (!loading) {
    loading = import('mathlive')
      .then((mod: any) => {
        const Field = mod.MathfieldElement;
        Field.fontsDirectory = '/assets/mathlive/fonts';
        Field.soundsDirectory = null;
        Field.keypressSound = null;
        Field.plonkSound = null;
        ready = true;
        return true;
      })
      .catch(() => {
        loading = null;
        return false;
      });
  }
  return loading;
}

/** For specs: pretend the keyboard is (or is not) here. */
export function setMathKeyboardReady(on: boolean): void {
  ready = on;
  loading = on ? Promise.resolve(true) : null;
}
