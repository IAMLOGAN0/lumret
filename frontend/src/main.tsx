import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { App } from './app/App';
import { createQueryClient } from './app/queryClient';
import { createAppRouter } from './app/router';
import './design-system/tokens.css';
import './design-system/base.css';
import { detectLocale } from './i18n';

const container = document.getElementById('root');
if (container === null) {
  throw new Error('Missing #root element');
}

const locale = detectLocale(navigator.languages);
const queryClient = createQueryClient();
document.documentElement.lang = locale;

createRoot(container).render(
  <StrictMode>
    <App router={createAppRouter(queryClient)} queryClient={queryClient} locale={locale} />
  </StrictMode>,
);
