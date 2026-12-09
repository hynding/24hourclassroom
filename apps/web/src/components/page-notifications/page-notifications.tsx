import { Component, h, State } from '@stencil/core';
import { roleLabel } from '@24hc/shared';
import type { AppNotification } from '@24hc/shared';
import { profileStore } from '../../services/profile-store';
import { recoverFromExpiredSession } from '../../services/session-recovery';
import { navigate } from '../../services/navigate';

@Component({ tag: 'page-notifications', styleUrl: 'page-notifications.css', shadow: true })
export class PageNotifications {
  @State() notifications: AppNotification[] = [];
  @State() loaded = false;
  @State() error = false;
  @State() page = 1;
  @State() lastPage = 1;

  async componentWillLoad() {
    await this.load();
  }

  private async load() {
    // Clear any previous failure so a retry that succeeds doesn't leave a
    // stale error message on screen.
    this.error = false;
    try {
      const result = await profileStore.notifications(this.page > 1 ? this.page : undefined);
      this.notifications = result.data;
      this.lastPage = result.meta.last_page;
      this.loaded = true;
      // Opening the page is what clears the badge -- mark everything read
      // now that the list has actually loaded.
      await profileStore.markRead();
      // app-header is mounted once, persistently, outside the route switch,
      // so navigating here never re-fires its auth subscription and its
      // local `unread` copy would otherwise go stale. Announce the read so
      // it can refetch.
      window.dispatchEvent(new CustomEvent('notifications:read'));
    } catch (e) {
      if (recoverFromExpiredSession(e)) {
        return;
      }
      // Never fall through to the empty state -- "nothing new" would be a
      // confident, wrong answer to a request that simply failed.
      this.error = true;
    }
  }

  async nextPage() {
    if (this.page >= this.lastPage) {
      return;
    }
    this.page += 1;
    await this.load();
  }

  async previousPage() {
    if (this.page <= 1) {
      return;
    }
    this.page -= 1;
    await this.load();
  }

  /** Where a comment lives: a question's discussion is on its test page. */
  private commentPath(data: AppNotification['data']): string | null {
    switch (data.target_type) {
      case 'test':
      case 'question':
        return data.test_id ? `/tests/${data.test_id}` : null;
      case 'material':
        return `/materials/${data.target_id}`;
      case 'course':
        return `/courses/${data.target_id}`;
      default:
        return null;
    }
  }

  private describe(notification: AppNotification) {
    const { type, data } = notification;
    if (type.endsWith('TestAssigned')) {
      return (
        <a href={`/tests/${data.test_id}`} onClick={(e) => { e.preventDefault(); navigate(`/tests/${data.test_id}`); }}>
          {data.user?.name ?? 'A teacher'} assigned you "{data.test_title}"
        </a>
      );
    }
    if (type.endsWith('CourseAssigned')) {
      const count = data.test_count ?? 0;
      return (
        <a href="/" onClick={(e) => { e.preventDefault(); navigate('/'); }}>
          {data.user?.name ?? 'A teacher'} assigned {data.classroom_name ?? 'your class'} "{data.course_title}" ({count} test{count === 1 ? '' : 's'})
        </a>
      );
    }
    if (type.endsWith('ClassJoined')) {
      const path = `/classes/${data.classroom_id}`;
      return (
        <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>
          {data.user?.name ?? 'A student'} joined {data.classroom_name ?? 'your class'}
        </a>
      );
    }
    if (type.endsWith('AttemptSubmitted')) {
      return (
        <a href={`/tests/${data.test_id}/results`} onClick={(e) => { e.preventDefault(); navigate(`/tests/${data.test_id}/results`); }}>
          {data.user?.name ?? 'A student'} submitted "{data.test_title}"
          {data.ungraded_count ? ` (${data.ungraded_count} to grade)` : ''}
        </a>
      );
    }
    if (type.endsWith('MaterialShared')) {
      return (
        <a href={`/materials/${data.material_id}`} onClick={(e) => { e.preventDefault(); navigate(`/materials/${data.material_id}`); }}>
          {data.user?.name ?? 'A teacher'} shared "{data.material_title}" with you
        </a>
      );
    }
    // Both connection notices point at Connections, where a request is
    // accepted or declined. Without the words and the link, a request read
    // as a bare name with nowhere to go.
    if (type.endsWith('ConnectionRequested')) {
      return (
        <a href="/connections" onClick={(e) => { e.preventDefault(); navigate('/connections'); }}>
          {data.user?.name ?? 'Someone'} wants to connect with you
        </a>
      );
    }
    if (type.endsWith('ConnectionAccepted')) {
      return (
        <a href="/connections" onClick={(e) => { e.preventDefault(); navigate('/connections'); }}>
          {data.user?.name ?? 'Someone'} accepted your connection request
        </a>
      );
    }
    if (type.endsWith('CommentPosted')) {
      const path = this.commentPath(data);
      const who = data.user?.name ?? `A ${roleLabel(data.commenter_role).toLowerCase()}`;
      const where = data.target_type === 'question' ? `a question in "${data.target_title}"` : `"${data.target_title}"`;
      const what = data.is_reply ? `replied to your comment on ${where}` : `commented on ${where}`;
      return path
        ? <a href={path} onClick={(e) => { e.preventDefault(); navigate(path); }}>{who} {what}</a>
        : `${who} ${what}`;
    }
    if (type.endsWith('Moderated')) {
      return data.message ?? data.user?.name;
    }
    return data.user?.name;
  }

  render() {
    if (this.error) {
      return (
        <section>
          <h1>Notifications</h1>
          <p class="error">We could not load your notifications.</p>
          <button type="button" class="btn" onClick={() => this.load()}>Retry</button>
        </section>
      );
    }

    if (!this.loaded) {
      return (
        <section>
          <h1>Notifications</h1>
          <p>Loading…</p>
        </section>
      );
    }

    return (
      <section>
        <h1>Notifications</h1>

        {this.notifications.length === 0 ? (
          <p>Nothing new.</p>
        ) : (
          <ul>
            {this.notifications.map((notification) => (
              <li key={notification.id}>{this.describe(notification)}</li>
            ))}
          </ul>
        )}

        {this.lastPage > 1 && (
          <nav aria-label="Notification pages">
            <button type="button" class="btn" disabled={this.page <= 1} onClick={() => this.previousPage()}>
              Previous
            </button>
            <span>
              Page {this.page} of {this.lastPage}
            </span>
            <button type="button" class="btn" disabled={this.page >= this.lastPage} onClick={() => this.nextPage()}>
              Next
            </button>
          </nav>
        )}
      </section>
    );
  }
}
