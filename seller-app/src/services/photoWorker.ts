import type { CompressedPhoto } from './photoCompression'
import PhotoWorker from '@/workers/photo.worker?worker'

type Reply = { photo: CompressedPhoto } | { error: string }

/** Compresses off the main thread, so a slow phone does not freeze. The worker's memory is freed after each photo. */
export function compressInWorker(file: Blob): Promise<CompressedPhoto> {
  const worker = new PhotoWorker()

  return new Promise<CompressedPhoto>((resolve, reject) => {
    worker.onmessage = ({ data }: MessageEvent<Reply>) => ('photo' in data ? resolve(data.photo) : reject(new Error(data.error)))
    worker.onerror = (event) => reject(new Error(event.message))
    worker.postMessage(file)
  }).finally(() => worker.terminate())
}
