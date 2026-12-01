import type { ReactNode } from 'react';
import { useT } from '../../i18n/useT';

/** Announced politely to assistive technology while content loads. */
export function LoadingState({ label }: { label?: string }) {
  const t = useT();
  return (
    <div className="state" role="status" aria-live="polite">
      {label ?? t('state.loading')}
    </div>
  );
}

export function EmptyState({ title, children }: { title?: string; children?: ReactNode }) {
  const t = useT();
  return (
    <section className="state" aria-label={title ?? t('state.empty.title')}>
      <p className="state__title">{title ?? t('state.empty.title')}</p>
      {children}
    </section>
  );
}

/** Errors are announced immediately (role="alert") and offer a retry when the caller can recover. */
export function ErrorState({ title, detail, onRetry }: { title?: string; detail?: string; onRetry?: () => void }) {
  const t = useT();
  return (
    <div className="state state--error" role="alert">
      <p className="state__title">{title ?? t('state.error.title')}</p>
      {detail !== undefined && <p>{detail}</p>}
      {onRetry !== undefined && (
        <button type="button" className="button" onClick={onRetry}>
          {t('state.error.retry')}
        </button>
      )}
    </div>
  );
}
