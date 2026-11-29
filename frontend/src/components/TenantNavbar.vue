<template>
  <header
    class="fixed top-0 left-0 right-0 z-[1050] h-16 transition-all duration-300 ease-in-out"
    :class="
      isTransparent
        ? 'bg-transparent border-b border-transparent shadow-none'
        : 'bg-white/95 dark:bg-slate-900/95 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)] dark:shadow-[0_1px_12px_rgba(0,0,0,0.35)] border-b border-slate-100 dark:border-slate-800'
    "
  >
    <div class="h-16 max-w-7xl mx-auto px-margin flex items-center justify-between gap-2 sm:gap-space-md">
      <!-- Logo Brand (Kostara) - Hidden on Mobile when Search Bar is Active in Navbar -->
      <router-link
        to="/"
        class="items-center gap-2 group transition-all shrink-0"
        :class="shouldShowNavbarSearch ? 'hidden md:flex' : 'flex'"
      >
        <img
          :src="logoUrl"
          alt="Kostara Logo"
          class="w-9 h-9 object-contain group-hover:scale-105 transition-transform"
        />
        <div class="flex items-center text-xl font-extrabold tracking-tight transition-colors">
          <span :class="isTransparent ? 'text-[#017E91] drop-shadow-xs' : 'text-[#017E91]'">Kos</span>
          <span :class="isTransparent ? 'text-[#E68202] drop-shadow-xs' : 'text-[#E68202]'">tara</span>
        </div>
      </router-link>

      <!-- Center Area: Standard Navigation Menu OR Rukita Floating Search Bar on Scroll -->
      <div
        class="flex-1 flex items-center justify-center transition-all"
        :class="shouldShowNavbarSearch ? 'w-full max-w-full md:max-w-2xl px-0 sm:px-2' : 'max-w-2xl px-2'"
      >
        <transition
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="opacity-0 scale-95"
          enter-to-class="opacity-100 scale-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="opacity-0 scale-95"
          mode="out-in"
        >
          <!-- 1. Normal Desktop Navigation Menu (Visible when not scrolled) -->
          <nav v-if="!shouldShowNavbarSearch" class="hidden md:flex items-center gap-8">
            <router-link
              to="/"
              class="relative py-1 text-sm font-semibold transition-colors"
              :class="
                isTransparent
                  ? 'text-white font-bold'
                  : ($route.path === '/' ? 'text-primary dark:text-cyan-400 font-bold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white')
              "
            >
              <span>Beranda</span>
              <span
                v-if="$route.path === '/'"
                class="absolute -bottom-1 left-0 right-0 h-0.5 rounded-full"
                :class="isTransparent ? 'bg-amber-400' : 'bg-primary'"
              ></span>
            </router-link>

            <router-link
              to="/kos"
              class="relative py-1 text-sm font-medium transition-colors"
              :class="
                isTransparent
                  ? ($route.path === '/kos' ? 'text-white font-bold' : 'text-white/85 hover:text-white')
                  : ($route.path === '/kos' ? 'text-primary dark:text-cyan-400 font-bold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white')
              "
            >
              <span>Cari Kos</span>
              <span
                v-if="$route.path === '/kos'"
                class="absolute -bottom-1 left-0 right-0 h-0.5 rounded-full"
                :class="isTransparent ? 'bg-amber-400' : 'bg-primary'"
              ></span>
            </router-link>

            <router-link
              to="/peta"
              class="relative py-1 text-sm font-medium transition-colors"
              :class="
                isTransparent
                  ? ($route.path === '/peta' ? 'text-white font-bold' : 'text-white/85 hover:text-white')
                  : ($route.path === '/peta' ? 'text-primary dark:text-cyan-400 font-bold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white')
              "
            >
              <span>Peta Lokasi</span>
              <span
                v-if="$route.path === '/peta'"
                class="absolute -bottom-1 left-0 right-0 h-0.5 rounded-full"
                :class="isTransparent ? 'bg-amber-400' : 'bg-primary'"
              ></span>
            </router-link>

            <router-link
              v-if="auth.isAuthenticated"
              to="/pesanan"
              class="relative py-1 text-sm font-medium transition-colors flex items-center gap-1.5"
              :class="
                isTransparent
                  ? ($route.path.startsWith('/pesanan') ? 'text-white font-bold' : 'text-white/85 hover:text-white')
                  : ($route.path.startsWith('/pesanan') ? 'text-primary dark:text-cyan-400 font-bold' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white')
              "
            >
              <span>Pesanan</span>
              <span
                v-if="notificationStore.pendingBookingsCount > 0"
                class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-amber-500 text-slate-950 leading-tight shadow-xs animate-pulse"
              >
                {{ notificationStore.pendingBookingsCount }}
              </span>
              <span
                v-if="$route.path.startsWith('/pesanan')"
                class="absolute -bottom-1 left-0 right-0 h-0.5 rounded-full"
                :class="isTransparent ? 'bg-amber-400' : 'bg-primary'"
              ></span>
            </router-link>
          </nav>

          <!-- 2. Rukita Floating Search Bar (Appears when scrolled down on / or /kos) -->
          <div
            v-else
            class="flex items-center w-full max-w-xl bg-white dark:bg-slate-800 rounded-full border border-slate-200/90 dark:border-slate-700 shadow-sm hover:shadow-md transition-all duration-300 p-1 pl-3"
          >
            <!-- Search Text Input -->
            <div class="flex-1 flex items-center gap-2 min-w-0 pr-1 sm:pr-2">
              <PhMagnifyingGlass :size="16" weight="bold" class="text-primary dark:text-cyan-400 shrink-0" />
              <input
                v-model="navSearchQuery"
                @keydown.enter="executeNavbarSearch"
                type="text"
                placeholder="Cari lokasi, nama kos, atau kampus..."
                class="w-full text-xs font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 bg-transparent border-none outline-none focus:ring-0 p-0"
              />
              <button
                v-if="navSearchQuery"
                @click="navSearchQuery = ''; executeNavbarSearch()"
                type="button"
                class="p-0.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-full cursor-pointer"
                title="Hapus"
              >
                <PhX :size="12" weight="bold" />
              </button>
            </div>

            <!-- Divider -->
            <div class="hidden sm:block w-px h-5 bg-slate-200 dark:bg-slate-700 shrink-0"></div>

            <!-- Tipe Kos Popover Dropdown -->
            <div ref="navJenisDropdownRef" class="relative hidden sm:block">
              <button
                type="button"
                @click.stop="toggleNavDropdown('jenis')"
                class="flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer select-none"
                :class="{ 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400': navActiveDropdown === 'jenis' || navSelectedJenis }"
              >
                <span class="max-w-[85px] truncate">{{ getJenisLabel(navSelectedJenis) }}</span>
                <PhCaretDown
                  :size="11"
                  weight="bold"
                  class="text-slate-400 transition-transform duration-200 shrink-0"
                  :class="{ 'rotate-180 text-primary': navActiveDropdown === 'jenis' }"
                />
              </button>

              <!-- Popover Menu -->
              <transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="transform scale-95 opacity-0 -translate-y-1"
                enter-to-class="transform scale-100 opacity-100 translate-y-0"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="transform scale-100 opacity-100 translate-y-0"
                leave-to-class="transform scale-95 opacity-0 -translate-y-1"
              >
                <div
                  v-if="navActiveDropdown === 'jenis'"
                  class="absolute top-full left-1/2 -translate-x-1/2 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-100 p-1.5 z-[1070]"
                  @click.stop
                >
                  <div class="px-2.5 py-1 mb-1 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                    Tipe Hunian
                  </div>
                  <button
                    v-for="opt in jenisOptions"
                    :key="opt.val"
                    type="button"
                    @click.stop="selectNavJenis(opt.val)"
                    class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer text-left"
                    :class="navSelectedJenis === opt.val ? 'bg-primary/10 text-primary font-bold' : 'text-slate-700 hover:bg-slate-50'"
                  >
                    <span>{{ opt.val ? `Kos ${opt.label}` : 'Semua Tipe' }}</span>
                    <PhCheck v-if="navSelectedJenis === opt.val" :size="13" weight="bold" class="text-primary shrink-0" />
                  </button>
                </div>
              </transition>
            </div>

            <!-- Divider -->
            <div class="hidden sm:block w-px h-5 bg-slate-200 dark:bg-slate-700 shrink-0"></div>

            <!-- Budget Popover Dropdown -->
            <div ref="navPriceDropdownRef" class="relative hidden sm:block">
              <button
                type="button"
                @click.stop="toggleNavDropdown('price')"
                class="flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-full hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer select-none"
                :class="{ 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400': navActiveDropdown === 'price' || navSelectedPrice }"
              >
                <span class="max-w-[95px] truncate">{{ getPriceLabel(navSelectedPrice) }}</span>
                <PhCaretDown
                  :size="11"
                  weight="bold"
                  class="text-slate-400 transition-transform duration-200 shrink-0"
                  :class="{ 'rotate-180 text-primary': navActiveDropdown === 'price' }"
                />
              </button>

              <!-- Popover Menu -->
              <transition
                enter-active-class="transition duration-150 ease-out"
                enter-from-class="transform scale-95 opacity-0 -translate-y-1"
                enter-to-class="transform scale-100 opacity-100 translate-y-0"
                leave-active-class="transition duration-100 ease-in"
                leave-from-class="transform scale-100 opacity-100 translate-y-0"
                leave-to-class="transform scale-95 opacity-0 -translate-y-1"
              >
                <div
                  v-if="navActiveDropdown === 'price'"
                  class="absolute top-full right-0 mt-2 w-48 bg-white rounded-2xl shadow-xl border border-slate-100 p-1.5 z-[1070]"
                  @click.stop
                >
                  <div class="px-2.5 py-1 mb-1 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                    Rentang Budget
                  </div>
                  <button
                    v-for="opt in priceOptions"
                    :key="opt.val"
                    type="button"
                    @click.stop="selectNavPrice(opt.val)"
                    class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer text-left"
                    :class="navSelectedPrice === opt.val ? 'bg-primary/10 text-primary font-bold' : 'text-slate-700 hover:bg-slate-50'"
                  >
                    <span>{{ opt.label }}</span>
                    <PhCheck v-if="navSelectedPrice === opt.val" :size="13" weight="bold" class="text-primary shrink-0" />
                  </button>
                </div>
              </transition>
            </div>

            <!-- Submit Search Button (Teal Circular ala Rukita) -->
            <button
              type="button"
              @click="executeNavbarSearch"
              class="w-8 h-8 rounded-full bg-primary hover:bg-primary-hover text-white flex items-center justify-center shrink-0 shadow-xs cursor-pointer active:scale-95 transition-all ml-1"
              title="Cari Kos"
            >
              <PhMagnifyingGlass :size="14" weight="bold" />
            </button>
          </div>
        </transition>
      </div>

      <!-- Right Action / User Profile - Hidden on Mobile when Search Bar is Active in Navbar -->
      <div
        class="items-center gap-1.5 md:gap-2.5 shrink-0"
        :class="shouldShowNavbarSearch ? 'hidden md:flex' : 'flex'"
      >
        <!-- Dark Mode Toggle Button -->
        <DarkModeToggle :is-transparent="isTransparent" />

        <template v-if="auth.isAuthenticated">
          <!-- Notification Dropdown -->
          <NotificationDropdown />

          <!-- Profile Avatar Dropdown (Desktop Only) -->
          <div ref="profileDropdownRef" class="relative hidden md:block">
            <!-- Avatar Button (Avatar only, no user name) -->
            <button
              @click="isProfileDropdownOpen = !isProfileDropdownOpen"
              type="button"
              class="flex items-center justify-center p-0.5 rounded-full transition-all cursor-pointer focus:outline-none"
              :class="
                isTransparent
                  ? 'hover:ring-2 hover:ring-white/40 active:scale-95'
                  : 'hover:ring-2 hover:ring-primary/30 active:scale-95'
              "
              aria-label="Menu Profil Akun"
              title="Akun Saya"
            >
              <div
                class="w-9 h-9 rounded-full border-2 flex items-center justify-center font-bold text-xs uppercase overflow-hidden transition-all shadow-xs"
                :class="
                  isTransparent
                    ? 'bg-white/20 border-white/60 text-white backdrop-blur-xs'
                    : 'bg-primary/10 border-primary/30 text-primary'
                "
              >
                <img
                  v-if="auth.user?.foto"
                  :src="auth.user.foto"
                  :alt="auth.user?.nama"
                  class="w-full h-full object-cover"
                />
                <span v-else-if="auth.user?.nama" class="text-sm font-black">
                  {{ auth.user.nama.charAt(0).toUpperCase() }}
                </span>
                <PhUser v-else :size="18" weight="bold" />
              </div>
            </button>

            <!-- Dropdown Menu Card -->
            <transition
              enter-active-class="transition duration-150 ease-out"
              enter-from-class="transform scale-95 opacity-0"
              enter-to-class="transform scale-100 opacity-100"
              leave-active-class="transition duration-100 ease-in"
              leave-from-class="transform scale-100 opacity-100"
              leave-to-class="transform scale-95 opacity-0"
            >
              <div
                v-if="isProfileDropdownOpen"
                class="absolute right-0 mt-2.5 w-60 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-[1060] overflow-hidden text-left"
              >
                <!-- Mini User Info Header -->
                <div class="px-4 py-3 bg-gradient-to-br from-slate-50 to-blue-50/40 dark:from-slate-800/80 dark:to-slate-900 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
                  <div class="w-10 h-10 rounded-full bg-primary/10 text-primary border border-primary/20 flex items-center justify-center font-bold text-sm uppercase overflow-hidden shrink-0 shadow-2xs">
                    <img v-if="auth.user?.foto" :src="auth.user.foto" :alt="auth.user?.nama" class="w-full h-full object-cover" />
                    <span v-else-if="auth.user?.nama">{{ auth.user.nama.charAt(0).toUpperCase() }}</span>
                    <PhUser v-else :size="20" weight="bold" />
                  </div>
                  <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-900 truncate leading-tight">{{ auth.user?.nama }}</p>
                    <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ auth.user?.email }}</p>
                    <span class="inline-block mt-1 text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-100/80 text-blue-700">
                      Pencari Kos
                    </span>
                  </div>
                </div>

                <!-- Menu Items -->
                <div class="py-1">
                  <!-- 1. Profil Akun -->
                  <router-link
                    to="/profil"
                    @click="isProfileDropdownOpen = false"
                    class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition group"
                  >
                    <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center group-hover:bg-primary/10 group-hover:text-primary transition-colors">
                      <PhUser :size="16" weight="bold" />
                    </div>
                    <span>Profil Akun</span>
                  </router-link>

                  <!-- 2. Pesanan Saya -->
                  <router-link
                    to="/pesanan"
                    @click="isProfileDropdownOpen = false"
                    class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition group"
                  >
                    <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center group-hover:bg-primary/10 group-hover:text-primary transition-colors">
                      <PhReceipt :size="16" weight="bold" />
                    </div>
                    <span>Pesanan Saya</span>
                  </router-link>

                  <!-- 3. Kos Favorit -->
                  <router-link
                    to="/favorit"
                    @click="isProfileDropdownOpen = false"
                    class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition group"
                  >
                    <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center group-hover:bg-rose-50 group-hover:text-rose-600 transition-colors">
                      <PhHeart :size="16" weight="bold" />
                    </div>
                    <span class="flex-1">Kos Favorit</span>
                    <span
                      v-if="favoritesStore.count > 0"
                      class="px-1.5 py-0.2 text-[10px] font-bold bg-rose-500 text-white rounded-full"
                    >
                      {{ favoritesStore.count }}
                    </span>
                  </router-link>

                  <!-- 4. Pusat Bantuan & FAQ -->
                  <router-link
                    to="/faq"
                    @click="isProfileDropdownOpen = false"
                    class="flex items-center gap-3 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary transition group"
                  >
                    <div class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center group-hover:bg-primary/10 group-hover:text-primary transition-colors">
                      <PhQuestion :size="16" weight="bold" />
                    </div>
                    <span>Pusat Bantuan (FAQ)</span>
                  </router-link>
                </div>

                <!-- Divider -->
                <div class="border-t border-slate-100 my-1"></div>

                  <!-- 4. Logout Button -->
                <div class="px-1.5 py-0.5">
                  <button
                    @click="handleProfileLogout"
                    type="button"
                    class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer"
                  >
                    <div class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                      <PhSignOut :size="16" weight="bold" />
                    </div>
                    <span>Keluar (Logout)</span>
                  </button>
                </div>
              </div>
            </transition>
          </div>
        
        </template>

        <template v-else>
          <!-- Masuk / Daftar Pill Button (Desktop) -->
          <router-link
            to="/login"
            class="hidden md:inline-flex items-center justify-center px-5 py-2 rounded-full bg-primary hover:bg-primary-hover text-white text-xs sm:text-sm font-semibold transition-all shadow-sm active:scale-95 whitespace-nowrap"
          >
            Masuk / Daftar
          </router-link>

          <!-- Masuk Pill Button (Mobile Only - Sleek App Header Style) -->
          <router-link
            to="/login"
            class="md:hidden inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shadow-xs active:scale-95 whitespace-nowrap"
            :class="
              isTransparent
                ? 'bg-white/20 text-white backdrop-blur-xs hover:bg-white/30 border border-white/30'
                : 'bg-primary text-white hover:bg-primary-hover'
            "
          >
            Masuk
          </router-link>
        </template>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useFavoritesStore } from '../stores/favorites'
