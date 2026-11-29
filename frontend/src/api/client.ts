import createClient from 'openapi-fetch';
import type { paths } from './generated/schema';

/**
 * The only HTTP entry point of the SPA. Types come from api/openapi/lumret-v1.yaml (`npm run api:generate`);
 * hand-written fetch calls are forbidden by lint. Same-origin requests; fetch is resolved per call so tests can stub it.
 */
export const api = createClient<paths>({
  baseUrl: window.location.origin,
  fetch: (request: Request) => globalThis.fetch(request),
  headers: { Accept: 'application/json, application/problem+json' },
});
