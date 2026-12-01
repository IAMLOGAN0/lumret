import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { readRailState, writeRailState, type RailState } from './rail';
import {
  applyTheme,
  readThemePreference,
  resolveTheme,
  systemPrefersDark,
  watchSystemTheme,
  writeThemePreference,
  type ResolvedTheme,
  type ThemePreference,
} from './theme';

interface Preferences {
  theme: ThemePreference;
  resolvedTheme: ResolvedTheme;
  setTheme: (theme: ThemePreference) => void;
  rail: RailState;
  toggleRail: () => void;
}

const PreferencesContext = createContext<Preferences | null>(null);

export function PreferencesProvider({ children }: { children: ReactNode }) {
  const [theme, setThemeState] = useState<ThemePreference>(() => readThemePreference(window.localStorage));
  const [prefersDark, setPrefersDark] = useState<boolean>(() => systemPrefersDark(window));
  const [rail, setRail] = useState<RailState>(() => readRailState(window.localStorage));

  const resolvedTheme = resolveTheme(theme, prefersDark);

  useEffect(() => watchSystemTheme(window, setPrefersDark), []);

  useEffect(() => {
    applyTheme(document.documentElement, resolvedTheme);
  }, [resolvedTheme]);

  const setTheme = useCallback((next: ThemePreference) => {
    setThemeState(next);
    writeThemePreference(window.localStorage, next);
  }, []);

  const toggleRail = useCallback(() => {
    setRail((current) => {
      const next: RailState = current === 'expanded' ? 'collapsed' : 'expanded';
      writeRailState(window.localStorage, next);
      return next;
    });
  }, []);

  const value = useMemo(
    () => ({ theme, resolvedTheme, setTheme, rail, toggleRail }),
    [theme, resolvedTheme, setTheme, rail, toggleRail],
  );

  return <PreferencesContext.Provider value={value}>{children}</PreferencesContext.Provider>;
}

export function usePreferences(): Preferences {
  const context = useContext(PreferencesContext);
  if (context === null) {
    throw new Error('usePreferences must be used inside <PreferencesProvider>');
  }
  return context;
}
