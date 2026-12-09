import { Component, h, Prop, State } from '@stencil/core';
import { ApiError } from '@24hc/api-client';
import { GRADE_LEVELS, MaterialView, SUBJECTS } from '@24hc/shared';
import { standardsSuffix } from '../../services/standards';
import { materialsStore } from '../../services/materials-store';
import { navigate } from '../../services/navigate';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { fileTypeLabel, formatBytes } from '../../services/format';
import { materialMeta, setPageMeta } from '../../services/page-meta';
import { isYoungGrade, readingPrefs, stopSpeaking, subscribeReading } from '../../services/read-aloud';
import { Flashcard, cardKey, isDeckName, isReadableText, parseDeck } from '../../services/flashcards';

/**
 * download_url is signed for 15 minutes from the moment the payload was
 * built. Intercept the click a little before that so a page left open does
 * not hand the browser a URL that 403s on arrival.
 */
const STALE_AFTER_MS = 10 * 60 * 1000;

@Component({ tag: 'page-material', styleUrl: 'page-material.css', shadow: true })
export class PageMaterial {
  @Prop() materialId?: number;

  @State() material: MaterialView | null = null;
  /** Bumped when a reading switch or the speaking state changes, to re-render. */
  @State() readingTick = 0;
  private unsubscribeReading?: () => void;

  connectedCallback() {
    this.unsubscribeReading = subscribeReading(() => this.readingTick++);
  }

  disconnectedCallback() {
    this.unsubscribeReading?.();
    stopSpeaking();
  }

  @State() notFound = false;
  @State() loadError = false;
  @State() busy = false;
  @State() actionError = '';
  /** The text of a small .md/.txt upload, read for inline display; null means download-only. */
  @State() body: string | null = null;
  /**
   * A deck's cards, parsed ONCE when the body arrives. flashcard-deck
   * resets to card 1 whenever it is handed a new `cards` array, so parsing
   * in render() sent a student back to the start on every re-render of this
   * page (an action error, `busy`, a refreshed download link).
   */
  @State() cards: Flashcard[] | null = null;
  @State() reading = false;

  /**
   * When the current payload arrived. A plain field, not @State: it drives
   * no rendering, and specs set it directly to age the payload (fake timers
   * cannot be enabled before mount, and waitForChanges needs real ones).
   */
  fetchedAt = 0;

  async componentWillLoad() {
    // No authStore.load() here: every branch on this page reads a payload
    // field (is_author, shared_with_me), never the viewer's role.
    await this.load();
  }

