// F-008 — theme preference. Keep in sync with the pre-paint script in index.html.

export const THEME_STORAGE_KEY = 'lumret.ui.theme';

export const THEME_PREFERENCES = ['system', 'light', 'dark'] as const;
export type ThemePreference = (typeof THEME_PREFERENCES)[number];
export type ResolvedTheme = 'light' | 'dark';

const DARK_QUERY = '(prefers-color-scheme: dark)';

export function isThemePreference(value: unknown): value is ThemePreference {
  return typeof value === 'string' && (THEME_PREFERENCES as readonly string[]).includes(value);
}

/** Stored preference; anything missing, invalid or unreadable falls back to "system". */
export function readThemePreference(storage: Pick<Storage, 'getItem'>): ThemePreference {
  try {
    const stored = storage.getItem(THEME_STORAGE_KEY);
    return isThemePreference(stored) ? stored : 'system';
  } catch {
    return 'system';
  }
}

export function writeThemePreference(storage: Pick<Storage, 'setItem'>, preference: ThemePreference): void {
  try {
    storage.setItem(THEME_STORAGE_KEY, preference);
  } catch {
    // Storage may be unavailable (private mode, quota); the preference then lasts for this page only.
  }
}

export function systemPrefersDark(win: Pick<Window, 'matchMedia'>): boolean {
  return win.matchMedia(DARK_QUERY).matches;
}

export function resolveTheme(preference: ThemePreference, prefersDark: boolean): ResolvedTheme {
  if (preference === 'system') {
    return prefersDark ? 'dark' : 'light';
  }
  return preference;
}

export function applyTheme(root: HTMLElement, theme: ResolvedTheme): void {
  root.dataset['theme'] = theme;
}

/** Calls `onChange` whenever the operating-system colour scheme changes; returns an unsubscribe function. */
export function watchSystemTheme(win: Pick<Window, 'matchMedia'>, onChange: (prefersDark: boolean) => void): () => void {
  const query = win.matchMedia(DARK_QUERY);
  const listener = (event: MediaQueryListEvent): void => {
    onChange(event.matches);
  };
  query.addEventListener('change', listener);
  return () => {
    query.removeEventListener('change', listener);
  };
}
