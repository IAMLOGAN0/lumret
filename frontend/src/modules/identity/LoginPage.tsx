import { zodResolver } from '@hookform/resolvers/zod';
import { useQueryClient } from '@tanstack/react-query';
import { Link, useNavigate } from '@tanstack/react-router';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import { useT } from '../../i18n/useT';
import { login, sessionQuery, type LoginResult, type Session } from './session';

const schema = z.object({ email: z.string().trim().min(1).max(254), password: z.string().min(1).max(1024) });
type Values = z.infer<typeof schema>;

/** /login — sign in with e-mail and password (spec S4, F-001). */
export function LoginPage() {
  const t = useT();
  const navigate = useNavigate();
  const queryClient = useQueryClient();
  const [result, setResult] = useState<LoginResult | null>(null);
  const { register, handleSubmit, formState } = useForm<Values>({ resolver: zodResolver(schema), defaultValues: { email: '', password: '' } });

  const submit = handleSubmit(async ({ email, password }) => {
    const outcome = await login(email, password);
    setResult(outcome);
    if (outcome.kind === 'signedIn') {
      const session: Session = { kind: 'authenticated', user: outcome.user };
      queryClient.setQueryData(sessionQuery.queryKey, session);
      await navigate({ to: '/' });
    }
  });

  return (
    <>
      <h1>{t('identity.login.title')}</h1>
      {result?.kind === 'invalid' && <p role="alert">{t('identity.login.invalid')}</p>}
      {result?.kind === 'rateLimited' && <p role="alert">{t('identity.login.rateLimited', { seconds: result.retryAfterSeconds })}</p>}
      {result?.kind === 'error' && <p role="alert">{t('state.error.title')}</p>}
      <form onSubmit={(event) => void submit(event)} noValidate className="form">
        <label htmlFor="email">{t('identity.field.email')}</label>
        <input id="email" type="email" autoComplete="username" aria-invalid={formState.errors.email !== undefined} {...register('email')} />
        {formState.errors.email !== undefined && <p className="form__error">{t('identity.field.required')}</p>}
        <label htmlFor="password">{t('identity.field.password')}</label>
        <input id="password" type="password" autoComplete="current-password" aria-invalid={formState.errors.password !== undefined} {...register('password')} />
        {formState.errors.password !== undefined && <p className="form__error">{t('identity.field.required')}</p>}
        <button type="submit" disabled={formState.isSubmitting}>{t('identity.login.submit')}</button>
      </form>
      <p>
        <Link to="/forgot-password">{t('identity.login.forgot')}</Link>
      </p>
    </>
  );
}
