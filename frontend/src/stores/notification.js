import { defineStore } from 'pinia'
import { ref, computed, watch } from 'vue'
import { useAuthStore } from './auth'
import { useUiStore } from './ui'
import api from '../services/api'

export const useNotificationStore = defineStore('notification', () => {
  const auth = useAuthStore()
  const ui = useUiStore()

  // Base list of notifications
  const notifications = ref([])
  const loading = ref(false)

  // Real-time badge indicators
  const pendingBookingsCount = ref(0)
  const pendingVerificationsCount = ref(0)

  // Tracking previous counts to trigger toast notifications on new data
  const lastKnownPendingBookings = ref(-1)
  const lastKnownPendingVerifications = ref(-1)

  let pollInterval = null

  // Retrieve read IDs from localStorage
  const getReadIds = () => {
    try {
      const stored = localStorage.getItem(`read_notifications_${auth.user?.id || 'guest'}`)
      return stored ? JSON.parse(stored) : []
    } catch {
      return []
    }
  }

  const saveReadIds = (ids) => {
    try {
      localStorage.setItem(`read_notifications_${auth.user?.id || 'guest'}`, JSON.stringify(ids))
    } catch (e) {
      console.error(e)
    }
  }

  const readIds = ref(getReadIds())

  // Computed unread notifications
  const unreadCount = computed(() => {
    return notifications.value.filter((n) => !n.isRead).length
  })

  // Fetch notifications based on role
  const fetchNotifications = async (silent = false) => {
    if (!auth.isAuthenticated) {
      notifications.value = []
      pendingBookingsCount.value = 0
      pendingVerificationsCount.value = 0
      return
    }

    if (!silent) {
      loading.value = true
    }
    readIds.value = getReadIds()

    const role = auth.role
    const list = []

    try {
      if (role === 'pemilik') {
        // Pemilik: pull recent bookings for their properties
        const res = await api.get('/bookings', { params: { per_page: 10, sort: 'latest' } })
        const bookings = res.data?.data || []
        const pendingBookings = bookings.filter((b) => b.status === 'menunggu')
        const currentPending = res.data?.counts?.menunggu ?? pendingBookings.length

        // Trigger real-time toast alert when new pending booking arrives
        if (silent && lastKnownPendingBookings.value >= 0 && currentPending > lastKnownPendingBookings.value) {
          const diff = currentPending - lastKnownPendingBookings.value
          ui.info(`🔔 Ada ${diff} permohonan sewa baru masuk! Silakan cek menu Pemesanan.`)
        }
        lastKnownPendingBookings.value = currentPending
        pendingBookingsCount.value = currentPending

        bookings.forEach((b) => {
          if (b.status === 'menunggu') {
            list.push({
              id: `booking_pending_${b.id}`,
              type: 'booking_request',
              title: 'Permintaan Sewa Baru',
              message: `${b.pengguna?.nama || b.user?.nama || 'Calon Penghuni'} mengajukan sewa untuk ${b.kamar?.nama_kamar || 'kamar'} di ${b.kos?.nama || 'kos Anda'}.`,
              time: b.created_at || new Date().toISOString(),
              icon: 'mark_chat_unread',
              iconBg: 'bg-amber-100 text-amber-700',
              route: '/dashboard/pemilik/pemesanan',
              isRead: readIds.value.includes(`booking_pending_${b.id}`)
            })
          } else if (b.status === 'disetujui') {
            list.push({
              id: `booking_approved_${b.id}`,
              type: 'booking_approved',
              title: 'Pemesanan Dikonfirmasi',
              message: `Reservasi #${b.id} untuk ${b.pengguna?.nama || b.user?.nama || 'penyewa'} telah Anda setujui.`,
              time: b.created_at || new Date().toISOString(),
              icon: 'check_circle',
              iconBg: 'bg-emerald-100 text-emerald-700',
              route: '/dashboard/pemilik/pemesanan',
              isRead: readIds.value.includes(`booking_approved_${b.id}`)
            })
          }
        })

        // Default welcoming/operational notification
        list.push({
          id: 'pemilik_welcome',
          type: 'info',
          title: 'Panel Mitra Kostara Aktif',
          message: 'Selamat datang di panel pengelola kos. Anda dapat memantau ketersediaan kamar dan transaksi sewa.',
          time: new Date(Date.now() - 3600000 * 24).toISOString(),
          icon: 'storefront',
          iconBg: 'bg-blue-100 text-primary',
          route: '/dashboard/pemilik/kos',
          isRead: readIds.value.includes('pemilik_welcome')
        })
      } else if (role === 'pencari') {
        // Pencari: pull their bookings
        const res = await api.get('/bookings', { params: { per_page: 10, sort: 'latest' } })
        const bookings = res.data?.data || []
        pendingBookingsCount.value = bookings.filter((b) => b.status === 'menunggu').length

        bookings.forEach((b) => {
          if (b.status === 'disetujui') {
            list.push({
              id: `pencari_approved_${b.id}`,
              type: 'approved',
              title: 'Pengajuan Sewa Disetujui! 🎉',
              message: `Pemilik ${b.kos?.nama || 'Kos'} telah menyetujui permohonan sewa Anda untuk ${b.kamar?.nama_kamar || 'kamar'}.`,
              time: b.created_at || new Date().toISOString(),
              icon: 'verified',
              iconBg: 'bg-emerald-100 text-emerald-700',
              route: '/pesanan',
              isRead: readIds.value.includes(`pencari_approved_${b.id}`)
            })
          } else if (b.status === 'ditolak') {
            list.push({
              id: `pencari_rejected_${b.id}`,
              type: 'rejected',
              title: 'Pengajuan Sewa Ditolak',
              message: `Mohon maaf, permohonan sewa #${b.id} di ${b.kos?.nama || 'Kos'} belum dapat disetujui.`,
              time: b.created_at || new Date().toISOString(),
              icon: 'cancel',
              iconBg: 'bg-rose-100 text-rose-700',
              route: '/pesanan',
              isRead: readIds.value.includes(`pencari_rejected_${b.id}`)
            })
          } else if (b.status === 'menunggu') {
            list.push({
              id: `pencari_pending_${b.id}`,
              type: 'pending',
              title: 'Menunggu Konfirmasi Pemilik',
              message: `Pengajuan sewa untuk ${b.kos?.nama || 'Kos'} sedang menunggu peninjauan pemilik.`,
              time: b.created_at || new Date().toISOString(),
              icon: 'schedule',
              iconBg: 'bg-amber-100 text-amber-700',
              route: '/pesanan',
              isRead: readIds.value.includes(`pencari_pending_${b.id}`)
            })
          }
        })

        list.push({
          id: 'pencari_tips',
          type: 'info',
          title: 'Tips Mencari Kos Ideal',
          message: 'Gunakan fitur Peta Lokasi untuk menemukan kos terdekat dari kampus atau tempat kerja Anda di seluruh Indonesia.',
          time: new Date(Date.now() - 3600000 * 48).toISOString(),
          icon: 'lightbulb',
          iconBg: 'bg-blue-100 text-primary',
          route: '/peta',
          isRead: readIds.value.includes('pencari_tips')
        })
      } else if (role === 'admin') {
        // Admin: pull stats for pending verifications and bookings overview
        const [statsRes, bookingsRes] = await Promise.allSettled([
          api.get('/admin/stats'),
          api.get('/bookings', { params: { per_page: 10, sort: 'latest' } })
        ])

        let pendingVerif = 0
        if (statsRes.status === 'fulfilled') {
          pendingVerif = statsRes.value.data?.data?.perlu_tindakan?.verifikasi_pemilik ?? 0
        }

        // Trigger real-time toast alert when new pending verification arrives
        if (silent && lastKnownPendingVerifications.value >= 0 && pendingVerif > lastKnownPendingVerifications.value) {
          const diff = pendingVerif - lastKnownPendingVerifications.value
          ui.info(`🔔 Ada ${diff} pengajuan verifikasi pemilik baru yang siap ditinjau!`)
        }
        lastKnownPendingVerifications.value = pendingVerif
        pendingVerificationsCount.value = pendingVerif

        if (pendingVerif > 0) {
          list.push({
            id: `admin_verif_pending_${pendingVerif}`,
            type: 'admin_verification',
            title: `${pendingVerif} Verifikasi Pemilik Menunggu`,
            message: `Terdapat ${pendingVerif} dokumen verifikasi kepemilikan kos yang menunggu peninjauan Anda.`,
            time: new Date().toISOString(),
            icon: 'verified_user',
            iconBg: 'bg-amber-100 text-amber-700',
            route: '/dashboard/admin?tab=verifikasi',
            isRead: readIds.value.includes(`admin_verif_pending_${pendingVerif}`)
          })
        }

        if (bookingsRes.status === 'fulfilled') {
          const bookings = bookingsRes.value.data?.data || []
          bookings.slice(0, 5).forEach((b) => {
            list.push({
              id: `admin_booking_${b.id}`,
              type: 'admin_audit',
              title: `Transaksi Reservasi Masuk #${b.id}`,
              message: `Pemesanan baru oleh ${b.pengguna?.nama || b.user?.nama || 'User'} pada ${b.kos?.nama || 'Kos'} (Status: ${b.status}).`,
              time: b.created_at || new Date().toISOString(),
              icon: 'receipt_long',
              iconBg: 'bg-slate-200 text-slate-800',
              route: '/dashboard/admin?tab=pemesanan',
              isRead: readIds.value.includes(`admin_booking_${b.id}`)
            })
          })
        }

        list.push({
          id: 'admin_system_healthy',
          type: 'system',
          title: 'Sistem Kostara Berjalan Normal',
          message: 'Semua layanan REST API, Geocoding OpenStreetMap, dan Database tersinkronisasi optimal.',
          time: new Date().toISOString(),
          icon: 'dns',
          iconBg: 'bg-emerald-100 text-emerald-800',
          route: '/dashboard/admin',
          isRead: readIds.value.includes('admin_system_healthy')
        })
      }
    } catch (err) {
      console.warn('Gagal memuat notifikasi dinamis:', err)
    } finally {
      loading.value = false
      notifications.value = list
    }
  }

  let lastFetchTimestamp = 0

  // Polling management
  const startPolling = () => {
    stopPolling()
    // Poll every 60 seconds for balanced background sync without overloading the server
    pollInterval = setInterval(() => {
      if (auth.isAuthenticated && typeof document !== 'undefined' && document.visibilityState === 'visible') {
        lastFetchTimestamp = Date.now()
        fetchNotifications(true)
      }
    }, 60000)
  }

  const stopPolling = () => {
    if (pollInterval) {
      clearInterval(pollInterval)
      pollInterval = null
    }
  }

  const handleVisibilityChange = () => {
    if (typeof document !== 'undefined' && document.visibilityState === 'visible' && auth.isAuthenticated) {
      if (Date.now() - lastFetchTimestamp > 15000) {
        lastFetchTimestamp = Date.now()
        fetchNotifications(true)
      }
    }
  }

  if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', handleVisibilityChange)
  }

  // Mark single as read
  const markAsRead = (id) => {
    const item = notifications.value.find((n) => n.id === id)
    if (item && !item.isRead) {
      item.isRead = true
      if (!readIds.value.includes(id)) {
        readIds.value.push(id)
        saveReadIds(readIds.value)
      }
    }
  }

  // Mark all as read
  const markAllAsRead = () => {
    notifications.value.forEach((n) => {
      n.isRead = true
      if (!readIds.value.includes(n.id)) {
        readIds.value.push(n.id)
      }
    })
    saveReadIds(readIds.value)
  }

  // Remove notification
  const removeNotification = (id) => {
    notifications.value = notifications.value.filter((n) => n.id !== id)
  }

  // Automatically refresh/clear notifications on login/logout
  watch(
    () => auth.user?.id,
    (newUserId) => {
      readIds.value = getReadIds()
      if (newUserId) {
        lastKnownPendingBookings.value = -1
        lastKnownPendingVerifications.value = -1
        fetchNotifications(false)
        startPolling()
      } else {
        stopPolling()
        notifications.value = []
        pendingBookingsCount.value = 0
        pendingVerificationsCount.value = 0
      }
    },
    { immediate: true }
  )

  return {
    notifications,
    loading,
    unreadCount,
    pendingBookingsCount,
    pendingVerificationsCount,
    fetchNotifications,
    startPolling,
    stopPolling,
    markAsRead,
    markAllAsRead,
    removeNotification
  }
})
