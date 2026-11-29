import { useQuery } from '@tanstack/react-query';
import { readinessQuery } from '../api/health';
import { ErrorState, LoadingState } from '../design-system/primitives/States';
import { useT } from '../i18n/useT';

function ServiceStatus() {
  const t = useT();
  const { data, isPending, isError, refetch } = useQuery(readinessQuery);

  if (isPending) {
    return <LoadingState />;
  }
  if (isError) {
    return <ErrorState detail={t('health.notAvailable')} onRetry={() => void refetch()} />;
  }

  switch (data.kind) {
    case 'ready':
      return <p data-state="ready">{t('health.ok')}</p>;
    case 'degraded':
      return <p data-state="degraded">{t('health.failing', { count: data.failing })}</p>;
    case 'unavailable':
      return <p data-state="unavailable">{t('health.notAvailable')}</p>;
  }
}

export function HomePage() {
  const t = useT();
  return (
    <>
      <h1>{t('home.title')}</h1>
      <p>{t('home.description')}</p>
      <section aria-labelledby="service-status-title">
        <h2 id="service-status-title">{t('health.title')}</h2>
        <ServiceStatus />
      </section>
    </>
  );
}
