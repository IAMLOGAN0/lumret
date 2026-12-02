import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { jsonResponse, renderApp } from '../../test/renderApp';

const TOKEN = 'A'.repeat(43);
const PATH = `/invitations/${TOKEN}`;
const UNAVAILABLE = { type: 'urn:lumret:problem:invitation-unavailable', title: 'Invitation unavailable', status: 410 };

/** Answers GET (show) and POST (accept) separately and records the accept request bodies. */
function stubInvitation(show: Response, accept: () => Response = () => jsonResponse(201, { account_created: true })) {
  const bodies: unknown[] = [];
  const mock = vi.fn(async (request: Request) => {
    if (request.method === 'POST') {
      bodies.push(await request.json());
      return accept();
    }
    return show;
  });
  vi.stubGlobal('fetch', mock);
  return { mock, bodies };
}

const pendingNew = () => jsonResponse(200, { tenant_name: 'Acme Retail', email: 'new@example.test', account_exists: false });
const pendingExisting = () => jsonResponse(200, { tenant_name: 'Acme Retail', email: 'known@example.test', account_exists: true });

describe('invitation page', () => {
  it('creates an account with name, password and language', async () => {
    const { mock, bodies } = stubInvitation(pendingNew());
    await renderApp('en', PATH);

    expect(await screen.findByRole('heading', { name: 'Join Acme Retail on LUMRET' })).toBeInTheDocument();
    expect(screen.getByText('This invitation is for new@example.test.')).toBeInTheDocument();
    expect(screen.queryByRole('navigation')).not.toBeInTheDocument();

    const user = userEvent.setup();
    await user.type(screen.getByLabelText('Your name'), 'New Person');
    await user.type(screen.getByLabelText('Choose a password'), 'velvet orbit canyon 42');
    await user.selectOptions(screen.getByLabelText('Language'), 'de');
    await user.click(screen.getByRole('button', { name: 'Create account' }));

    expect(await screen.findByRole('heading', { name: 'Invitation accepted' })).toBeInTheDocument();
    expect(bodies).toEqual([{ name: 'New Person', password: 'velvet orbit canyon 42', locale: 'de' }]);
    const get = mock.mock.calls[0]?.[0];
    expect(new URL(get?.url ?? '').pathname).toBe(PATH.replace('/invitations', '/api/v1/invitations'));
  });

  it('checks the password length before sending', async () => {
    const { bodies } = stubInvitation(pendingNew());
    await renderApp('en', PATH);

    const user = userEvent.setup();
    await user.type(await screen.findByLabelText('Your name'), 'New Person');
    await user.type(screen.getByLabelText('Choose a password'), 'too short');
    await user.click(screen.getByRole('button', { name: 'Create account' }));

    expect(await screen.findByText('The password must have at least 12 characters.')).toBeInTheDocument();
    expect(bodies).toEqual([]);
  });

  it('shows the server password rule that failed', async () => {
    stubInvitation(pendingNew(), () =>
      jsonResponse(422, { type: 'urn:lumret:problem:validation-failed', title: 'Validation failed', status: 422, errors: { password: ['password.too_common'] } }, 'application/problem+json'),
    );
    await renderApp('en', PATH);

    const user = userEvent.setup();
    await user.type(await screen.findByLabelText('Your name'), 'New Person');
    await user.type(screen.getByLabelText('Choose a password'), 'Password1234');
    await user.click(screen.getByRole('button', { name: 'Create account' }));

    expect(await screen.findByText('This password is too common. Choose a less predictable one.')).toBeInTheDocument();
  });

  it('asks an existing account only for its password and reports a wrong one', async () => {
    const { bodies } = stubInvitation(pendingExisting(), () =>
      jsonResponse(401, { type: 'urn:lumret:problem:invalid-credentials', title: 'Invalid credentials', status: 401 }, 'application/problem+json'),
    );
    await renderApp('en', PATH);

    const user = userEvent.setup();
    expect(await screen.findByText(/You already have a LUMRET account/)).toBeInTheDocument();
    expect(screen.queryByLabelText('Your name')).not.toBeInTheDocument();
    await user.type(screen.getByLabelText('Password'), 'not the password');
    await user.click(screen.getByRole('button', { name: 'Accept invitation' }));

    expect(await screen.findByRole('alert')).toHaveTextContent('The password does not match this account.');
    expect(bodies).toEqual([{ password: 'not the password' }]);
  });

  it('shows one message for unknown, expired, revoked and used links', async () => {
    stubInvitation(jsonResponse(410, UNAVAILABLE, 'application/problem+json'));
    await renderApp('en', PATH);

    expect(await screen.findByRole('alert')).toHaveTextContent('This invitation link is not valid. Ask for a new invitation.');
  });

  it('is translated (Czech)', async () => {
    stubInvitation(pendingNew());
    await renderApp('cs', PATH);

    expect(await screen.findByRole('heading', { name: 'Připojte se k Acme Retail v systému LUMRET' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Vytvořit účet' })).toBeInTheDocument();
  });
});
