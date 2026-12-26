import { defineConfig } from '@playwright/test'

/** Runs against the built app and a real backend; see "Before a release" in the README. */
export default defineConfig({
  testDir: 'e2e',
  outputDir: 'e2e-results',
  // A whole day of sales, taps and photos included.
  timeout: 15 * 60_000,
  retries: 0,
  reporter: 'list',
})
