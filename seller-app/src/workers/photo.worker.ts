import { compressPhoto } from '@/services/photoCompression'

self.onmessage = async ({ data }: MessageEvent<Blob>) => {
  try {
    self.postMessage({ photo: await compressPhoto(data) })
  } catch (error) {
    self.postMessage({ error: String(error) })
  }
}
