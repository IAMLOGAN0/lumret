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

/** Reads the CSRF cookie Laravel sets on every session response (`XSRF-TOKEN`, URL-encoded). */
export function xsrfToken(cookies: string = document.cookie): string | null {
  for (const part of cookies.split(';')) {
    const [name, ...value] = part.trim().split('=');
    if (name === 'XSRF-TOKEN') {
      return decodeURIComponent(value.join('='));
    }
  }
  return null;
}

// Session + CSRF (DEC-019): every write echoes the CSRF cookie as a header; the session cookie itself is HttpOnly.
api.use({
  onRequest({ request }) {
    const token = xsrfToken();
    if (token !== null && !['GET', 'HEAD', 'OPTIONS'].includes(request.method)) {
      request.headers.set('X-XSRF-TOKEN', token);
    }
    return request;
  },
});
