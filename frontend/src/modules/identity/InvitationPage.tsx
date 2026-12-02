import { zodResolver } from '@hookform/resolvers/zod';
import { useQuery } from '@tanstack/react-query';
import { useParams } from '@tanstack/react-router';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import { ErrorState, LoadingState } from '../../design-system/primitives/States';
import { LOCALES, type Locale, type MessageKey } from '../../i18n';
import { useT } from '../../i18n/useT';
import { acceptInvitation, fetchInvitation, type AcceptResult, type Invitation } from './invitations';

/** Language names in their own language, so a person always finds theirs. */
const LOCALE_NAMES: Record<Locale, string> = { cs: 'Čeština', sk: 'Slovenčina', de: 'Deutsch', hu: 'Magyar', pl: 'Polski', en: 'English' };

/** Server rule codes (spec S2) → messages. Unknown codes fall back to a generic message. */
const PASSWORD_MESSAGES: Record<string, MessageKey> = {
  'password.too_short': 'identity.password.tooShort',
  'password.too_long': 'identity.password.tooLong',
  'password.contains_email': 'identity.password.containsEmail',
  'password.too_common': 'identity.password.tooCommon',
};

const newAccountSchema = z.object({
  name: z.string().trim().min(1).max(200),
  password: z.string().min(12).max(128),
  locale: z.enum(LOCALES),
});
const existingAccountSchema = z.object({ password: z.string().min(1).max(1024) });

type NewAccountValues = z.infer<typeof newAccountSchema>;
type ExistingAccountValues = z.infer<typeof existingAccountSchema>;

function ResultMessage({ result }: { result: AcceptResult }) {
  const t = useT();
  switch (result.kind) {
    case 'wrongPassword':
      return <p role="alert">{t('identity.invitation.wrongPassword')}</p>;
    case 'rateLimited':
      return <p role="alert">{t('identity.invitation.rateLimited')}</p>;
    case 'error':
      return <p role="alert">{t('state.error.title')}</p>;
    default:
      return null;
  }
}

function NewAccountForm({ token, onDone }: { token: string; onDone: (result: AcceptResult) => void }) {
  const t = useT();
  const [serverPassword, setServerPassword] = useState<string[]>([]);
  const { register, handleSubmit, formState } = useForm<NewAccountValues>({
    resolver: zodResolver(newAccountSchema),
    defaultValues: { name: '', password: '', locale: 'cs' },
  });

  const submit = handleSubmit(async (values) => {
    const result = await acceptInvitation(token, values);
    setServerPassword(result.kind === 'invalid' ? (result.errors['password'] ?? []) : []);
    onDone(result);
  });

  const passwordErrors = [
    ...(formState.errors.password !== undefined ? [t('identity.password.tooShort')] : []),
    ...serverPassword.map((code) => t(PASSWORD_MESSAGES[code] ?? 'identity.password.rejected')),
  ];

  return (
    <form onSubmit={(event) => void submit(event)} noValidate className="form">
      <label htmlFor="name">{t('identity.field.name')}</label>
      <input id="name" autoComplete="name" aria-invalid={formState.errors.name !== undefined} {...register('name')} />
      {formState.errors.name !== undefined && <p className="form__error">{t('identity.field.required')}</p>}

      <label htmlFor="password">{t('identity.field.newPassword')}</label>
      <input
        id="password"
        type="password"
        autoComplete="new-password"
        aria-describedby="password-hint"
        aria-invalid={passwordErrors.length > 0}
        {...register('password')}
      />
      <p id="password-hint" className="form__hint">{t('identity.password.hint')}</p>
      {passwordErrors.map((message) => (
        <p key={message} className="form__error">{message}</p>
      ))}

      <label htmlFor="locale">{t('identity.field.language')}</label>
      <select id="locale" {...register('locale')}>
        {LOCALES.map((code) => (
          <option key={code} value={code} lang={code}>
            {LOCALE_NAMES[code]}
          </option>
        ))}
      </select>

      <button type="submit" disabled={formState.isSubmitting}>{t('identity.invitation.createAccount')}</button>
    </form>
  );
}

function ExistingAccountForm({ token, onDone }: { token: string; onDone: (result: AcceptResult) => void }) {
  const t = useT();
  const { register, handleSubmit, formState } = useForm<ExistingAccountValues>({
    resolver: zodResolver(existingAccountSchema),
    defaultValues: { password: '' },
  });
  const submit = handleSubmit(async (values) => { onDone(await acceptInvitation(token, values)); });

  return (
    <form onSubmit={(event) => void submit(event)} noValidate className="form">
      <p>{t('identity.invitation.existingAccount')}</p>
      <label htmlFor="password">{t('identity.field.password')}</label>
      <input id="password" type="password" autoComplete="current-password" {...register('password')} />
      {formState.errors.password !== undefined && <p className="form__error">{t('identity.field.required')}</p>}
      <button type="submit" disabled={formState.isSubmitting}>{t('identity.invitation.accept')}</button>
    </form>
  );
}

function PendingInvitation({ token, invitation }: { token: string; invitation: Invitation }) {
  const t = useT();
  const [result, setResult] = useState<AcceptResult | null>(null);

  if (result?.kind === 'accepted') {
    return (
      <section aria-live="polite">
        <h1>{t('identity.invitation.acceptedTitle')}</h1>
        <p>{t(result.accountCreated ? 'identity.invitation.accountCreated' : 'identity.invitation.joined', { tenant: invitation.tenant_name })}</p>
      </section>
    );
  }
  if (result?.kind === 'unavailable') {
    return <ErrorState title={t('identity.invitation.unavailableTitle')} detail={t('identity.invitation.unavailable')} />;
  }

  return (
    <>
      <h1>{t('identity.invitation.title', { tenant: invitation.tenant_name })}</h1>
      <p>{t('identity.invitation.for', { email: invitation.email })}</p>
      {result !== null && <ResultMessage result={result} />}
      {invitation.account_exists ? (
        <ExistingAccountForm token={token} onDone={setResult} />
      ) : (
        <NewAccountForm token={token} onDone={setResult} />
      )}
    </>
  );
}

/** /invitations/$token — accept an invitation (PHASE-03 spec S3). Public page. */
export function InvitationPage() {
  const t = useT();
  const { token } = useParams({ strict: false });
  const value = typeof token === 'string' ? token : '';
  const { data, isPending } = useQuery({
    queryKey: ['identity', 'invitation', value],
    queryFn: () => fetchInvitation(value),
    staleTime: Infinity,
  });

  if (isPending) {
    return <LoadingState />;
  }
  if (data?.kind === 'pending') {
    return <PendingInvitation token={value} invitation={data.invitation} />;
  }
  if (data?.kind === 'unavailable') {
    return <ErrorState title={t('identity.invitation.unavailableTitle')} detail={t('identity.invitation.unavailable')} />;
  }
  return <ErrorState />;
}