import { useUiStore } from '../stores/ui'
import { useNotificationStore } from '../stores/notification'
import NotificationDropdown from './NotificationDropdown.vue'
import DarkModeToggle from './DarkModeToggle.vue'
import logoUrl from '../assets/logo.png'
import {
  PhUser,
  PhReceipt,
  PhSignOut,
  PhHeart,
  PhMagnifyingGlass,
  PhCode,
  PhQuestion,
  PhDoor,
  PhCurrencyCircleDollar,
  PhCaretDown,
  PhCheck,
  PhX,
} from '@phosphor-icons/vue'

const auth = useAuthStore()
const favoritesStore = useFavoritesStore()
const ui = useUiStore()
const notificationStore = useNotificationStore()
const router = useRouter()
const route = useRoute()

const isProfileDropdownOpen = ref(false)
const profileDropdownRef = ref(null)

// Rukita-style search state in navbar
const scrollY = ref(0)
const isScrolled = ref(false)
const navSearchQuery = ref('')
const navSelectedJenis = ref('')
const navSelectedPrice = ref('')
const navActiveDropdown = ref(null)
const navJenisDropdownRef = ref(null)
const navPriceDropdownRef = ref(null)

const jenisOptions = [
  { label: 'Semua Tipe', val: '' },
  { label: 'Putri', val: 'putri' },
  { label: 'Putra', val: 'putra' },
  { label: 'Campur', val: 'campur' },
]

