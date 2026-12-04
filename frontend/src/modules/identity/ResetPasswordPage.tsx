import { zodResolver } from '@hookform/resolvers/zod';
import { Link, useSearch } from '@tanstack/react-router';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import { ErrorState } from '../../design-system/primitives/States';
import { useT } from '../../i18n/useT';
import { PASSWORD_MESSAGES } from './passwordMessages';
import { resetPassword, type ResetResult } from './session';

const schema = z.object({ email: z.string().trim().min(1).max(254), password: z.string().min(12).max(128) });
type Values = z.infer<typeof schema>;

/** /reset-password?token=… — the link carries only the token; the person types the e-mail (spec S7). */
export function ResetPasswordPage() {
  const t = useT();
  const search: Record<string, unknown> = useSearch({ strict: false });
  const token = typeof search['token'] === 'string' ? search['token'] : '';
  const [result, setResult] = useState<ResetResult | null>(null);
  const { register, handleSubmit, formState } = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { email: '', password: '' } });
  const submit = handleSubmit(async ({ email, password }) => {
    setResult(await resetPassword(token, email, password));
  });

  if (token === '' || result?.kind === 'invalidLink') {
    return (
      <>
        <ErrorState title={t('identity.reset.invalidTitle')} detail={t('identity.reset.invalid')} />
        <p>
          <Link to="/forgot-password">{t('identity.reset.requestNew')}</Link>
        </p>
      </>
    );
  }
  if (result?.kind === 'done') {
    return (
      <section aria-live="polite">
        <h1>{t('identity.reset.doneTitle')}</h1>
        <p>{t('identity.reset.done')}</p>
        <p>
          <Link to="/login">{t('identity.backToLogin')}</Link>
        </p>
      </section>
    );
  }

  const passwordErrors = [
    ...(formState.errors.password !== undefined ? [t('identity.password.tooShort')] : []),
    ...(result?.kind === 'rejected' ? result.codes.map((code) => t(PASSWORD_MESSAGES[code] ?? 'identity.password.rejected')) : []),
  ];

  return (
    <>
      <h1>{t('identity.reset.title')}</h1>
      {result?.kind === 'error' && <p role="alert">{t('state.error.title')}</p>}
      <form onSubmit={(event) => void submit(event)} noValidate className="form">
        <label htmlFor="email">{t('identity.field.email')}</label>
        <input id="email" type="email" autoComplete="username" {...register('email')} />
        {formState.errors.email !== undefined && <p className="form__error">{t('identity.field.required')}</p>}
        <label htmlFor="password">{t('identity.field.newPassword')}</label>
        <input id="password" type="password" autoComplete="new-password" aria-describedby="password-hint" aria-invalid={passwordErrors.length > 0} {...register('password')} />
        <p id="password-hint" className="form__hint">{t('identity.password.hint')}</p>
        {passwordErrors.map((message) => (
          <p key={message} className="form__error">{message}</p>
        ))}
        <button type="submit" disabled={formState.isSubmitting}>{t('identity.reset.submit')}</button>
      </form>
    </>
  );
}
