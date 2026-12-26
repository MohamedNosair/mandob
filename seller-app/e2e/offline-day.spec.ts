import { mkdtempSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { chromium, expect, test, type BrowserContext, type Page } from '@playwright/test'

/** The check of docs/PLAN.md, section 1.1: a full day without internet, a restart in the middle, then everything arrives once. */
const SALES = Number(process.env.SALES ?? 50)
const APP_URL = process.env.APP_URL ?? 'https://localhost:4173'
const TAP_TIMEOUT_MS = 15_000
const UPLOAD_TIMEOUT_MS = 5 * 60_000

interface InvoicePage {
  data: { device_number: string; missing_photos: number }[]
  meta: { last_page: number }
}

const required = (name: string): string => {
  const value = process.env[name]
  if (!value) throw new Error(`Set ${name}`)
  return value
}

const profile = mkdtempSync(join(tmpdir(), 'mandoob-e2e-'))

async function openPhone(isOffline: boolean): Promise<[BrowserContext, Page]> {
  const context = await chromium.launchPersistentContext(profile, {
    channel: 'chrome',
    ignoreHTTPSErrors: true,
    args: ['--ignore-certificate-errors'], // the local certificate; the service worker needs it too
    locale: 'ar-EG',
    viewport: { width: 360, height: 740 },
    isMobile: true,
    hasTouch: true,
    geolocation: { latitude: 30.0444, longitude: 31.2357, accuracy: 18 },
    permissions: ['geolocation'],
  })
  context.setDefaultTimeout(TAP_TIMEOUT_MS)
  await context.setOffline(isOffline)
  const page = await context.newPage()
  await page.goto(APP_URL)
  return [context, page]
}

async function takePhoto(page: Page, photo: Buffer): Promise<void> {
  await page.locator('input[type=file]').setInputFiles({ name: 'camera.jpg', mimeType: 'image/jpeg', buffer: photo })
  await page.locator('main img').waitFor()
  await page.locator('footer button').click()
}

async function sell(page: Page, photo: Buffer): Promise<string> {
  const next = page.locator('footer button')
  await page.goto(`${APP_URL}/invoices/new`)
  await page.getByText('كشك المحطة').click()
  await page.locator('button[aria-label="زوّد"]:enabled').first().click() // the first product still in stock
  await next.click()
  await next.click()
  const number = await page.getByText(/^D\d+-\d{6}$/).innerText()
  await takePhoto(page, photo)
  await expect(page.getByText('صورة المكان').first()).toBeVisible()
  await takePhoto(page, photo)
  await next.click()
  await page.getByText('الفاتورة اتحفظت على الموبايل').waitFor()
  return number
}

/** The server stores the first upload, but the phone never hears back, so it has to send it again. */
async function loseFirstAnswer(page: Page): Promise<() => number> {
  let stored = 0
  await page.route('**/api/v1/sync/invoices', async (route) => {
    if (stored > 0) return route.fallback()
    const answer = await route.fetch()
    if (answer.ok()) stored = answer.status()
    await route.abort('connectionreset')
  })
  return () => stored
}

async function adminApi<T>(path: string, token?: string, body?: object): Promise<T> {
  const response = await fetch(`${process.env.API_URL ?? 'http://127.0.0.1:8000'}/api/v1/${path}`, {
    method: body ? 'POST' : 'GET',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token && { Authorization: `Bearer ${token}` }) },
    body: body ? JSON.stringify(body) : undefined,
  })
  expect(response.ok, `${path}: ${response.status}`).toBe(true)
  return (await response.json()) as T
}

/** Every invoice the server holds, by the number written on its paper. */
async function invoicesOnServer(): Promise<Map<string, { missing_photos: number; count: number }>> {
  const credentials = { phone: required('ADMIN_PHONE'), password: required('ADMIN_PASSWORD') }
  const { token } = (await adminApi<{ data: { token: string } }>('auth/admin-login', undefined, credentials)).data
  const found = new Map<string, { missing_photos: number; count: number }>()
  for (let page = 1, last = 1; page <= last; page++) {
    const { data, meta } = await adminApi<InvoicePage>(`admin/invoices?page=${page}`, token)
    last = meta.last_page
    for (const { device_number, missing_photos } of data) found.set(device_number, { missing_photos, count: (found.get(device_number)?.count ?? 0) + 1 })
  }
  return found
}

test(`${SALES} sales without internet all arrive, once and with their photos`, async () => {
  let [context, page] = await openPhone(false)
  await page.locator('input[type=tel]').fill(required('SELLER_PHONE'))
  await page.locator('input[type=password]').fill(required('SELLER_PASSWORD'))
  await page.locator('button[type=submit]').click()
  await page.getByText('آخر تحديث:').waitFor()
  await page.getByText('التطبيق جاهز يشتغل من غير نت').waitFor()
  const photo = await page.screenshot({ type: 'jpeg', scale: 'device' })
  await context.close()

  const numbers: string[] = []
  ;[context, page] = await openPhone(true)
  for (let index = 0; index < SALES; index++) {
    if (index === Math.floor(SALES / 2)) {
      await context.close()
      ;[context, page] = await openPhone(true)
    }
    numbers.push(await sell(page, photo))
  }
  expect(new Set(numbers).size).toBe(SALES)

  await page.goto(`${APP_URL}/sync`)
  await expect(page.locator('dd').first()).toHaveText(String(SALES))
  const lostAnswer = await loseFirstAnswer(page)
  await context.setOffline(false)
  await page.getByText('مفيش حاجة مستنية تترفع').waitFor({ timeout: UPLOAD_TIMEOUT_MS })
  expect(lostAnswer(), 'an upload was stored without an answer').toBe(200)
  await context.close()

  const stored = await invoicesOnServer()
  expect(numbers.map((number) => stored.get(number))).toEqual(numbers.map(() => ({ missing_photos: 0, count: 1 })))
})
