/// <reference types="vitest/config" />
import { defineConfig } from 'vite';

// Output goes to the backend's public folder; Blade reads the manifest (App\Kernel\Runtime\RuntimeAssets).
// Respondent devices can be old: target ES2020, no framework, no polyfills by default.
export default defineConfig({
  publicDir: false,
  build: {
    target: 'es2020',
    outDir: '../backend/public/runtime',
    emptyOutDir: true,
    manifest: true,
    sourcemap: true,
    rolldownOptions: {
      input: { runtime: 'src/main.ts' },
    },
  },
  test: {
    environment: 'jsdom',
    globals: true,
    restoreMocks: true,
  },
});