  private async load() {
    if (!this.materialId) {
      this.notFound = true;
      return;
    }
    try {
      this.material = await materialsStore.getMaterial(this.materialId);
      setPageMeta(materialMeta(this.material));
      this.fetchedAt = Date.now();
      // Not awaited: the page renders its header and download link now and
      // the reader fills in when the body arrives.
      void this.read(this.material);
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.loadError = true;
      }
    }
  }

  /**
   * Pull the body of a small markdown/text upload through its signed URL so
   * it can be read on the page. The response is Content-Disposition:
   * attachment, which fetch() does not care about. credentials: 'omit' --
   * the signature is the credential, and a cookie-less request is what the
   * CORS allowlist is configured for. Any failure (CORS, 403 on an expired
   * link, a network error) leaves `body` null and the page download-only.
   */
  private async read(material: MaterialView) {
    if (!isReadableText(material)) {
      return;
    }
    this.reading = true;
    try {
      const res = await fetch(material.download_url, { credentials: 'omit' });
      if (res.ok) {
        const text = await res.text();
        if (isDeckName(material.original_name)) {
          this.cards = parseDeck(text).cards;
        } else {
          this.body = text;
        }
      }
    } catch {
      this.body = null;
    } finally {
      this.reading = false;
    }
  }

  private renderReader(m: MaterialView) {
    if (this.reading) {
      return <p class="meta" data-testid="reading">Loading…</p>;
    }
    const young = isYoungGrade(m.grade_level);
    const reading = readingPrefs(young);
    if (this.cards !== null) {
      return (
        <section class={{ reader: true, 'big-view': reading.bigView }} aria-label="Flashcards">
          <reading-tools young={young}></reading-tools>
          <flashcard-deck cards={this.cards} speak={reading.readAloud} known={this.material.progress ? this.material.progress.known_cards : null} onKnownChange={(e) => this.saveKnown(e.detail)}></flashcard-deck>
        </section>
      );
    }
    if (this.body === null) {
      return null;
    }
    return (
      <article class={{ reader: true, 'big-view': reading.bigView }}>
        <reading-tools young={young}></reading-tools>
        {reading.readAloud && <p><read-aloud-button text={this.body} label="Read this page aloud"></read-aloud-button></p>}
        <rich-text blocks text={this.body}></rich-text>
      </article>
    );
  }

  /**
   * Inside the freshness window this does nothing and the browser follows
   * the href. Past it, re-fetch (visibility may have changed too) and send
   * the browser to the new URL by assigning window.location.href -- never
   * navigate(), which would push the API host's URL onto the SPA history and
   * resolve to the home page.
   */
  async download(event: MouseEvent) {
    if (Date.now() - this.fetchedAt <= STALE_AFTER_MS) {
      return;
    }
    event.preventDefault();
    this.actionError = '';
    try {
      const fresh = await materialsStore.getMaterial(this.material.id);
      this.material = fresh;
      this.fetchedAt = Date.now();
      window.location.href = fresh.download_url;
    } catch (e) {
      if (e instanceof ApiError && e.status === 404) {
        // Unpublished, unshared, disconnected or deleted since the load.
        this.material = null;
        this.notFound = true;
      } else if (!recoverFromExpiredSession(e)) {
        this.actionError = 'That download link expired and we could not refresh it.';
      }
    }
  }

  private async run(action: () => Promise<void>) {
    this.busy = true;
    this.actionError = '';
    try {
      await action();
    } catch (e) {
      if (!recoverFromExpiredSession(e)) {
        this.actionError = e instanceof ApiError ? e.message : 'Something went wrong.';
      }
    } finally {
      this.busy = false;
    }
  }

  private togglePublish = () => this.run(async () => {
    const updated = this.material.visibility === 'public'
      ? await materialsStore.unpublishMaterial(this.material.id)
      : await materialsStore.publishMaterial(this.material.id);
    // Every single-material write returns the whole MaterialView, including
    // a fresh download_url, so this spread cannot drop the link.
    this.material = { ...this.material, ...updated };
    this.fetchedAt = Date.now();
  });

  private remove = () => {
    // Ask BEFORE run(): entering run() flips `busy` (disabling every button)
    // for a dialog the teacher may still cancel. And it has to be
    // `window.confirm`, not the bare global -- newSpecPage resets the mock
    // window, so a spec can only stub the property after mount.
    if (!window.confirm('Delete this material? Everyone it is shared with loses access and the file is removed. This cannot be undone.')) {
      return;
    }
    return this.run(async () => {
      await materialsStore.deleteMaterial(this.material.id);
      navigate('/materials');
    });
  };

  /**
   * Saves the deck's known cards. The page's copy updates first, so the
   * deck counts the mark at once; a failed save puts the server's back.
   * Knowing every card marks the deck done, once.
   */
  private async saveKnown(known: string[]) {
    const before = this.material.progress;
    this.material = { ...this.material, progress: { ...before, known_cards: known } };
    try {
      let progress = await materialsStore.setKnownCards(this.material.id, known);
      if (!progress.done_at && this.cards && this.cards.length > 0 && known.length >= new Set(this.cards.map(cardKey)).size) {
        progress = await materialsStore.markMaterialDone(this.material.id, true);
      }
      this.material = { ...this.material, progress };
    } catch (e) {
      this.material = { ...this.material, progress: before };
      if (!recoverFromExpiredSession(e)) {
        this.actionError = 'We could not save that card. Please try again.';
      }
    }
  }

  /** The viewer's own "done" mark (study progress); only they see it. */
  private toggleDone = () => this.run(async () => {
    const progress = await materialsStore.markMaterialDone(this.material.id, !this.material.progress?.done_at);
    this.material = { ...this.material, progress };
  });

  private link(path: string, text: string) {
    return <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{text}</a>;
  }

  private label(list: { value: string; label: string }[], value: string) {
    return list.find((o) => o.value === value)?.label ?? value;
  }

  render() {
    if (this.notFound) {
      return <section><h1>Material not found</h1><p>This material does not exist or is not available to you.</p></section>;
    }
    if (this.loadError) {
      return <section><h1>Material</h1><p>We could not load this material. Please try again.</p></section>;
    }
    if (!this.material) {
      return <section><p>Loading…</p></section>;
    }
    const m = this.material;
    return (
      <section>
        <header>
          <h1>{m.title}</h1>
          <p class="meta">
            {this.label(SUBJECTS, m.subject)} · {this.label(GRADE_LEVELS, m.grade_level)}{standardsSuffix(m.standards)} · {fileTypeLabel(m.original_name)} · {formatBytes(m.size_bytes)} · by {this.link(`/teachers/${m.author.id}`, m.author.name)}
            {m.visibility === 'public' ? ' · Public' : ' · Private'}
          </p>
          {m.description && <p>{m.description}</p>}
          {!m.is_author && m.shared_with_me && <p class="meta">Shared with you</p>}
        </header>

        {this.actionError && <p class="error">{this.actionError}</p>}

        <div class="actions">
          <a class="btn" data-testid="download" href={m.download_url} onClick={(e) => this.download(e)}>
            Download {m.original_name}
          </a>
          {m.is_author && [
            this.link(`/materials/${m.id}/edit`, 'Edit'),
            this.link(`/materials/${m.id}/share`, 'Share'),
            <button type="button" class="btn" disabled={this.busy} onClick={this.togglePublish}>
              {m.visibility === 'public' ? 'Unpublish' : 'Publish to library'}
            </button>,
            <button type="button" class="btn" disabled={this.busy} onClick={this.remove}>Delete</button>,
          ]}
        </div>

        {this.renderReader(m)}

        {m.progress && (
          <div class="actions">
            <button type="button" class="btn" aria-pressed={m.progress.done_at ? 'true' : 'false'} disabled={this.busy} onClick={this.toggleDone}>
              {m.progress.done_at ? '✓ Done' : 'Mark as done'}
            </button>
            <span class="meta">{m.progress.done_at ? 'Counted in your course progress. Press again to undo.' : 'Counts toward your progress in every course that holds it.'}</span>
          </div>
        )}

        {this.link('/materials', 'Back to materials')}
        <comment-thread targetType="material" targetId={m.id}></comment-thread>
      </section>
    );
  }
}
