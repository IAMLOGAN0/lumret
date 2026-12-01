/// <reference types="vitest/config" />
import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

// Staff SPA. In development `/api` and `/health` are proxied to the local API (01-T6 publishes it on 58080).
export default defineConfig({
  plugins: [react()],
  server: {
    port: 55173,
    strictPort: true,
    host: '127.0.0.1',
    proxy: {
      '/api': 'http://127.0.0.1:58080',
      '/health': 'http://127.0.0.1:58080',
    },
  },
  build: {
    target: 'es2022',
    sourcemap: true,
  },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: ['./src/test/setup.ts'],
    restoreMocks: true,
    passWithNoTests: false,
    // CSS is stubbed in tests except the tokens, whose contrast is verified (src/design-system/contrast.test.ts).
    css: { include: [/tokens\.css/] },
  },
});
