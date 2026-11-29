// WCAG 2.2 AA contrast of the design tokens, per theme. axe cannot compute contrast in jsdom, so it is checked here.
import { describe, expect, it } from 'vitest';
import tokens from './tokens.css?raw';

function themeBlock(selector: string): Record<string, string> {
  const start = tokens.indexOf(selector);
  const body = tokens.slice(tokens.indexOf('{', start) + 1, tokens.indexOf('}', start));
  return Object.fromEntries([...body.matchAll(/--([\w-]+):\s*(#[0-9a-f]{6})/gi)].map((m) => [m[1] ?? '', m[2] ?? '']));
}

function luminance(hex: string): number {
  const channels = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
  const [r = 0, g = 0, b = 0] = channels.map((c) => (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4));
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function ratio(a: string, b: string): number {
  const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x) as [number, number];
  return (hi + 0.05) / (lo + 0.05);
}

// [foreground, background, minimum] — 4.5 for text, 3 for focus indicators and borders of error states.
const PAIRS: [string, string, number][] = [
  ['color-text', 'color-bg', 4.5],
  ['color-text', 'color-surface', 4.5],
  ['color-text', 'color-surface-raised', 4.5],
  ['color-text-muted', 'color-bg', 4.5],
  ['color-text-muted', 'color-surface', 4.5],
  ['color-primary-contrast', 'color-primary', 4.5],
  ['color-primary', 'color-bg', 4.5],
  ['color-danger', 'color-bg', 4.5],
  ['color-success', 'color-bg', 4.5],
  ['color-focus', 'color-bg', 3],
  ['color-focus', 'color-surface', 3],
];

describe.each([
  ['light', ":root,\n[data-theme='light']"],
  ['dark', "[data-theme='dark']"],
])('%s theme contrast', (_name, selector) => {
  const colours = themeBlock(selector);

  it('defines every colour used in the checks', () => {
    for (const [fg, bg] of PAIRS) {
      expect(colours[fg], fg).toMatch(/^#/);
      expect(colours[bg], bg).toMatch(/^#/);
    }
  });

  it.each(PAIRS)('%s on %s ≥ %s:1', (fg, bg, minimum) => {
    expect(ratio(colours[fg] ?? '#000000', colours[bg] ?? '#000000')).toBeGreaterThanOrEqual(minimum);
  });
});
