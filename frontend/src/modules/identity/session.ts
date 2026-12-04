import { queryOptions } from '@tanstack/react-query';
import { api } from '../../api/client';
import type { components } from '../../api/generated/schema';

export type User = components['schemas']['User'];
export type Session = { kind: 'authenticated'; user: User } | { kind: 'anonymous' };

export type LoginResult =
  | { kind: 'signedIn'; user: User }
  | { kind: 'invalid' }
  | { kind: 'rateLimited'; retryAfterSeconds: number }
  | { kind: 'error' };

export type ResetResult = { kind: 'done' } | { kind: 'invalidLink' } | { kind: 'rejected'; codes: string[] } | { kind: 'error' };

function isUser(value: unknown): value is User {
  if (typeof value !== 'object' || value === null) {
    return false;
  }
  const u = value as Record<string, unknown>;
  return (
    typeof u['id'] === 'string' &&
    typeof u['email'] === 'string' &&
    typeof u['name'] === 'string' &&
    typeof u['locale'] === 'string' &&
    typeof u['is_platform_admin'] === 'boolean'
  );
}

/** Who is signed in (spec S4/S5). Also obtains the CSRF cookie. Anything unexpected counts as signed out. */
export async function fetchSession(): Promise<Session> {
  try {
    const { data } = await api.GET('/api/v1/auth/session');
    return data?.authenticated === true && isUser(data.user) ? { kind: 'authenticated', user: data.user } : { kind: 'anonymous' };
  } catch {
    return { kind: 'anonymous' };
  }
}

export const sessionQuery = queryOptions({ queryKey: ['identity', 'session'], queryFn: fetchSession, staleTime: 60_000 });

export async function login(email: string, password: string): Promise<LoginResult> {
  try {
    // Fresh CSRF cookie first: the session may have been renewed since the page loaded.
    await api.GET('/api/v1/auth/session');
    const { data, response } = await api.POST('/api/v1/auth/login', { body: { email, password } });
    if (response.status === 200 && isUser(data?.user)) {
      return { kind: 'signedIn', user: data.user };
    }
    if (response.status === 401 || response.status === 422) {
      return { kind: 'invalid' };
    }
    if (response.status === 429) {
      return { kind: 'rateLimited', retryAfterSeconds: Number(response.headers.get('Retry-After') ?? '60') || 60 };
    }
    return { kind: 'error' };
  } catch {
    return { kind: 'error' };
  }
}

export async function logout(): Promise<void> {
  try {
    await api.POST('/api/v1/auth/logout');
  } catch {
    // Signed out locally either way; the server session expires on its own.
  }
}

/** Always resolves the same way for the person: the server never says whether the e-mail exists (spec S7). */
export async function forgotPassword(email: string): Promise<boolean> {
  try {
    await api.GET('/api/v1/auth/session');
    const { response } = await api.POST('/api/v1/auth/forgot-password', { body: { email } });
    return response.status === 202;
  } catch {
    return false;
  }
}

export async function resetPassword(token: string, email: string, password: string): Promise<ResetResult> {
  try {
    await api.GET('/api/v1/auth/session');
    const { error, response } = await api.POST('/api/v1/auth/reset-password', { body: { token, email, password } });
    if (response.status === 204) {
      return { kind: 'done' };
    }
    if (response.status === 422) {
      const problem = error as { type?: unknown; errors?: { password?: unknown } } | undefined;
      if (problem?.type === 'urn:lumret:problem:reset-token-invalid') {
        return { kind: 'invalidLink' };
      }
      const codes = Array.isArray(problem?.errors?.password) ? problem.errors.password.filter((c): c is string => typeof c === 'string') : [];
      return { kind: 'rejected', codes };
    }
    return { kind: 'error' };
  } catch {
    return { kind: 'error' };
  }
}
