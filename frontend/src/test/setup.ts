import '@testing-library/jest-dom/vitest';
import { cleanup } from '@testing-library/react';
import { afterEach, beforeEach, vi } from 'vitest';
import { setSystemDark } from './matchMedia';

beforeEach(() => {
  window.localStorage.clear();
  delete document.documentElement.dataset['theme'];
  setSystemDark(false);
});

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

// jsdom has no layout engine: the router's scroll restoration calls window.scrollTo, which jsdom only logs as
// "not implemented". A no-op keeps test output clean; scrolling itself is not under test.
window.scrollTo = (() => undefined);
