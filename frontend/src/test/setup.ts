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
