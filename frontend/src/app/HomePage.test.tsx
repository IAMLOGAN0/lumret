import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { jsonResponse, renderApp } from '../test/renderApp';

function stubFetch(impl: () => Promise<Response>) {
  const mock = vi.fn<(request: Request) => Promise<Response>>(impl);
  vi.stubGlobal('fetch', mock);
  return mock;
}

describe('service status on the overview page', () => {
  it('requests readiness through the generated client and shows a ready service', async () => {
    const fetchMock = stubFetch(() =>
      Promise.resolve(jsonResponse(200, { status: 'ok', checks: { database: 'ok', redis: 'ok' } })),
    );
    await renderApp();

    expect(await screen.findByText('All systems are operational.')).toBeInTheDocument();
    const request = fetchMock.mock.calls[0]?.[0];
    expect(request).toBeInstanceOf(Request);
    expect(new URL(request?.url ?? '').pathname).toBe('/health/ready');
    expect(request?.method).toBe('GET');
  });

  it('treats a malformed body as "not available"', async () => {
    stubFetch(() => Promise.resolve(jsonResponse(200, { status: 'ok', checks: { database: 'maybe' } })));
    await renderApp();

    expect(await screen.findByText('Status not available.')).toBeInTheDocument();
  });

  it('shows how many dependencies fail when readiness is 503', async () => {
    stubFetch(() =>
      Promise.resolve(
        jsonResponse(
          503,
          {
            type: 'urn:lumret:problem:dependency-unavailable',
            title: 'Service Unavailable',
            status: 503,
            checks: { database: 'failing', redis: 'ok' },
          },
          'application/problem+json',
        ),
      ),
    );
    await renderApp();

    expect(await screen.findByText('1 service is currently unavailable.')).toBeInTheDocument();
  });

  it('shows "not available" — never a guess — when the API cannot be reached', async () => {
    stubFetch(() => Promise.reject(new TypeError('network down')));
    await renderApp();

    expect(await screen.findByText('Status not available.')).toBeInTheDocument();
    expect(screen.queryByText('All systems are operational.')).not.toBeInTheDocument();
  });

  it('shows a loading state first', async () => {
    stubFetch(() => new Promise<Response>(() => undefined));
    await renderApp();

    expect(screen.getByRole('status')).toHaveTextContent('Loading…');
  });
});

describe('state primitives', () => {
  it('error state is announced and retry calls back', async () => {
    const { ErrorState } = await import('../design-system/primitives/States');
    const { render } = await import('@testing-library/react');
    const { IntlProvider } = await import('react-intl');
    const { MESSAGES } = await import('../i18n');
    const onRetry = vi.fn();

    render(
      <IntlProvider locale="en" messages={MESSAGES.en}>
        <ErrorState onRetry={onRetry} />
      </IntlProvider>,
    );

    expect(screen.getByRole('alert')).toHaveTextContent('Something went wrong');
    await userEvent.click(screen.getByRole('button', { name: 'Try again' }));
    expect(onRetry).toHaveBeenCalledOnce();
  });
});
