import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
  server: {
    port: 5174,
    strictPort: true,
    // Same origin for the panel and the API, so there is no CORS. `preview` inherits it.
    proxy: { '/api': process.env.API_URL ?? 'http://127.0.0.1:8000' },
  },
  preview: { port: 4174, strictPort: true },
  test: { environment: 'happy-dom', include: ['tests/**/*.test.ts'], setupFiles: ['tests/setup.ts'], env: { VITE_INVOICE_PHOTOS: 'on' } },
})
