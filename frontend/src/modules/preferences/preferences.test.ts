import { describe, expect, it } from 'vitest';
import { RAIL_STORAGE_KEY, readRailState, writeRailState } from './rail';
import { readThemePreference, resolveTheme, THEME_STORAGE_KEY, writeThemePreference } from './theme';

const throwingStorage = {
  getItem: () => {
    throw new Error('denied');
  },
  setItem: () => {
    throw new Error('denied');
  },
};

describe('theme preference (F-008)', () => {
  it('defaults to system', () => {
    expect(readThemePreference(window.localStorage)).toBe('system');
  });

  it('round-trips a stored preference', () => {
    writeThemePreference(window.localStorage, 'dark');
    expect(window.localStorage.getItem(THEME_STORAGE_KEY)).toBe('dark');
    expect(readThemePreference(window.localStorage)).toBe('dark');
  });

  it.each(['', 'blue', 'DARK', 'null'])('falls back to system for invalid stored value %j', (value) => {
    window.localStorage.setItem(THEME_STORAGE_KEY, value);
    expect(readThemePreference(window.localStorage)).toBe('system');
  });

  it('survives unavailable storage', () => {
    expect(readThemePreference(throwingStorage)).toBe('system');
    expect(() => {
      writeThemePreference(throwingStorage, 'light');
    }).not.toThrow();
  });

  it('resolves system against the OS preference and keeps explicit choices', () => {
    expect(resolveTheme('system', true)).toBe('dark');
    expect(resolveTheme('system', false)).toBe('light');
    expect(resolveTheme('light', true)).toBe('light');
    expect(resolveTheme('dark', false)).toBe('dark');
  });
});

describe('menu rail preference (F-008)', () => {
  it('defaults to expanded and round-trips collapsed', () => {
    expect(readRailState(window.localStorage)).toBe('expanded');
    writeRailState(window.localStorage, 'collapsed');
    expect(window.localStorage.getItem(RAIL_STORAGE_KEY)).toBe('collapsed');
    expect(readRailState(window.localStorage)).toBe('collapsed');
  });

  it('treats unknown values and unavailable storage as expanded', () => {
    window.localStorage.setItem(RAIL_STORAGE_KEY, 'sideways');
    expect(readRailState(window.localStorage)).toBe('expanded');
    expect(readRailState(throwingStorage)).toBe('expanded');
  });
});
