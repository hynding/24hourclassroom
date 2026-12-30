import { Component, h, State } from '@stencil/core';
import { ApiError } from '@24hc/api-client';
import { authStore } from '../../services/auth-store';
import { navigate } from '../../services/navigate';

/**
 * Where Google sends the browser back to when the API is the one rebuilt on camis (its google
 * provider's front-end callback is `<site>/auth/google/return`): camis adds `access_token`, or
 * `error` when the round trip failed. The old API redirected to the right page itself, so the
 * same pages and `/login?error=` messages follow from here.
 */
@Component({ tag: 'page-oauth-return', styleUrl: 'page-oauth-return.css', shadow: true })
export class PageOauthReturn {
  @State() failed = false;

  async componentDidLoad() {
    const params = new URLSearchParams(window.location.search);
    const accessToken = params.get('access_token');
    // Keep the token out of the history: Back must not offer it again.
    history.replaceState({}, '', window.location.pathname);
    if (params.get('error') !== null || accessToken === null || accessToken === '') {
      navigate('/login?error=oauth');
      return;
    }
    try {
      const answer = await authStore.finishProviderSignIn('google', accessToken);
      navigate(answer === 'finish-sign-up' ? '/register/role' : '/');
    } catch (e) {
      const blocked = e instanceof ApiError && /blocked/i.test(e.message);
      navigate(blocked ? '/login?error=deactivated' : '/login?error=oauth');
    }
  }

  render() {
    return (
      <section>
        <h1>Signing you in…</h1>
        <p role="status">One moment while we finish signing you in with Google.</p>
      </section>
    );
  }
}
