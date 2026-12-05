import { zodResolver } from '@hookform/resolvers/zod';
import { Link } from '@tanstack/react-router';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import { useT } from '../../i18n/useT';
import { forgotPassword } from './session';

const schema = z.object({ email: z.string().trim().min(1).max(254) });
type Values = z.infer<typeof schema>;

/** /forgot-password — the confirmation never says whether the e-mail has an account (spec S7). */
export function ForgotPasswordPage() {
  const t = useT();
  const [state, setState] = useState<'form' | 'sent' | 'error'>('form');
  const { register, handleSubmit, formState } = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { email: '' } });
  const submit = handleSubmit(async ({ email }) => {
    setState((await forgotPassword(email)) ? 'sent' : 'error');
  });

  if (state === 'sent') {
    return (
      <section aria-live="polite">
        <h1>{t('identity.forgot.sentTitle')}</h1>
        <p>{t('identity.forgot.sent')}</p>
        <p>
          <Link to="/login">{t('identity.backToLogin')}</Link>
        </p>
      </section>
    );
  }

  return (
    <>
      <h1>{t('identity.forgot.title')}</h1>
      <p>{t('identity.forgot.intro')}</p>
      {state === 'error' && <p role="alert">{t('state.error.title')}</p>}
      <form onSubmit={(event) => void submit(event)} noValidate className="form">
        <label htmlFor="email">{t('identity.field.email')}</label>
        <input id="email" type="email" autoComplete="username" {...register('email')} />
        {formState.errors.email !== undefined && <p className="form__error">{t('identity.field.required')}</p>}
        <button type="submit" disabled={formState.isSubmitting}>{t('identity.forgot.submit')}</button>
      </form>
      <p>
        <Link to="/login">{t('identity.backToLogin')}</Link>
      </p>
    </>
  );
}
