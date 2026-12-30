import { afterEach, describe, expect, it, vi } from 'vitest';
import { ApiClient, ApiError, resetTokenSessions } from '../src/index';

// The API rebuilt on camis (apps/camis-api): an access token in memory, renewed from an httpOnly
// refresh cookie, and Strapi's error bodies from camis's own sign-in routes.
const json = (status: number, body: unknown) =>
  status === 204
    ? new Response(null, { status })
    : new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });

const strapiError = (status: number, name: string, message: string, details: unknown = {}) =>
  json(status, { data: null, error: { status, name, message, details } });

type Call = { url: string; init: RequestInit };

const scripted = (answers: Record<string, () => Response | Promise<Response>>) => {
  const calls: Call[] = [];
  const fetchFn = vi.fn(async (url: string, init: RequestInit) => {
    calls.push({ url, init });
    const key = `${init.method} ${url.replace('https://api.test', '')}`;
    const answer = answers[key] ?? answers[key.split('?')[0]!];
    if (answer === undefined) throw new Error(`unexpected ${key}`);
    return answer();
  });
  return { fetchFn: fetchFn as unknown as typeof fetch, calls };
};

const header = (call: Call, name: string) => (call.init.headers as Record<string, string>)[name];

afterEach(() => resetTokenSessions());

