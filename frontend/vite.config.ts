/// <reference types="vitest/config" />
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import tailwindcss from '@tailwindcss/vite';
import { VitePWA } from 'vite-plugin-pwa';

// L'app est servie par Laravel sous /app : on compile directement dans backend/public/app.
export default defineConfig({
  base: '/app/',
  plugins: [
    react(),
    tailwindcss(),
    VitePWA({
      registerType: 'autoUpdate',
      injectRegister: 'auto',
      includeAssets: ['icon.svg'],
      manifest: {
        name: 'Trust Learning',
        short_name: 'Trust Learning',
        description: 'Préparation au TCF Canada, objectif NCLC 7',
        lang: 'fr',
        start_url: '/app/',
        scope: '/app/',
        display: 'standalone',
        background_color: '#FFFFFF',
        theme_color: '#0D5B82',
        icons: [{ src: 'icon.svg', sizes: 'any', type: 'image/svg+xml', purpose: 'any' }],
      },
      workbox: {
        navigateFallback: '/app/index.html',
        navigateFallbackAllowlist: [/^\/app\//],
      },
    }),
  ],
  build: {
    outDir: '../backend/public/app',
    emptyOutDir: true,
    // manifest.json : le site public (Blade) y lit le nom versionné de sa feuille de style site.css.
    manifest: 'manifest.json',
    rollupOptions: {
      input: { index: 'index.html', site: 'src/styles/site.css' },
    },
  },
  server: {
    proxy: { '/api': 'http://localhost:8000', '/sanctum': 'http://localhost:8000' },
  },
  test: {
    environment: 'jsdom',
    globals: true,
    setupFiles: ['./tests/setup.ts'],
    css: false,
  },
});
