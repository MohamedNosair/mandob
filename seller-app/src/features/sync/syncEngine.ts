import { pullRouteData } from './pullRouteData'
import { pushInvoices } from './pushInvoices'
import type { SyncApi } from './syncApi'
import type { MandoobDatabase } from '@/db/database'

const LOCK_NAME = 'mandoob-sync'

let running: Promise<void> | null = null

/** One sync at a time, across tabs too. A call during a running sync joins it. */
export function syncNow(db: MandoobDatabase, api: SyncApi): Promise<void> {
  running ??= withLock(async () => {
    // Sales first: the stock that comes back then already counts them.
    await pushInvoices(db, api)
    await pullRouteData(db, api)
  }).finally(() => {
    running = null
  })

  return running
}

async function withLock(work: () => Promise<void>): Promise<void> {
  if (!navigator.locks) return work()

  await navigator.locks.request(LOCK_NAME, work)
}
