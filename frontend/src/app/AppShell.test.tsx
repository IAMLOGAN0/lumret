import { act, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import axe from 'axe-core';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { RAIL_STORAGE_KEY } from '../modules/preferences/rail';
import { THEME_STORAGE_KEY } from '../modules/preferences/theme';
import { setSystemDark } from '../test/matchMedia';
import { jsonResponse, renderApp } from '../test/renderApp';

beforeEach(() => {
  vi.stubGlobal(
    'fetch',
    vi.fn(() => Promise.resolve(jsonResponse(200, { status: 'ok', checks: { database: 'ok', redis: 'ok' } }))),
  );
});

async function expectNoAxeViolations(container: HTMLElement): Promise<void> {
  const results = await axe.run(container, { rules: { 'color-contrast': { enabled: false } } });
  expect(results.violations.map((v) => `${v.id}: ${v.help}`)).toEqual([]);
}

describe('app shell', () => {
  it('renders landmarks, skip link and navigation', async () => {
    await renderApp();

    expect(screen.getByRole('banner')).toBeInTheDocument();
    expect(screen.getByRole('navigation', { name: 'Main navigation' })).toBeInTheDocument();
    expect(screen.getByRole('main')).toHaveAttribute('id', 'main-content');
    expect(screen.getByRole('link', { name: 'Skip to main content' })).toHaveAttribute('href', '#main-content');
    expect(screen.getByRole('heading', { level: 1, name: 'Overview' })).toBeInTheDocument();
  });

  it('has no axe violations in light and dark theme', async () => {
    const { container } = await renderApp();
    await screen.findByText('All systems are operational.');
    await expectNoAxeViolations(container);

    await userEvent.selectOptions(screen.getByRole('combobox', { name: 'Theme' }), 'dark');
    await expectNoAxeViolations(container);
  });

  it('renders in every UI language', async () => {
    for (const [locale, nav] of [['de', 'Hauptnavigation'], ['cs', 'Hlavní navigace'], ['hu', 'Fő navigáció']] as const) {
      const view = await renderApp(locale);
      expect(screen.getByRole('navigation', { name: nav })).toBeInTheDocument();
      view.unmount();
    }
  });
});

describe('theme preference in the shell (F-008)', () => {
  it('follows the system by default and reacts to system changes', async () => {
    await renderApp();
    expect(document.documentElement.dataset['theme']).toBe('light');

    act(() => {
      setSystemDark(true);
    });
    expect(document.documentElement.dataset['theme']).toBe('dark');
  });

  it('applies and persists an explicit choice that overrides the system', async () => {
    setSystemDark(true);
    await renderApp();

    await userEvent.selectOptions(screen.getByRole('combobox', { name: 'Theme' }), 'light');

    expect(document.documentElement.dataset['theme']).toBe('light');
    expect(window.localStorage.getItem(THEME_STORAGE_KEY)).toBe('light');
  });

  it('restores the stored choice on the next visit', async () => {
    window.localStorage.setItem(THEME_STORAGE_KEY, 'dark');
    await renderApp();

    expect(screen.getByRole('combobox', { name: 'Theme' })).toHaveValue('dark');
    expect(document.documentElement.dataset['theme']).toBe('dark');
  });
});

describe('menu rail (F-008)', () => {
  it('collapses and expands by keyboard, exposing state to assistive technology', async () => {
    await renderApp();
    const toggle = screen.getByRole('button', { name: 'Collapse menu' });
    expect(toggle).toHaveAttribute('aria-expanded', 'true');
    expect(toggle).toHaveAttribute('aria-controls', 'main-navigation');

    toggle.focus();
    await userEvent.keyboard('{Enter}');

    const expand = screen.getByRole('button', { name: 'Expand menu' });
    expect(expand).toHaveAttribute('aria-expanded', 'false');
    expect(window.localStorage.getItem(RAIL_STORAGE_KEY)).toBe('collapsed');

    // Collapsed: the label is visually hidden but the link keeps its accessible name.
    const nav = screen.getByRole('navigation', { name: 'Main navigation' });
    expect(within(nav).getByRole('link', { name: 'Overview' })).toBeInTheDocument();

    await userEvent.keyboard(' ');
    expect(screen.getByRole('button', { name: 'Collapse menu' })).toHaveAttribute('aria-expanded', 'true');
    expect(window.localStorage.getItem(RAIL_STORAGE_KEY)).toBe('expanded');
  });

  it('restores a collapsed rail on the next visit', async () => {
    window.localStorage.setItem(RAIL_STORAGE_KEY, 'collapsed');
    await renderApp();

    expect(screen.getByRole('button', { name: 'Expand menu' })).toHaveAttribute('aria-expanded', 'false');
  });
});