const priceOptions = [
  { label: 'Semua Harga', val: '' },
  { label: '< Rp 1 Juta', val: 'under1000' },
  { label: 'Rp 1 - 2 Juta', val: '1000-2000' },
  { label: 'Rp 2 - 3.5 Juta', val: '2000-3500' },
  { label: '> Rp 3.5 Juta', val: 'above3500' },
]

const getJenisLabel = (val) => {
  const found = jenisOptions.find((o) => o.val === val)
  return found ? (found.val ? `Kos ${found.label}` : 'Semua Tipe') : 'Semua Tipe'
}

const getPriceLabel = (val) => {
  const found = priceOptions.find((o) => o.val === val)
  return found ? found.label : 'Semua Harga'
}

const toggleNavDropdown = (name) => {
  navActiveDropdown.value = navActiveDropdown.value === name ? null : name
}

const selectNavJenis = (val) => {
  navSelectedJenis.value = val
  navActiveDropdown.value = null
  executeNavbarSearch()
}

const selectNavPrice = (val) => {
  navSelectedPrice.value = val
  navActiveDropdown.value = null
  executeNavbarSearch()
}

const shouldShowNavbarSearch = computed(() => {
  if (route.path === '/') return scrollY.value > 360
  if (route.path === '/kos') return scrollY.value > 120
  return false
})

