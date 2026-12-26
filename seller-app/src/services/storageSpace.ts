const LOW_SPACE_BYTES = 100 * 1024 * 1024

/** True when the browser has little room left for invoices and photos. */
export async function isStorageLow(storage: StorageManager | undefined = navigator.storage): Promise<boolean> {
  if (!storage?.estimate) return false

  const { quota, usage } = await storage.estimate()
  return quota !== undefined && usage !== undefined && quota - usage < LOW_SPACE_BYTES
}