describe('ApiClient in token mode', () => {
  it('signs in by address and sends the token from then on, with no CSRF cookie', async () => {
    const { fetchFn, calls } = scripted({
      'POST /api/auth/local': () => json(200, { jwt: 'abc', user: {} }),
      'GET /api/tests': () => json(200, []),
    });
    const client = new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' });
    await client.login({ email: 'ann@example.test', password: 'pw' });
    await client.get('/api/tests');

    expect(calls.map((c) => c.url)).not.toContain('https://api.test/sanctum/csrf-cookie');
    expect(JSON.parse(calls[0]!.init.body as string)).toEqual({ identifier: 'ann@example.test', password: 'pw' });
    expect(header(calls[0]!, 'x-strapi-refresh-cookie')).toBe('httpOnly');
    expect(header(calls[1]!, 'Authorization')).toBe('Bearer abc');
  });

  it('shares the token with every client of the same API', async () => {
    const { fetchFn, calls } = scripted({
      'POST /api/auth/local': () => json(200, { jwt: 'abc' }),
      'GET /api/site': () => json(200, {}),
    });
    await new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' }).login({ email: 'a@b.c', password: 'p' });
    await new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' }).get('/api/site');
    expect(header(calls[1]!, 'Authorization')).toBe('Bearer abc');
  });

  it('renews the token from the refresh cookie on load, and is a guest without one', async () => {
    const user = { id: 1, email: 'a@b.c' };
    const signedIn = scripted({
      'POST /api/auth/refresh': () => json(200, { jwt: 'fresh' }),
      'GET /api/user': () => json(200, user),
    });
    expect(await new ApiClient({ baseUrl: 'https://api.test', fetchFn: signedIn.fetchFn, auth: 'token' }).currentUser()).toEqual(user);
    expect(header(signedIn.calls[1]!, 'Authorization')).toBe('Bearer fresh');

    resetTokenSessions();
    const guest = scripted({ 'POST /api/auth/refresh': () => strapiError(401, 'UnauthorizedError', 'Missing refresh token') });
    expect(await new ApiClient({ baseUrl: 'https://api.test', fetchFn: guest.fetchFn, auth: 'token' }).currentUser()).toBeNull();
    expect(guest.calls).toHaveLength(1);
  });

  it('renews a refused token once and repeats the call', async () => {
    let tries = 0;
    const { fetchFn, calls } = scripted({
      'POST /api/auth/local': () => json(200, { jwt: 'old' }),
      'GET /api/tests': () => (tries++ === 0 ? json(401, { message: 'Unauthenticated.' }) : json(200, ['t'])),
      'POST /api/auth/refresh': () => json(200, { jwt: 'new' }),
    });
    const client = new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' });
    await client.login({ email: 'a@b.c', password: 'p' });
    expect(await client.get('/api/tests')).toEqual(['t']);
    expect(header(calls[3]!, 'Authorization')).toBe('Bearer new');
  });

  it('registers with the address as the username and camis field names, checking the confirmation itself', async () => {
    const { fetchFn, calls } = scripted({ 'POST /api/auth/local/register': () => json(200, { jwt: 'abc' }) });
    const client = new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' });
    const data = { name: 'Ann', email: 'ann@example.test', password: 'pw-12345', password_confirmation: 'pw-12345', role: 'student' as const, birth_month: 3, birth_year: 2000 };

    await expect(client.register({ ...data, password_confirmation: 'other' })).rejects.toSatisfy(
      (e: unknown) => e instanceof ApiError && e.status === 422 && e.errors?.password !== undefined,
    );
    expect(calls).toHaveLength(0);

    await client.register(data);
    expect(JSON.parse(calls[0]!.init.body as string)).toEqual({
      username: 'ann@example.test', email: 'ann@example.test', password: 'pw-12345', name: 'Ann', role: 'student', birthMonth: 3, birthYear: 2000,
    });
  });

  it("reads Strapi's validation error as the old 422 with the old field names", async () => {
    const { fetchFn } = scripted({
      'POST /api/auth/local/register': () =>
        strapiError(400, 'ValidationError', 'Choose the month and year you were born.', {
          errors: [{ path: ['birthYear'], message: 'Choose the month and year you were born.', name: 'ValidationError' }],
        }),
    });
    const client = new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' });
    const error = await client
      .register({ name: 'A', email: 'a@b.c', password: 'p', password_confirmation: 'p', role: 'student' })
      .catch((e: unknown) => e);
    expect(error).toBeInstanceOf(ApiError);
    expect((error as ApiError).status).toBe(422);
    expect((error as ApiError).message).toBe('Choose the month and year you were born.');
    expect((error as ApiError).errors).toEqual({ birth_year: ['Choose the month and year you were born.'] });
  });

  it('finishes a Google sign-in, or waits for the sign-up', async () => {
    const known = scripted({ 'GET /api/auth/google/callback': () => json(200, { jwt: 'g' }) });
    expect(await new ApiClient({ baseUrl: 'https://api.test', fetchFn: known.fetchFn, auth: 'token' }).finishProviderSignIn('google', 't o')).toBe('signed-in');
    expect(known.calls[0]!.url).toBe('https://api.test/api/auth/google/callback?access_token=t%20o');

    const fresh = scripted({
      'GET /api/auth/google/callback': () => strapiError(400, 'ValidationError', 'Finish signing up', { signUp: { provider: 'google', fields: ['role'] } }),
      'POST /api/auth/google/sign-up': () => json(200, { jwt: 'g2' }),
      'GET /api/user': () => json(200, { id: 2 }),
    });
    const client = new ApiClient({ baseUrl: 'https://api.test', fetchFn: fresh.fetchFn, auth: 'token' });
    expect(await client.finishProviderSignIn('google', 'tok')).toBe('finish-sign-up');
    await client.completeOauth('teacher');
    expect(JSON.parse(fresh.calls[1]!.init.body as string)).toEqual({ role: 'teacher' });
    await client.get('/api/user');
    expect(header(fresh.calls[2]!, 'Authorization')).toBe('Bearer g2');
  });

  it('resets a password with the mailed code, and signs out', async () => {
    const { fetchFn, calls } = scripted({
      'POST /api/auth/reset-password': () => json(200, { jwt: 'r' }),
      'POST /api/auth/logout': () => json(200, { ok: true }),
      'GET /api/site': () => json(200, {}),
    });
    const client = new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' });
    await client.resetPassword({ token: 'code1', email: 'a@b.c', password: 'n', password_confirmation: 'n' });
    expect(JSON.parse(calls[0]!.init.body as string)).toEqual({ code: 'code1', password: 'n', passwordConfirmation: 'n' });
    await client.logout();
    await client.get('/api/site');
    expect(header(calls[2]!, 'Authorization')).toBeUndefined();
  });

  it('reads a public profile at its new path and points Google at camis', async () => {
    const { fetchFn, calls } = scripted({ 'GET /api/profiles/7': () => json(200, { id: 7 }) });
    const client = new ApiClient({ baseUrl: 'https://api.test', fetchFn, auth: 'token' });
    await client.getPublicProfile(7);
    expect(calls[0]!.url).toBe('https://api.test/api/profiles/7');
    expect(client.googleSignInUrl()).toBe('https://api.test/api/connect/google');
    expect(new ApiClient({ baseUrl: 'https://api.test' }).googleSignInUrl()).toBe('https://api.test/auth/google/redirect');
  });
});
