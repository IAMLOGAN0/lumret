import { Outlet } from '@tanstack/react-router';
import { useT } from '../i18n/useT';
import './shell.css';

/** Pages reachable without signing in (invitation, sign-in, password reset): no navigation, one centred column. */
export function PublicLayout() {
  const t = useT();
  return (
    <div className="public">
      <header className="public__header">
        <span className="shell__brand">{t('app.name')}</span>
      </header>
      <main id="main" className="public__main" tabIndex={-1}>
        <Outlet />
      </main>
    </div>
  );
}
