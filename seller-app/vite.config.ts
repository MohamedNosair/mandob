import { existsSync, readFileSync } from 'node:fs'
import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { VitePWA } from 'vite-plugin-pwa'
import { defineConfig } from 'vitest/config'
import { pwaOptions } from './pwa.config.ts'

const CERT = 'certs/dev.pem'
const KEY = 'certs/dev-key.pem'

// Geolocation, the camera and service workers need HTTPS on a phone. Create the files with `npm run certs`.
const https = existsSync(CERT) && existsSync(KEY) ? { cert: readFileSync(CERT), key: readFileSync(KEY) } : undefined

export default defineConfig({
  plugins: [vue(), tailwindcss(), VitePWA(pwaOptions)],
  resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
  server: {
    host: true,
    port: 5173,
    strictPort: true,
    https,
    // Same origin for the app and the API, so the phone needs one address and no CORS. `preview` inherits it.
    proxy: { '/api': process.env.API_URL ?? 'http://127.0.0.1:8000' },
  },
  preview: { port: 4173, strictPort: true },
  test: {
    environment: 'happy-dom',
    include: ['tests/**/*.test.ts'],
    setupFiles: ['tests/setup.ts'],
    env: { VITE_INVOICE_PHOTOS: 'on' },
  },
})
