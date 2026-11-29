import { getActiveApiBaseUrl } from '../services/api'

export const DEFAULT_KOS_PHOTOS = [
  'https://lh3.googleusercontent.com/aida-public/AB6AXuBtAMGcNImL28Wkcksd1pB136MBTXtxAeUZZdLwny2E0TfcGGRkdrMA_JR6pVnktaHUu8Ffua13FdN3HdgZd29vhkeFDWM4WJtQJFMuZndi8o1HB2GXyn8ikhIgK45eAlZmqqiEVYkjMe7_m-Cvw0nxPY6cKLGKCrWp2Ch2dtBIlIqQb5pKjNVS1WaRhbnQPFyDftN7_uvVGXkv3Z_JUnsJpPxReDktVkZYw0eJ1YRW7caBLYvFdhslDw',
  'https://lh3.googleusercontent.com/aida-public/AB6AXuCOitClHgLDKT01wozYNVTlNFfj9k7oJNfa4q2kNrDk86lv3RxjjBUoPS6XVwSRz1fJt2Njq_q5ULmoPtKJ6tl88vke1gmGCs0RASAks5YEI7qsJO_F2vpf0H79xaVOLcj6daJIZt4_vYQD98RpawFS-fn8uc4Gg8SAZ6U1phc_LSoddYK5bxVMFELhOTo3bzl4rS6xJsZs6VtkRf6E9koZW5_wbWiwXvorevgASvvlZRP5P-63L62c2Q',
  'https://lh3.googleusercontent.com/aida-public/AB6AXuCq7lWrhImOr_FOsjNzINLkTN7b_5naoC4qeVNpyv6ugH4fnh9cc_IfxyVcenUHoVsykW_bUzYT96tFdwcpt9ghlRd6ji-wQjUfun67OQOq3T1S6XB2tOmVgvzykn_ra-KV7mRpZLQ09KBeHgpQj_rkik9wD8A8tT5piCUPOvWmwULPLmec2WUaeEHWcK2rVuT-D0jdYE8LleRBoUP8Vwlz6LcasWJw3DEPRxzciDC7dsnsgoobvasOfw',
  'https://lh3.googleusercontent.com/aida-public/AB6AXuBTwXv4Xzishf0BXTnGXeJGpf3six-aec8DUjhun4L1wAl49mDNbV4PPm9M7tACxaznDsA8efSHLFZXYg2Y2tqKbz4LG-PnJ_Izg77boMl0DFoZjIyMPJsP7f1m1TOy7WRSf9P9KWaENTrx0Q8oiX4WyyJUG--tFfpvnEr55wG2VWex3vG3bk3Oe7VB2DDfVDL3Hrqc01BGrDlFUw8nmuMIrr03zc8cscfCplekhP_8NAdixMSnIyhjFQ',
]

export function getBackendOrigin() {
  const apiUrl = typeof getActiveApiBaseUrl === 'function'
    ? getActiveApiBaseUrl()
    : (import.meta.env.VITE_API_URL || '')

  if (apiUrl && (apiUrl.startsWith('http://') || apiUrl.startsWith('https://'))) {
    return apiUrl.replace(/\/api\/v1\/?$/, '').replace(/\/+$/, '')
  }

  if (typeof window !== 'undefined' && window.location?.origin) {
    return window.location.origin
  }

  return ''
}

export function resolveImageUrl(url) {
  if (!url || typeof url !== 'string') return ''
  const trimmed = url.trim()
  if (!trimmed) return ''

  if (trimmed.startsWith('data:') || trimmed.startsWith('blob:')) {
    return trimmed
  }

  if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) {
    if (
      typeof window !== 'undefined' &&
      window.location?.protocol === 'https:' &&
      trimmed.startsWith('http://') &&
      trimmed.includes(window.location.host)
    ) {
      return trimmed.replace(/^http:\/\//i, 'https://')
    }
    return trimmed
  }

  const origin = getBackendOrigin()
  const normalizedPath = trimmed.startsWith('/') ? trimmed : `/${trimmed}`
  return origin ? `${origin}${normalizedPath}` : normalizedPath
}

export function getFallbackKosPhoto(id = 1) {
  const num = Number(id) || 1
  return DEFAULT_KOS_PHOTOS[Math.abs(num - 1) % DEFAULT_KOS_PHOTOS.length]
}

export function getKosThumbnail(kos) {
  if (!kos) return getFallbackKosPhoto(1)

  if (Array.isArray(kos.foto) && kos.foto.length > 0 && kos.foto[0]) {
    return resolveImageUrl(kos.foto[0])
  }

  if (typeof kos.foto === 'string' && kos.foto.trim()) {
    try {
      const parsed = JSON.parse(kos.foto)
      if (Array.isArray(parsed) && parsed.length > 0 && parsed[0]) {
        return resolveImageUrl(parsed[0])
      }
    } catch {
      return resolveImageUrl(kos.foto)
    }
  }

  if (kos.foto_utama) {
    return resolveImageUrl(kos.foto_utama)
  }

  return getFallbackKosPhoto(kos.id)
}
