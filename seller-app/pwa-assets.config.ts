import { defineConfig, minimal2023Preset } from '@vite-pwa/assets-generator/config'

const BRAND = '#12433c'

export default defineConfig({
  preset: {
    ...minimal2023Preset,
    transparent: { ...minimal2023Preset.transparent, sizes: [192, 512] },
    maskable: { sizes: [192, 512], padding: 0.2, resizeOptions: { background: BRAND } },
    apple: { sizes: [180], padding: 0.1, resizeOptions: { background: BRAND } },
  },
  images: ['public/icons/icon.svg'],
})
