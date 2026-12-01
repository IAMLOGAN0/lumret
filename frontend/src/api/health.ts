import { queryOptions } from '@tanstack/react-query';
import { api } from './client';
import type { components } from './generated/schema';

type Checks = components['schemas']['Checks'];
type CheckState = components['schemas']['CheckState'];

export type ReadinessState =
  | { kind: 'ready'; checks: Checks }
  | { kind: 'degraded'; checks: Checks; failing: number }
  | { kind: 'unavailable' };

const CHECK_NAMES = ['database', 'redis'] as const satisfies readonly (keyof Checks)[];

function isCheckState(value: unknown): value is CheckState {
  return value === 'ok' || value === 'failing';
}

/** Runtime guard: response bodies are untrusted even when the types say otherwise. */
function checksOf(body: unknown): Checks | null {
  if (typeof body !== 'object' || body === null || !('checks' in body)) {
    return null;
  }
  const checks: unknown = body.checks;
  if (typeof checks !== 'object' || checks === null) {
    return null;
  }
  const record = checks as Record<string, unknown>;
  return CHECK_NAMES.every((name) => isCheckState(record[name])) ? (record as Checks) : null;
}

/** Readiness as the UI shows it. An unreachable or malformed answer is "unavailable" — never guessed. */
export async function fetchReadiness(): Promise<ReadinessState> {
  try {
    const { data, error, response } = await api.GET('/health/ready');
    const checks = checksOf(data ?? error);
    if (checks === null) {
      return { kind: 'unavailable' };
    }
    if (response.status === 200) {
      return { kind: 'ready', checks };
    }
    if (response.status === 503) {
      const failing = CHECK_NAMES.filter((name) => checks[name] === 'failing').length;
      return { kind: 'degraded', checks, failing };
    }
    return { kind: 'unavailable' };
  } catch {
    return { kind: 'unavailable' };
  }
}

export const readinessQuery = queryOptions({
  queryKey: ['health', 'ready'],
  queryFn: fetchReadiness,
  refetchInterval: 30_000,
});
