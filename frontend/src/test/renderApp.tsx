import { createMemoryHistory } from '@tanstack/react-router';
import { render, screen } from '@testing-library/react';
import { App } from '../app/App';
import { createQueryClient } from '../app/queryClient';
import { createAppRouter } from '../app/router';
import type { Locale } from '../i18n';
import { sessionQuery, type Session, type User } from '../modules/identity/session';

export const TEST_USER: User = { id: 'AAAAAAAAAAAAAAAAAAAAAA', email: 'ann@example.test', name: 'Ann Example', locale: 'en', is_platform_admin: false };

/**
 * Renders the app at `path`. The session starts signed in as TEST_USER unless `session` says otherwise, so tests
 * of staff pages need no sign-in step; pass `null` to let the app ask the (stubbed) server.
 */
export async function renderApp(locale: Locale = 'en', path = '/', session: Session | null = { kind: 'authenticated', user: TEST_USER }) {
  const queryClient = createQueryClient();
  queryClient.setDefaultOptions({ queries: { retry: false, refetchInterval: false } });
  if (session !== null) {
    queryClient.setQueryData(sessionQuery.queryKey, session);
  }
  const router = createAppRouter(queryClient, createMemoryHistory({ initialEntries: [path] }));
  const view = render(<App router={router} queryClient={queryClient} locale={locale} />);
  await screen.findByRole('main');
  return { ...view, router, queryClient };
}

export function jsonResponse(status: number, body: unknown, contentType = 'application/json'): Response {
  return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': contentType } });
}