const syncFromRoute = () => {
  navSearchQuery.value = (route.query.q || '').toString()
  navSelectedJenis.value = (route.query.jenis || '').toString()

  if (route.query.harga_max && !route.query.harga_min && Number(route.query.harga_max) <= 1000000) {
    navSelectedPrice.value = 'under1000'
  } else if (Number(route.query.harga_min) === 1000000 && Number(route.query.harga_max) === 2000000) {
    navSelectedPrice.value = '1000-2000'
  } else if (Number(route.query.harga_min) === 2000000 && Number(route.query.harga_max) === 3500000) {
    navSelectedPrice.value = '2000-3500'
  } else if (Number(route.query.harga_min) >= 3500000 && !route.query.harga_max) {
    navSelectedPrice.value = 'above3500'
  } else {
    navSelectedPrice.value = ''
  }
}

watch(() => route.query, syncFromRoute, { immediate: true })

const executeNavbarSearch = () => {
  navActiveDropdown.value = null
  const query = {}
  if (navSearchQuery.value?.trim()) query.q = navSearchQuery.value.trim()
  if (navSelectedJenis.value) query.jenis = navSelectedJenis.value

  if (navSelectedPrice.value === 'under1000') {
    query.harga_max = 1000000
  } else if (navSelectedPrice.value === '1000-2000') {
    query.harga_min = 1000000
    query.harga_max = 2000000
  } else if (navSelectedPrice.value === '2000-3500') {
    query.harga_min = 2000000
    query.harga_max = 3500000
  } else if (navSelectedPrice.value === 'above3500') {
    query.harga_min = 3500000
  }

  if (route.path === '/kos') {
    router.replace({ path: '/kos', query })
  } else {
    router.push({ path: '/kos', query })
  }
}

