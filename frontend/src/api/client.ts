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

// Requests whose 401 answers a credential check (wrong password, invitation sign-in), not an ended session.
const CREDENTIAL_CHECKS = [/^\/api\/v1\/auth\/login$/, /^\/api\/v1\/invitations\//];
const sessionEndedListeners = new Set<() => void>();

/**
 * Called when the server answers 401 to a request that needed a session: it ended server-side (idle 30 min,
 * absolute 12 h, password reset, deactivation — spec S5). Returns the unsubscribe function.
 */
export function onSessionEnded(listener: () => void): () => void {
  sessionEndedListeners.add(listener);
  return () => {
    sessionEndedListeners.delete(listener);
  };
}

api.use({
  onResponse({ request, response }) {
    const path = new URL(request.url).pathname;
    if (response.status === 401 && !CREDENTIAL_CHECKS.some((pattern) => pattern.test(path))) {
      sessionEndedListeners.forEach((listener) => {
        listener();
      });
    }
    return response;
  },
});
