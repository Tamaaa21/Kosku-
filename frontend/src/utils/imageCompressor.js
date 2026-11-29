const VALID_IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp']

/**
 * Load an image File into a drawable bitmap/image element with dimensions.
 * Uses createImageBitmap when available so EXIF orientation is preserved.
 */
async function loadDrawableImage(file) {
  if (typeof createImageBitmap === 'function') {
    try {
      const bitmap = await createImageBitmap(file)
      return {
        source: bitmap,
        width: bitmap.width,
        height: bitmap.height,
        cleanup: () => bitmap.close?.(),
      }
    } catch {
      // Fall through to HTMLImageElement loader
    }
  }

  return new Promise((resolve, reject) => {
    const objectUrl = URL.createObjectURL(file)
    const img = new Image()
    img.onload = () => {
      resolve({
        source: img,
        width: img.naturalWidth || img.width,
        height: img.naturalHeight || img.height,
        cleanup: () => URL.revokeObjectURL(objectUrl),
      })
    }
    img.onerror = () => {
      URL.revokeObjectURL(objectUrl)
      reject(new Error('Gagal membaca berkas gambar.'))
    }
    img.src = objectUrl
  })
}

function canvasToBlob(canvas, mimeType, quality) {
  return new Promise((resolve) => {
    canvas.toBlob((blob) => resolve(blob), mimeType, quality)
  })
}

/**
 * Validate, resize proportionally, and compress an image File to WebP before upload.
 *
 * @param {File} file
 * @param {Object} [options]
 * @param {number} [options.maxWidth=1440]
 * @param {number} [options.maxHeight=1440]
 * @param {number} [options.quality=0.82]
 * @param {number} [options.maxOutputBytes=2097152]
 * @returns {Promise<File>}
 */
export async function compressImageToWebp(file, options = {}) {
  if (!file) {
    throw new Error('Berkas gambar tidak ditemukan.')
  }

  const mime = (file.type || '').toLowerCase()
  if (!VALID_IMAGE_MIMES.includes(mime)) {
    throw new Error(`Berkas "${file.name}" tidak valid. Format harus JPG, PNG, atau WEBP.`)
  }

  const {
    maxWidth = 1440,
    maxHeight = 1440,
    quality = 0.82,
    maxOutputBytes = 2 * 1024 * 1024,
  } = options

  const loaded = await loadDrawableImage(file)

  try {
    const { source, width, height } = loaded

    if (!width || !height) {
      return file
    }

    // Skip re-encoding if already a compact WebP within target dimensions
    if (
      mime === 'image/webp' &&
      width <= maxWidth &&
      height <= maxHeight &&
      file.size <= Math.min(350 * 1024, maxOutputBytes)
    ) {
      return file
    }

    const scale = Math.min(1, maxWidth / width, maxHeight / height)
    const targetWidth = Math.max(1, Math.round(width * scale))
    const targetHeight = Math.max(1, Math.round(height * scale))

    const canvas = document.createElement('canvas')
    canvas.width = targetWidth
    canvas.height = targetHeight

    const ctx = canvas.getContext('2d')
    if (!ctx) {
      return file
    }

    ctx.imageSmoothingEnabled = true
    ctx.imageSmoothingQuality = 'high'
    ctx.drawImage(source, 0, 0, targetWidth, targetHeight)

    let targetMime = 'image/webp'
    let currentQuality = quality
    let blob = await canvasToBlob(canvas, targetMime, currentQuality)

    // Fallback to JPEG if the browser does not support WebP encoding
    if (!blob || blob.type !== 'image/webp') {
      targetMime = 'image/jpeg'
      blob = await canvasToBlob(canvas, targetMime, currentQuality)
    }

    // Step down quality if output still exceeds backend upload size limit
    while (blob && blob.size > maxOutputBytes && currentQuality > 0.45) {
      currentQuality = Math.max(0.42, currentQuality - 0.12)
      blob = await canvasToBlob(canvas, targetMime, currentQuality)
    }

    if (!blob) {
      return file
    }

    // If original WebP was smaller and already within max dimensions, keep original
    if (mime === 'image/webp' && scale === 1 && blob.size >= file.size && file.size <= maxOutputBytes) {
      return file
    }

    const extension = targetMime === 'image/webp' ? 'webp' : 'jpg'
    const baseName = (file.name || 'image').replace(/\.[^/.]+$/, '')
    const compressedFile = new File([blob], `${baseName}.${extension}`, {
      type: targetMime,
      lastModified: Date.now(),
    })

    if (compressedFile.size > maxOutputBytes) {
      const sizeMb = (compressedFile.size / (1024 * 1024)).toFixed(2)
      const limitMb = (maxOutputBytes / (1024 * 1024)).toFixed(0)
      throw new Error(`Ukuran gambar setelah kompresi (${sizeMb}MB) masih melebihi batas ${limitMb}MB.`)
    }

    return compressedFile
  } finally {
    loaded.cleanup?.()
  }
}
