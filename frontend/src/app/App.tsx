import { QueryClientProvider, type QueryClient } from '@tanstack/react-query';
import { RouterProvider } from '@tanstack/react-router';
import { useEffect } from 'react';
import { IntlProvider } from 'react-intl';
import { onSessionEnded } from '../api/client';
import { DEFAULT_LOCALE, MESSAGES, type Locale } from '../i18n';
import { sessionQuery, type Session } from '../modules/identity/session';
import { PreferencesProvider } from '../modules/preferences/PreferencesProvider';
import type { createAppRouter } from './router';

interface AppProps {
  router: ReturnType<typeof createAppRouter>;
  queryClient: QueryClient;
  locale: Locale;
}

export function App({ router, queryClient, locale }: AppProps) {
  // A session that ended on the server (spec S5) shows as signed out at once; re-running the route guards sends a
  // visitor of the staff area to the sign-in page.
  useEffect(
    () =>
      onSessionEnded(() => {
        queryClient.setQueryData<Session>(sessionQuery.queryKey, { kind: 'anonymous' });
        void router.invalidate();
      }),
    [router, queryClient],
  );

  return (
    <IntlProvider locale={locale} defaultLocale={DEFAULT_LOCALE} messages={MESSAGES[locale]}>
      <PreferencesProvider>
        <QueryClientProvider client={queryClient}>
          <RouterProvider router={router} />
        </QueryClientProvider>
      </PreferencesProvider>
    </IntlProvider>
  );
}