const handleClickOutside = (e) => {
  if (profileDropdownRef.value && !profileDropdownRef.value.contains(e.target)) {
    isProfileDropdownOpen.value = false
  }
  if (navActiveDropdown.value) {
    const isInsideJenis = navJenisDropdownRef.value && navJenisDropdownRef.value.contains(e.target)
    const isInsidePrice = navPriceDropdownRef.value && navPriceDropdownRef.value.contains(e.target)
    if (!isInsideJenis && !isInsidePrice) {
      navActiveDropdown.value = null
    }
  }
}

watch(
  () => route.path,
  () => {
    isProfileDropdownOpen.value = false
    navActiveDropdown.value = null
  }
)

const handleScroll = () => {
  scrollY.value = window.scrollY
  isScrolled.value = window.scrollY > 20
}

onMounted(() => {
  handleScroll()
  window.addEventListener('scroll', handleScroll, { passive: true })
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
  document.removeEventListener('click', handleClickOutside)
})

// Only transparent at the top of the homepage where the dark hero background is present
const isTransparent = computed(() => {
  return route.path === '/' && !isScrolled.value && !shouldShowNavbarSearch.value
})

const scrollToSection = (sectionId) => {
  const el = document.getElementById(sectionId)
  if (el) {
    el.scrollIntoView({ behavior: 'smooth' })
  } else {
    router.push({ path: '/', hash: `#${sectionId}` })
  }
}

const handleProfileLogout = () => {
  isProfileDropdownOpen.value = false
  handleLogout()
}

const handleLogout = async () => {
  const confirmed = await ui.confirm({
    title: 'Konfirmasi Keluar',
    message: 'Apakah Anda yakin ingin keluar dari akun Kostara?',
    confirmText: 'Ya, Keluar',
    cancelText: 'Batal',
    confirmType: 'danger',
  })
  if (!confirmed) return

  isProfileDropdownOpen.value = false
  await auth.logout()
  ui.success('Anda telah berhasil keluar.')
  router.push({ name: 'home' })
}
</script>
