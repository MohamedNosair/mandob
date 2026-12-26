export interface CompressedPhoto {
  blob: Blob
  thumb_blob: Blob
  mime: 'image/webp' | 'image/jpeg'
  size_bytes: number
  width: number
  height: number
  sha256: string
  captured_at: string
}

const MAX_SIDE_PX = 1600
const THUMB_SIDE_PX = 240
const QUALITY = 0.75

/** Shrinks to fit the limit, keeping proportions. Never enlarges. */
export function fitWithin(width: number, height: number, maxSide: number): { width: number; height: number } {
  const ratio = Math.min(1, maxSide / Math.max(width, height))
  return { width: Math.round(width * ratio), height: Math.round(height * ratio) }
}

/** Runs in a worker. Drawing the picture again also drops its EXIF data, including the hidden GPS position. */
export async function compressPhoto(file: Blob): Promise<CompressedPhoto> {
  const bitmap = await createImageBitmap(file)

  try {
    const size = fitWithin(bitmap.width, bitmap.height, MAX_SIDE_PX)
    const blob = await draw(bitmap, size)

    return {
      blob,
      thumb_blob: await draw(bitmap, fitWithin(bitmap.width, bitmap.height, THUMB_SIDE_PX)),
      mime: blob.type as CompressedPhoto['mime'],
      size_bytes: blob.size,
      ...size,
      sha256: await sha256(blob),
      captured_at: new Date().toISOString(),
    }
  } finally {
    bitmap.close()
  }
}

async function draw(bitmap: ImageBitmap, { width, height }: { width: number; height: number }): Promise<Blob> {
  const canvas = new OffscreenCanvas(width, height)
  const context = canvas.getContext('2d')
  if (!context) throw new Error('This browser cannot draw pictures')
  context.drawImage(bitmap, 0, 0, width, height)

  const webp = await canvas.convertToBlob({ type: 'image/webp', quality: QUALITY })
  // A browser without WebP support answers with a PNG, which is far larger.
  return webp.type === 'image/webp' ? webp : canvas.convertToBlob({ type: 'image/jpeg', quality: QUALITY })
}

async function sha256(blob: Blob): Promise<string> {
  const digest = await crypto.subtle.digest('SHA-256', await blob.arrayBuffer())
  return Array.from(new Uint8Array(digest), (byte) => byte.toString(16).padStart(2, '0')).join('')
}
