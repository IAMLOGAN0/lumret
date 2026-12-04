import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, Outlet, useNavigate } from '@tanstack/react-router';
import type { ChangeEvent } from 'react';
import { useT } from '../i18n/useT';
import { usePreferences } from '../modules/preferences/PreferencesProvider';
import { isThemePreference, THEME_PREFERENCES } from '../modules/preferences/theme';
import { logout, sessionQuery, type Session } from '../modules/identity/session';
import './shell.css';

const NAV_ID = 'main-navigation';

function HomeIcon() {
  return (
    <svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24">
      <path fill="currentColor" d="M12 3 2 11h3v9h6v-6h2v6h6v-9h3z" />
    </svg>
  );
}

function RailIcon({ collapsed }: { collapsed: boolean }) {
  return (
    <svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24">
      <path fill="currentColor" d={collapsed ? 'M9 6l6 6-6 6V6z' : 'M15 6l-6 6 6 6V6z'} />
    </svg>
  );
}

export function AppShell() {
  const t = useT();
  const { theme, setTheme, rail, toggleRail } = usePreferences();
  const collapsed = rail === 'collapsed';
  const railLabel = collapsed ? t('shell.rail.expand') : t('shell.rail.collapse');
  // Loaded by the staff route guard before the shell renders.
  const { data: session } = useQuery(sessionQuery);
  const queryClient = useQueryClient();
  const navigate = useNavigate();
  const signOut = async (): Promise<void> => {
    await logout();
    const signedOut: Session = { kind: 'anonymous' };
    queryClient.setQueryData(sessionQuery.queryKey, signedOut);
    await navigate({ to: '/login' });
  };

  const onThemeChange = (event: ChangeEvent<HTMLSelectElement>): void => {
    if (isThemePreference(event.target.value)) {
      setTheme(event.target.value);
    }
  };

  return (
    <div className="shell" data-rail={rail}>
      <a className="shell__skip" href="#main-content">
        {t('shell.skipToContent')}
      </a>
      <header className="shell__header">
        <button
          type="button"
          className="button shell__rail-toggle"
          aria-controls={NAV_ID}
          aria-expanded={!collapsed}
          aria-label={railLabel}
          title={railLabel}
          onClick={toggleRail}
        >
          <RailIcon collapsed={collapsed} />
        </button>
        <span className="shell__brand">{t('app.name')}</span>
        <label className="shell__theme">
          <span>{t('shell.theme.label')}</span>
          <select value={theme} onChange={onThemeChange}>
            {THEME_PREFERENCES.map((option) => (
              <option key={option} value={option}>
                {t(`shell.theme.${option}`)}
              </option>
            ))}
          </select>
        </label>
        {session?.kind === 'authenticated' && <span className="shell__user">{session.user.name}</span>}
        <button type="button" className="button" onClick={() => void signOut()}>
          {t('identity.logout')}
        </button>
      </header>
      <nav id={NAV_ID} className="shell__rail" aria-label={t('shell.nav.label')}>
        <ul>
          <li>
            <Link to="/" className="shell__nav-link" title={collapsed ? t('shell.nav.home') : undefined}>
              <HomeIcon />
              <span className={collapsed ? 'visually-hidden' : undefined}>{t('shell.nav.home')}</span>
            </Link>
          </li>
        </ul>
      </nav>
      <main id="main-content" className="shell__main" tabIndex={-1}>
        <Outlet />
      </main>
    </div>
  );
}
