import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { api, xsrfToken } from '../../api/client';
import { jsonResponse, renderApp, TEST_USER } from '../../test/renderApp';

type Handler = (request: Request, body: unknown) => Response;

/** Routes stubbed fetch calls by "METHOD /path"; records every request with its JSON body. */
function stubApi(routes: Record<string, Handler>) {
  const calls: { method: string; path: string; body: unknown; headers: Headers }[] = [];
  vi.stubGlobal(
    'fetch',
    vi.fn(async (request: Request) => {
      const path = new URL(request.url).pathname;
      const text = request.method === 'GET' ? '' : await request.text();
      const body: unknown = text === '' ? undefined : JSON.parse(text);
      calls.push({ method: request.method, path, body, headers: request.headers });
      const handler = routes[`${request.method} ${path}`];
      if (handler !== undefined) {
        return handler(request, body);
      }
      if (path === '/health/ready') {
        return jsonResponse(200, { status: 'ok', checks: { database: 'ok', redis: 'ok' } });
      }
      return jsonResponse(404, { type: 'about:blank', title: 'Not Found', status: 404 }, 'application/problem+json');
    }),
  );
  return calls;
}

const anonymous = () => jsonResponse(200, { authenticated: false });
const problem = (status: number, type: string, extra: Record<string, unknown> = {}) =>
  jsonResponse(status, { type, title: 'x', status, ...extra }, 'application/problem+json');

afterEach(() => {
  document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT';
});

describe('sign-in', () => {
  it('sends a signed-out visitor of the staff area to the sign-in page', async () => {
    stubApi({ 'GET /api/v1/auth/session': anonymous });
    await renderApp('en', '/', null);

    expect(await screen.findByRole('heading', { name: 'Sign in to LUMRET' })).toBeInTheDocument();
    expect(screen.queryByRole('navigation')).not.toBeInTheDocument();
  });

  it('signs in, sends the CSRF header and opens the overview', async () => {
    document.cookie = 'XSRF-TOKEN=abc%3D%3D';
    const calls = stubApi({
      'GET /api/v1/auth/session': anonymous,
      'POST /api/v1/auth/login': () => jsonResponse(200, { user: TEST_USER }),
    });
    await renderApp('en', '/login', null);

    const user = userEvent.setup();
    await user.type(await screen.findByLabelText('E-mail'), 'ann@example.test');
    await user.type(screen.getByLabelText('Password'), 'velvet orbit canyon 42');
    await user.click(screen.getByRole('button', { name: 'Sign in' }));

    expect(await screen.findByRole('heading', { name: 'Overview' })).toBeInTheDocument();
    expect(screen.getByText('Ann Example')).toBeInTheDocument();
    const login = calls.find((c) => c.method === 'POST' && c.path === '/api/v1/auth/login');
    expect(login?.body).toEqual({ email: 'ann@example.test', password: 'velvet orbit canyon 42' });
    expect(login?.headers.get('X-XSRF-TOKEN')).toBe('abc==');
  });

  it('shows one message for wrong credentials and the wait time when throttled', async () => {
    let attempt = 0;
    stubApi({
      'GET /api/v1/auth/session': anonymous,
      'POST /api/v1/auth/login': () => {
        attempt += 1;
        return attempt === 1
          ? problem(401, 'urn:lumret:problem:invalid-credentials')
          : new Response(JSON.stringify({ type: 'urn:lumret:problem:too-many-attempts', title: 'x', status: 429 }), {
              status: 429,
              headers: { 'Content-Type': 'application/problem+json', 'Retry-After': '42' },
            });
      },
    });
    await renderApp('en', '/login', null);

    const user = userEvent.setup();
    await user.type(await screen.findByLabelText('E-mail'), 'ann@example.test');
    await user.type(screen.getByLabelText('Password'), 'wrong password');
    await user.click(screen.getByRole('button', { name: 'Sign in' }));
    expect(await screen.findByRole('alert')).toHaveTextContent('The e-mail address or password is not correct.');

    await user.click(screen.getByRole('button', { name: 'Sign in' }));
    expect(await screen.findByText('Too many attempts. Try again in 42 seconds.')).toBeInTheDocument();
  });

  it('signs out from the shell', async () => {
    const calls = stubApi({ 'POST /api/v1/auth/logout': () => new Response(null, { status: 204 }), 'GET /api/v1/auth/session': anonymous });
    await renderApp('en', '/');

    await userEvent.setup().click(await screen.findByRole('button', { name: 'Sign out' }));

    expect(await screen.findByRole('heading', { name: 'Sign in to LUMRET' })).toBeInTheDocument();
    expect(calls.some((c) => c.method === 'POST' && c.path === '/api/v1/auth/logout')).toBe(true);
  });
});

