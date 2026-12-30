import { ApiClient, BirthMonthYear, RegisterData, ResetPasswordData } from '@24hc/api-client';
import type { Palette, RegistrationRole, User } from '@24hc/shared';
import { Env } from '@stencil/core';

type Listener = (user: User | null) => void;

export class AuthStore {
  private user: User | null = null;
  private loaded = false;
  private inFlight: Promise<User | null> | null = null;
  private listeners = new Set<Listener>();

  constructor(private readonly client: ApiClient) {}

  get currentUser(): User | null {
    return this.user;
  }

  subscribe(fn: Listener): () => void {
    this.listeners.add(fn);
    return () => this.listeners.delete(fn);
  }

  /**
   * Shares one request between concurrent callers. app-root starts this on
   * connect and pages await it before reading the role, so without the
   * in-flight promise the second caller would fire a second /api/user --
   * and both throttle groups share one per-user bucket.
   */
  async load(): Promise<User | null> {
    if (this.loaded) {
      return this.user;
    }
    if (!this.inFlight) {
      this.inFlight = this.client.currentUser().then(
        (user) => {
          this.user = user;
          this.loaded = true;
          this.inFlight = null;
          this.notify();
          return this.user;
        },
        (err) => {
          // Leave `loaded` false so a later call can retry, but drop the
          // rejected promise -- keeping it would reject every future caller.
          this.inFlight = null;
          throw err;
        },
      );
    }
    return this.inFlight;
  }

  async login(email: string, password: string): Promise<void> {
    await this.client.login({ email, password });
    await this.refresh();
  }

  async register(data: RegisterData): Promise<void> {
    await this.client.register(data);
    await this.refresh();
  }

  /** Saves the signed-in person's own look and keeps the cached user in step. */
  async saveLook(look: Palette | null): Promise<Palette | null> {
    const saved = (await this.client.updateLook(look)).look;
    if (this.user) {
      this.user = { ...this.user, look: saved };
    }
    return saved;
  }

  async logout(): Promise<void> {
    await this.client.logout();
    this.user = null;
    this.notify();
  }

  async completeOauth(role: RegistrationRole, birth?: Partial<BirthMonthYear>): Promise<void> {
    await this.client.completeOauth(role, birth);
    await this.refresh();
  }

  forgotPassword(email: string): Promise<{ message: string }> {
    return this.client.forgotPassword(email);
  }

  resetPassword(data: ResetPasswordData): Promise<void> {
    return this.client.resetPassword(data);
  }

  resendVerification(): Promise<void> {
    return this.client.resendVerification();
  }

  /**
   * Drop the cached user because the server rejected the session (a 401),
   * without asking the server again -- it just told us. Callers navigate
   * afterwards; clearing first is what stops the guest-only guard on /login
   * from reading a stale user and bouncing the request straight back to '/'.
   */
  sessionExpired(): void {
    this.user = null;
    this.notify();
  }

  private async refresh(): Promise<void> {
    this.user = await this.client.currentUser();
    this.loaded = true;
    this.notify();
  }

  private notify(): void {
    this.listeners.forEach((l) => l(this.user));
  }
}

export const authStore = new AuthStore(
  new ApiClient({ baseUrl: Env?.apiBaseUrl ?? 'http://localhost:8000' }),
);
