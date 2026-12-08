import { newSpecPage } from '@stencil/core/testing';
import { h } from '@stencil/core';
import { ReadAloudButton } from './read-aloud-button';
import { stopSpeaking } from '../../services/read-aloud';

class FakeUtterance {
  onend: (() => void) | null = null;
  onerror: (() => void) | null = null;
  constructor(public text: string) {}
}

describe('read-aloud-button', () => {
  afterEach(() => {
    stopSpeaking();
    delete (window as any).speechSynthesis;
    delete (window as any).SpeechSynthesisUtterance;
  });

  it('draws nothing where the browser cannot speak', async () => {
    const page = await newSpecPage({ components: [ReadAloudButton], template: () => <read-aloud-button text="Hello"></read-aloud-button> });
    expect(page.root.shadowRoot.querySelector('button')).toBeNull();
  });

  it('speaks on click and turns into Stop', async () => {
    const spoken: FakeUtterance[] = [];
    const page = await newSpecPage({ components: [ReadAloudButton], template: () => <read-aloud-button text="6 ×" label="Read question 1 aloud"></read-aloud-button> });
    // The spec page has its own window: give it a speech engine, then re-render.
    for (const w of [window as any, page.win as any, global as any]) {
      w.speechSynthesis = { speak: (u: FakeUtterance) => spoken.push(u), cancel: jest.fn() };
      w.SpeechSynthesisUtterance = FakeUtterance;
    }
    page.root.text = '6 × 4';
    await page.waitForChanges();
    const button = page.root.shadowRoot.querySelector('button');
    expect(button.getAttribute('aria-label')).toBe('Read question 1 aloud');
    button.click();
    await page.waitForChanges();
    expect(spoken[0].text).toBe('6 times 4.');
    expect(button.getAttribute('aria-label')).toBe('Stop reading');
    expect(button.getAttribute('aria-pressed')).toBe('true');
    spoken[0].onend();
    await page.waitForChanges();
    expect(button.getAttribute('aria-pressed')).toBe('false');
  });
});