describe('a session that ended on the server', () => {
  it('sends the person to the sign-in page on the next 401', async () => {
    stubApi({
      'GET /api/v1/auth/session': anonymous,
      'POST /api/v1/auth/confirm-password': () => problem(401, 'urn:lumret:problem:unauthenticated'),
    });
    await renderApp('en', '/');
    expect(await screen.findByRole('heading', { name: 'Overview' })).toBeInTheDocument();

    await api.POST('/api/v1/auth/confirm-password', { body: { password: 'x' } });

    expect(await screen.findByRole('heading', { name: 'Sign in to LUMRET' })).toBeInTheDocument();
    expect(screen.queryByText('Ann Example')).not.toBeInTheDocument();
  });

  it('does not treat a wrong password at sign-in as an ended session', async () => {
    stubApi({
      'GET /api/v1/auth/session': anonymous,
      'POST /api/v1/auth/login': () => problem(401, 'urn:lumret:problem:invalid-credentials'),
    });
    await renderApp('en', '/');
    expect(await screen.findByRole('heading', { name: 'Overview' })).toBeInTheDocument();

    await api.POST('/api/v1/auth/login', { body: { email: 'ann@example.test', password: 'x' } });

    expect(screen.getByRole('heading', { name: 'Overview' })).toBeInTheDocument();
  });
});

describe('password reset', () => {
  it('confirms a reset request without saying whether the account exists', async () => {
    const calls = stubApi({ 'GET /api/v1/auth/session': anonymous, 'POST /api/v1/auth/forgot-password': () => jsonResponse(202, { status: 'accepted' }) });
    await renderApp('en', '/forgot-password', null);

    const user = userEvent.setup();
    await user.type(await screen.findByLabelText('E-mail'), 'nobody@example.test');
    await user.click(screen.getByRole('button', { name: 'Send link' }));

    expect(await screen.findByText(/If an account exists for this address/)).toBeInTheDocument();
    expect(calls.find((c) => c.path === '/api/v1/auth/forgot-password')?.body).toEqual({ email: 'nobody@example.test' });
  });

  it('sets a new password with the token from the link', async () => {
    const calls = stubApi({ 'GET /api/v1/auth/session': anonymous, 'POST /api/v1/auth/reset-password': () => new Response(null, { status: 204 }) });
    await renderApp('en', '/reset-password?token=tok123', null);

    const user = userEvent.setup();
    await user.type(await screen.findByLabelText('E-mail'), 'ann@example.test');
    await user.type(screen.getByLabelText('Choose a password'), 'amber tundra lantern 7');
    await user.click(screen.getByRole('button', { name: 'Change password' }));

    expect(await screen.findByRole('heading', { name: 'Password changed' })).toBeInTheDocument();
    expect(calls.find((c) => c.path === '/api/v1/auth/reset-password')?.body).toEqual({ token: 'tok123', email: 'ann@example.test', password: 'amber tundra lantern 7' });
  });

  it('explains an invalid link and a rejected password', async () => {
    let attempt = 0;
    stubApi({
      'GET /api/v1/auth/session': anonymous,
      'POST /api/v1/auth/reset-password': () => {
        attempt += 1;
        return attempt === 1
          ? problem(422, 'urn:lumret:problem:validation-failed', { errors: { password: ['password.too_common'] } })
          : problem(422, 'urn:lumret:problem:reset-token-invalid');
      },
    });
    await renderApp('en', '/reset-password?token=tok123', null);

    const user = userEvent.setup();
    await user.type(await screen.findByLabelText('E-mail'), 'ann@example.test');
    await user.type(screen.getByLabelText('Choose a password'), 'Password1234');
    await user.click(screen.getByRole('button', { name: 'Change password' }));
    expect(await screen.findByText('This password is too common. Choose a less predictable one.')).toBeInTheDocument();

    await user.click(screen.getByRole('button', { name: 'Change password' }));
    expect(await screen.findByText('This password reset link is not valid. Request a new one.')).toBeInTheDocument();
  });

  it('treats a link without token as invalid', async () => {
    stubApi({ 'GET /api/v1/auth/session': anonymous });
    await renderApp('en', '/reset-password', null);

    expect(await screen.findByText('This password reset link is not valid. Request a new one.')).toBeInTheDocument();
  });
});

describe('xsrfToken', () => {
  it('reads and decodes the CSRF cookie', () => {
    expect(xsrfToken('a=1; XSRF-TOKEN=ey%3D%3D; b=2')).toBe('ey==');
    expect(xsrfToken('a=1')).toBeNull();
  });
});
