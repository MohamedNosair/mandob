import { existsSync } from 'node:fs'
import type { ManifestOptions } from 'vite-plugin-pwa'
import { describe, expect, it } from 'vitest'
import { pwaOptions } from '../../pwa.config'

const manifest = pwaOptions.manifest as Partial<ManifestOptions>

describe('PWA manifest', () => {
  it('installs as a standalone portrait app', () => {
    expect(manifest).toMatchObject({ display: 'standalone', orientation: 'portrait', dir: 'rtl' })
  })

  it('has maskable icons, and every icon file exists', () => {
    const icons = manifest.icons ?? []

    expect(icons.filter((icon) => icon.purpose === 'maskable').map((icon) => icon.sizes)).toEqual(['192x192', '512x512'])
    expect(icons.filter((icon) => !existsSync(`public${icon.src}`))).toEqual([])
  })
})
