import type { ApiClientOptions } from '@24hc/api-client';
import { Env } from '@stencil/core';

/**
 * Every ApiClient's options: the API's address and how a browser signs in to it. `API_AUTH=token`
 * at build time is the API rebuilt on camis (apps/camis-api: an access token renewed from an
 * httpOnly cookie); anything else is the old API's Sanctum session.
 */
export const apiOptions = (): ApiClientOptions => ({
  baseUrl: Env?.apiBaseUrl ?? 'http://localhost:8000',
  auth: Env?.apiAuth === 'token' ? 'token' : 'session',
});
