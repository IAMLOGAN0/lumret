import { api } from '../../api/client';
import type { components } from '../../api/generated/schema';
import { isLocale, type Locale } from '../../i18n';

export type Invitation = components['schemas']['Invitation'];

export type InvitationLoad = { kind: 'pending'; invitation: Invitation } | { kind: 'unavailable' } | { kind: 'error' };

export type AcceptResult =
  | { kind: 'accepted'; accountCreated: boolean }
  | { kind: 'invalid'; errors: Record<string, string[]> }
  | { kind: 'wrongPassword' }
  | { kind: 'unavailable' }
  | { kind: 'rateLimited' }
  | { kind: 'error' };

export interface NewAccountInput {
  name: string;
  password: string;
  locale: Locale;
}

function isInvitation(body: unknown): body is Invitation {
  if (typeof body !== 'object' || body === null) {
    return false;
  }
  const b = body as Record<string, unknown>;
  return typeof b['tenant_name'] === 'string' && typeof b['email'] === 'string' && typeof b['account_exists'] === 'boolean';
}

function errorsOf(body: unknown): Record<string, string[]> {
  if (typeof body !== 'object' || body === null || !('errors' in body)) {
    return {};
  }
  const raw = (body).errors;
  if (typeof raw !== 'object' || raw === null) {
    return {};
  }
  const errors: Record<string, string[]> = {};
  for (const [field, messages] of Object.entries(raw as Record<string, unknown>)) {
    if (Array.isArray(messages)) {
      errors[field] = messages.filter((m): m is string => typeof m === 'string');
    }
  }
  return errors;
}

/** Loads an invitation by its token (PHASE-03 spec S3). Responses are untrusted: anything unexpected is an error. */
export async function fetchInvitation(token: string): Promise<InvitationLoad> {
  try {
    const { data, response } = await api.GET('/api/v1/invitations/{token}', { params: { path: { token } } });
    if (response.status === 200 && isInvitation(data)) {
      return { kind: 'pending', invitation: data };
    }
    if (response.status === 404 || response.status === 410) {
      return { kind: 'unavailable' };
    }
    return { kind: 'error' };
  } catch {
    return { kind: 'error' };
  }
}

/** New account → name, password, locale; existing account → its password only. */
export async function acceptInvitation(token: string, body: NewAccountInput | { password: string }): Promise<AcceptResult> {
  try {
    const { data, error, response } = await api.POST('/api/v1/invitations/{token}/accept', {
      params: { path: { token } },
      body: 'locale' in body && isLocale(body.locale) ? body : { password: body.password },
    });
    switch (response.status) {
      case 201:
        return typeof data?.account_created === 'boolean' ? { kind: 'accepted', accountCreated: data.account_created } : { kind: 'error' };
      case 401:
        return { kind: 'wrongPassword' };
      case 404:
      case 410:
        return { kind: 'unavailable' };
      case 422:
        return { kind: 'invalid', errors: errorsOf(error) };
      case 429:
        return { kind: 'rateLimited' };
      default:
        return { kind: 'error' };
    }
  } catch {
    return { kind: 'error' };
  }
}
