import { Component, h, Listen, State } from '@stencil/core';
import { LOOK_BANDS, LOOKS, PALETTES } from '@24hc/shared';
import type { Palette, User } from '@24hc/shared';
import { authStore } from '../../services/auth-store';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { siteStore } from '../../services/site-store';
import { currentLook, lookLayers, setLooks } from '../../services/theme-store';

/**
 * Anyone picks their own look here. Choosing one repaints the whole page
 * at once, so the page itself is the preview. A signed-in person's pick is
 * saved to their account; a guest's stays in this browser.
 */
@Component({ tag: 'page-appearance', styleUrl: 'page-appearance.css', shadow: true })
export class PageAppearance {
  @State() user: User | null = authStore.currentUser;
  @State() own: Palette | null = lookLayers().own;
  @State() status: { kind: 'ok' | 'error'; text: string } | null = null;
  @State() saving = false;

  private unsubscribe: () => void = () => undefined;

  async componentWillLoad() {
    this.unsubscribe = authStore.subscribe((user) => {
      this.user = user;
      this.own = lookLayers().own;
    });
    this.user = await authStore.load().catch(() => null);
    this.own = lookLayers().own;
  }

  disconnectedCallback() {
    this.unsubscribe();
  }

  @Listen('look:changed', { target: 'window' })
  onLookChanged() {
    this.own = lookLayers().own;
  }

  private async choose(look: Palette | null) {
    const before = this.own;
    this.own = look;
    this.status = null;
    setLooks({ own: look });
    if (!this.user) {
      this.status = { kind: 'ok', text: 'Saved in this browser.' };
      return;
    }
    this.saving = true;
    try {
      await authStore.saveLook(look);
      this.status = { kind: 'ok', text: 'Saved to your account.' };
    } catch (e) {
      setLooks({ own: before });
      this.own = before;
      if (!recoverFromExpiredSession(e)) {
        this.status = { kind: 'error', text: 'Your look could not be saved. Please try again.' };
      }
    } finally {
      this.saving = false;
    }
  }

  /** Why the look on screen is not the site's while they have none of their own. */
  private chosenForYou(source: string): string {
    const assigned = this.user?.assigned_look;
    if (source === 'assigned' && assigned) {
      const who = assigned.from === 'guardian' ? assigned.name : `your class ${assigned.name}`;
      return `You are seeing a look chosen for you by ${who}. Picking your own replaces it, for you only.`;
    }
    if (source === 'page') {
      return "This page shows its course's look. Picking your own look replaces it everywhere.";
    }
    if (source === 'visitor') {
      return 'This look goes with the grade you picked on the home page. Picking your own replaces it.';
    }
    return 'You are seeing a look chosen for you. Picking your own replaces it, for you only.';
  }

  private siteLookLabel(): string {
    const palette = siteStore.config.theme.palette;
    return PALETTES.find((p) => p.value === palette)?.label ?? 'Noon';
  }

  private option(value: Palette | null, label: string, description: string) {
    const id = `look-${value ?? 'site'}`;
    return (
      <li class={{ option: true, chosen: this.own === value }}>
        <input
          type="radio"
          id={id}
          name="look"
          value={value ?? ''}
          checked={this.own === value}
          disabled={this.saving}
          onChange={() => this.choose(value)}
        />
        <label htmlFor={id}>
          <span class="name">{label}</span>
          <span class="description">{description}</span>
        </label>
      </li>
    );
  }

  render() {
    const { source } = currentLook();
    return (
      <section>
        <h1>Appearance</h1>
        <p class="lede">
          Pick a look for the site. It changes only what you see,{' '}
          {this.user ? 'on every device where you sign in.' : 'in this browser.'} Read aloud and big buttons
          work the same in every look.
        </p>
        {this.own === null && source !== 'site' && <p class="notice">{this.chosenForYou(source)}</p>}
        <form onSubmit={(e) => e.preventDefault()}>
          <fieldset>
            <legend>Default</legend>
            <ul class="options">
              {this.option(null, "The site's look", `Follow the site, now ${this.siteLookLabel()}.`)}
            </ul>
          </fieldset>
          {LOOK_BANDS.map((band) => (
            <fieldset>
              <legend>{band.label}</legend>
              <ul class="options">
                {LOOKS.filter((l) => l.band === band.value).map((l) => this.option(l.value, l.label, l.description))}
              </ul>
            </fieldset>
          ))}
        </form>
        <p class={this.status?.kind === 'error' ? 'error' : 'success'} role="status">
          {this.status?.text ?? ''}
        </p>
      </section>
    );
  }
}
