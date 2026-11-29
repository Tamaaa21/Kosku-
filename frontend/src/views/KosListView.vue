<template>
  <div class="max-w-7xl mx-auto px-margin py-space-lg pt-20">
    <!-- ======================================================== -->
    <!-- TOP COMPACT TOOLBAR: SINGLE-ROW SEARCH & FILTER CONTROLS -->
    <!-- ======================================================== -->
    <div class="bg-surface-container-lowest rounded-2xl shadow-xs border border-slate-200/80 p-2.5 sm:p-3 mb-space-md">
      <!-- Single Row: Search Input & Action Controls (Filter & Sort) -->
      <div class="flex items-center gap-2">
        <!-- Main Search Input with integrated Status Spinner, Clear button & Action button -->
        <div class="relative flex-1 flex items-center group">
          <div class="absolute left-3.5 flex items-center pointer-events-none text-[#017E91]">
            <PhMagnifyingGlass :size="18" weight="bold" />
          </div>
          <input
            v-model="filters.q"
            @input="debounceFetch"
            @keydown.enter="fetchKosList"
            type="text"
            placeholder="Cari kos berdasarkan nama, kota, alamat, atau kampus..."
            class="w-full h-10.5 pl-10 pr-20 sm:pr-22 rounded-xl bg-slate-50/80 dark:bg-slate-800/80 hover:bg-slate-100/70 dark:hover:bg-slate-800 focus:bg-white dark:focus:bg-slate-800 text-xs sm:text-sm text-slate-800 dark:text-slate-100 placeholder:text-slate-400 border border-slate-200/80 dark:border-slate-700 focus:border-[#017E91] focus:ring-2 focus:ring-[#017E91]/20 transition-all outline-none"
          />

          <!-- Inside input: Loading spinner, Clear (X), and Search Button -->
          <div class="absolute right-1.5 sm:right-2 flex items-center gap-1 sm:gap-1.5">
            <PhSpinnerGap
              v-if="loading"
              :size="16"
              weight="bold"
              class="animate-spin text-[#017E91]"
            />
            <button
              v-if="filters.q"
              @click="clearSearchQuery"
              type="button"
              class="p-1 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition cursor-pointer"
              title="Hapus pencarian (Esc)"
            >
              <PhX :size="14" weight="bold" />
            </button>
            <button
              @click="fetchKosList"
              type="button"
              class="px-2.5 sm:px-3 py-1 rounded-lg bg-[#017E91] hover:bg-[#016877] text-white text-xs font-bold transition shadow-xs cursor-pointer flex items-center gap-1"
            >
              <span>Cari</span>
            </button>
          </div>
        </div>

        <!-- Action Controls: Pop-up Filter Button & Sort Selector (Inline side-by-side) -->
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
          <!-- Pop-up Filter Trigger Button (Modal Pop-Up untuk Desktop & Mobile) -->
          <button
            @click="showFilterModal = true"
            type="button"
            class="inline-flex items-center justify-center gap-1.5 h-10.5 px-3 sm:px-3.5 rounded-xl text-xs font-bold transition-all border cursor-pointer select-none shadow-xs active:scale-95"
            :class="activeFilterCount > 0
              ? 'bg-[#017E91] border-[#017E91] text-white hover:bg-[#016877]'
              : 'bg-slate-50 dark:bg-slate-800 border-slate-200/80 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 hover:border-slate-300 dark:hover:border-slate-600'"
            title="Buka Filter Lengkap (Pop-up)"
          >
            <PhSlidersHorizontal :size="16" weight="bold" :class="activeFilterCount > 0 ? 'text-white' : 'text-[#017E91]'" />
            <span class="hidden sm:inline">Filter</span>
            <span
              v-if="activeFilterCount > 0"
              class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white text-[#017E91] leading-none"
            >
              {{ activeFilterCount }}
            </span>
          </button>

          <!-- Sort Selector: Responsive (Icon Panah Atas Bawah di Mobile, Full Select di Desktop) -->
          <!-- 1. Mobile Version: Icon Tanda Panah Atas Bawah Saja -->
          <div
            class="sm:hidden relative flex items-center justify-center w-10.5 h-10.5 rounded-xl border transition-all shadow-xs active:scale-95 cursor-pointer shrink-0"
            :class="filters.sort
              ? 'bg-[#017E91]/10 border-[#017E91] text-[#017E91]'
              : 'bg-slate-50 border-slate-200/80 text-slate-700 hover:bg-slate-100'"
            title="Urutkan Rekomendasi / Harga"
          >
            <PhArrowsDownUp :size="17" weight="bold" />
            <select
              v-model="filters.sort"
              @change="onFilterChange"
              class="absolute inset-0 w-full h-full opacity-0 cursor-pointer text-base"
              aria-label="Urutkan Rekomendasi"
            >
              <option value="">Rekomendasi</option>
              <option value="latest">Paling Baru Ditambahkan</option>
              <option value="harga_asc">Harga Terendah</option>
              <option value="harga_desc">Harga Tertinggi</option>
              <option value="rating_desc">Rating Tertinggi</option>
              <option value="nama_asc">Nama Kos (A – Z)</option>
            </select>
          </div>

          <!-- 2. Desktop Version: Dropdown dengan Label Urutan -->
          <div class="hidden sm:flex items-center gap-1 h-10.5 bg-slate-50 px-2.5 rounded-xl border border-slate-200/80 shrink-0">
            <PhArrowsDownUp :size="15" weight="bold" class="text-slate-400 shrink-0" />
            <label class="text-[11px] text-slate-500 font-medium whitespace-nowrap hidden md:inline">Urutan:</label>
            <select
              v-model="filters.sort"
              @change="onFilterChange"
              class="text-xs bg-transparent border-none focus:ring-0 py-1 pl-1 pr-5 text-slate-800 font-bold cursor-pointer"
            >
              <option value="">Rekomendasi</option>
              <option value="latest">Paling Baru Ditambahkan</option>
              <option value="harga_asc">Harga Terendah</option>
              <option value="harga_desc">Harga Tertinggi</option>
              <option value="rating_desc">Rating Tertinggi</option>
              <option value="nama_asc">Nama Kos (A – Z)</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Quick Duration Filter Strip -->
      <div class="mt-2.5 pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center gap-1.5 overflow-x-auto no-scrollbar">
        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider shrink-0 mr-1">
          <PhCalendar :size="14" weight="bold" class="text-[#017E91] dark:text-cyan-400" />
          <span>Durasi:</span>
        </span>
        <button
          v-for="opt in durasiOptions"
          :key="opt.value"
          type="button"
          @click="setQuickDurasi(opt.value)"
          class="px-3 py-1 rounded-full text-xs font-semibold transition cursor-pointer shrink-0 border"
          :class="filters.durasi === opt.value
            ? 'bg-[#017E91] text-white border-[#017E91] shadow-2xs'
            : 'bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-200/80 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'"
        >
          {{ opt.label }}
        </button>
      </div>
    </div>

    <!-- ======================================================== -->
    <!-- MAIN LISTINGS CONTENT: FULL-WIDTH LUXURIOUS 4-COLUMN GRID -->
    <!-- ======================================================== -->
    <section class="w-full space-y-space-md min-w-0">
      <!-- Loading State Skeletons (Responsive 2-Columns Mobile to 4-Columns Desktop) -->
      <div
        v-if="loading && kosList.length === 0"
        class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4 md:gap-space-md transition-all duration-300"
      >
        <div
          v-for="i in 8"
          :key="i"
          class="bg-white rounded-xl sm:rounded-2xl border border-slate-100 animate-pulse flex flex-col p-2.5 sm:p-3 space-y-2.5 sm:space-y-3 shadow-xs"
        >
          <div class="w-full aspect-[4/3] bg-slate-100 rounded-lg sm:rounded-xl"></div>
          <div class="h-3.5 sm:h-4 bg-slate-100 rounded w-3/4"></div>
          <div class="h-2.5 sm:h-3 bg-slate-100 rounded w-1/2"></div>
          <div class="flex-1"></div>
          <div class="h-7 sm:h-8 bg-slate-100 rounded-lg"></div>
        </div>
      </div>

      <!-- Empty State -->
      <div
        v-else-if="kosList.length === 0"
        class="bg-surface-container-lowest rounded-3xl p-12 text-center border border-slate-100 shadow-xs flex flex-col items-center justify-center space-y-4 my-6"
      >
        <div class="w-20 h-20 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center">
          <PhMagnifyingGlass :size="40" />
        </div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-on-surface">Tidak Ada Kos yang Cocok</h3>
          <p class="text-xs text-on-surface-variant max-w-sm mx-auto">
            Kami tidak menemukan kos yang memenuhi kriteria pencarian Anda. Coba kurangi filter atau cari kata kunci lain.
          </p>
        </div>

        <!-- Quick suggestions -->
        <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
          <span class="text-xs text-slate-400 font-medium">Saran pencarian:</span>
          <button
            v-for="sug in popularSuggestions"
            :key="sug"
            @click="applySuggestion(sug)"
            type="button"
            class="px-2.5 py-1 text-xs font-semibold bg-slate-100 hover:bg-[#017E91]/10 text-slate-700 hover:text-[#017E91] rounded-lg transition cursor-pointer"
          >
            {{ sug }}
          </button>
        </div>

        <button
          @click="resetFilters"
          type="button"
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#017E91] hover:bg-[#016877] text-white text-xs font-bold transition shadow-xs cursor-pointer active:scale-95"
        >
          <PhArrowClockwise :size="14" weight="bold" />
          <span>Reset Semua Filter</span>
        </button>
      </div>

      <!-- Cards Grid: Responsive 2-Columns Mobile to 4-Columns Desktop -->
      <div
        v-else
        class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4 md:gap-space-md transition-all duration-300"
      >
        <article
          v-for="kos in kosList"
          :key="kos.id"
          class="bg-surface-container-lowest rounded-xl sm:rounded-2xl shadow-xs hover:shadow-md transition-all duration-300 flex flex-col overflow-hidden group border border-slate-100 relative"
        >
          <!-- Thumbnail Image -->
          <div class="relative w-full aspect-[4/3] overflow-hidden bg-surface-container">
            <img
              :src="getImageForKos(kos)"
              :alt="kos.nama"
              class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
              loading="lazy"
              decoding="async"
              @error="(e) => { e.target.src = getFallbackKosPhoto(kos.id) }"
            />
            <div class="absolute top-2 left-2 sm:top-3 sm:left-3 flex items-center gap-1 sm:gap-1.5 flex-wrap">
              <GenderBadge :jenis="kos.jenis" class="scale-90 sm:scale-100 origin-top-left" />
              <span
                class="hidden sm:inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500/90 text-white shadow-xs backdrop-blur-xs select-none"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                Aktif
              </span>
            </div>
            <button
              @click.stop.prevent="handleToggleFavorite(kos)"
              class="absolute top-2 right-2 sm:top-3 sm:right-3 w-7 h-7 sm:w-9 sm:h-9 rounded-full bg-white/90 backdrop-blur-xs flex items-center justify-center shadow-xs transition-all cursor-pointer"
              :class="favoritesStore.isFavorite(kos.id) ? 'text-red-500 hover:scale-110' : 'text-slate-500 hover:text-red-500 hover:scale-105'"
              :title="favoritesStore.isFavorite(kos.id) ? 'Hapus dari Favorit' : 'Simpan Kos ke Favorit'"
              type="button"
            >
              <PhHeart
                :size="15"
                :weight="favoritesStore.isFavorite(kos.id) ? 'fill' : 'bold'"
                class="select-none sm:hidden"
              />
              <PhHeart
                :size="18"
                :weight="favoritesStore.isFavorite(kos.id) ? 'fill' : 'bold'"
                class="select-none hidden sm:inline"
              />
            </button>
          </div>

          <!-- Card Body -->
          <div class="p-2.5 sm:p-space-md flex-1 flex flex-col justify-between space-y-2 sm:space-y-space-sm">
            <div>
              <!-- Kos Title & Rating -->
              <div class="flex items-start justify-between gap-1 sm:gap-space-xs mb-1">
                <router-link
                  :to="`/kos/${kos.id}`"
                  class="text-xs sm:text-base font-bold text-on-surface group-hover:text-[#017E91] transition-colors truncate flex-1"
                  :title="kos.nama"
                >
                  {{ kos.nama }}
                </router-link>
                <div class="flex items-center gap-0.5 sm:gap-1 text-on-surface text-[10px] sm:text-xs shrink-0 bg-slate-50 px-1.5 sm:px-2 py-0.5 rounded-md sm:rounded-lg border border-slate-100">
                  <PhStar :size="11" weight="fill" class="text-amber-500 select-none sm:hidden" />
                  <PhStar :size="13" weight="fill" class="text-amber-500 select-none hidden sm:inline" />
                  <span class="font-bold">{{ kos.rating_rata_rata ? Number(kos.rating_rata_rata).toFixed(1) : 'Baru' }}</span>
                  <span v-if="kos.ulasan_count" class="hidden sm:inline text-[10px] text-slate-400 font-normal">({{ kos.ulasan_count }})</span>
                </div>
              </div>

              <!-- Address -->
              <div class="flex items-center gap-1 text-on-surface-variant text-[11px] sm:text-xs mb-1 sm:mb-space-sm">
                <PhMapPin :size="12" weight="bold" class="text-[#017E91] select-none shrink-0 sm:hidden" />
                <PhMapPin :size="14" weight="bold" class="text-[#017E91] select-none shrink-0 hidden sm:inline" />
                <span class="truncate">{{ kos.alamat }}</span>
              </div>

              <!-- Facilities Badges: Hidden on small mobile screens to keep cards sleek -->
              <div class="hidden sm:flex flex-wrap items-center gap-1.5 pt-1">
                <span
                  v-for="fas in (kos.fasilitas || []).slice(0, 3)"
                  :key="fas.id"
                  class="inline-flex items-center gap-1 bg-surface-container-low text-slate-700 text-[11px] font-semibold px-2 py-0.5 rounded-md border border-slate-200/50"
                >
                  <PhCheckCircle :size="12" weight="bold" class="select-none shrink-0 text-[#017E91]" />
                  <span class="truncate max-w-[90px]">{{ fas.nama }}</span>
                </span>
                <span v-if="(kos.fasilitas || []).length > 3" class="text-[11px] text-slate-400 font-medium">
                  +{{ kos.fasilitas.length - 3 }}
                </span>
              </div>
            </div>

            <!-- Price & Action Button -->
            <div class="pt-1.5 sm:pt-space-sm border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5 sm:gap-0">
              <div>
                <span class="text-xs sm:text-base font-extrabold text-[#017E91]">{{ formatRupiah(kos.harga) }}</span>
                <span class="text-[10px] sm:text-[11px] text-on-surface-variant font-normal"> / bln</span>
                <div v-if="kos.harga_harian || kos.harga_mingguan" class="hidden sm:flex items-center gap-1 mt-0.5">
                  <span v-if="kos.harga_harian" class="text-[9px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 px-1.5 py-0.2 rounded border border-emerald-200 dark:border-emerald-800/70">Bisa Harian</span>
                  <span v-if="kos.harga_mingguan" class="text-[9px] font-bold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 px-1.5 py-0.2 rounded border border-blue-200 dark:border-blue-800/70">Mingguan</span>
                </div>
              </div>
              <router-link
                :to="`/kos/${kos.id}`"
                class="w-full sm:w-auto text-center px-2.5 sm:px-4 py-1.5 bg-primary hover:bg-primary-hover text-white text-[11px] sm:text-xs font-bold rounded-lg sm:rounded-xl transition-all shadow-xs active:scale-95"
              >
                Lihat Detail
              </router-link>
            </div>
          </div>
        </article>
      </div>

      <!-- Load More Controls (Hanya tampil jika data lebih dari 1 halaman) -->
      <div v-if="!loading && kosList.length > 0 && pagination.last_page > 1" class="mt-8 flex flex-col items-center justify-center space-y-3 pb-8">
        <!-- Progress Counter -->
        <p class="text-xs text-slate-500 font-medium">
          Menampilkan <span class="font-bold text-slate-800">{{ kosList.length }}</span> dari <span class="font-bold text-slate-800">{{ pagination.total }}</span> kos
        </p>
        <div class="w-48 sm:w-64 h-1.5 bg-slate-100 rounded-full overflow-hidden">
          <div
            class="h-full bg-[#017E91] transition-all duration-500 rounded-full"
            :style="{ width: `${Math.min(100, Math.round((kosList.length / (pagination.total || 1)) * 100))}%` }"
          ></div>
        </div>

        <!-- Button or Finished State -->
        <div v-if="pagination.current_page < pagination.last_page" class="pt-2">
          <button
            @click="loadMoreKos"
            :disabled="loadingMore"
            type="button"
            class="inline-flex items-center justify-center gap-2 px-6 py-2.5 sm:px-8 sm:py-3 rounded-xl bg-white hover:bg-slate-50 text-[#017E91] font-bold text-xs sm:text-sm border-2 border-[#017E91] transition-all shadow-xs active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed group"
          >
            <PhSpinnerGap v-if="loadingMore" :size="16" weight="bold" class="animate-spin text-[#017E91]" />
            <PhCaretDoubleDown v-else :size="16" weight="bold" class="group-hover:translate-y-0.5 transition-transform" />
            <span>{{ loadingMore ? 'Memuat Kos Tambahan...' : 'Lihat Lebih Banyak Kos' }}</span>
          </button>
        </div>
        <div v-else class="pt-2">
          <span class="inline-flex items-center gap-1.5 text-xs text-slate-400 font-medium bg-slate-50 px-3.5 py-1.5 rounded-full border border-slate-200/60">
            <PhCheckCircle :size="14" weight="bold" class="text-emerald-500" />
            <span>Semua kos telah ditampilkan</span>
          </span>
        </div>
      </div>
    </section>

    <!-- ======================================================== -->
    <!-- POP-UP FILTER MODAL DIALOG (DESKTOP & MOBILE UNIFIED)    -->
    <!-- ======================================================== -->
    <Teleport to="body">
      <transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div
          v-if="showFilterModal"
          class="fixed inset-0 z-[2000] bg-slate-950/75 backdrop-blur-sm flex items-end sm:items-center justify-center p-0 sm:p-4 sm:py-8 overflow-y-auto"
          @click.self="showFilterModal = false"
        >
          <div class="bg-white rounded-t-3xl sm:rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 flex flex-col max-h-[85vh] sm:max-h-[88vh] overflow-hidden animate-scale-up text-left">
          <!-- 1. Modal Header -->
          <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/60 shrink-0">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-[#017E91]/10 text-[#017E91] flex items-center justify-center shrink-0">
                <PhSlidersHorizontal :size="22" weight="bold" />
              </div>
              <div>
                <div class="flex items-center gap-2">
                  <h3 class="text-base font-bold text-slate-900">Filter Lengkap Pencarian Kos</h3>
                  <span v-if="activeFilterCount > 0" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#017E91] text-white">
                    {{ activeFilterCount }} aktif
                  </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                  Atur kriteria hunian kos sesuai kebutuhan dan anggaran Anda.
                </p>
              </div>
            </div>
            <button
              @click="showFilterModal = false"
              type="button"
              class="p-2 rounded-xl text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition cursor-pointer"
              title="Tutup Filter"
            >
              <PhX :size="20" weight="bold" />
            </button>
          </div>

          <!-- 2. Modal Scrollable Body -->
          <div class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-6 divide-y divide-slate-100">
            <!-- Section 1: Tipe / Gender Kos -->
            <div class="space-y-3">
              <label class="block text-xs font-bold text-slate-900 uppercase tracking-wider">
                1. Tipe / Penghuni Kos
              </label>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <button
                  v-for="opt in jenisOptions"
                  :key="opt.value"
                  @click="filters.jenis = opt.value"
                  type="button"
                  :class="[
                    'p-3 rounded-2xl text-xs font-bold transition flex flex-col items-center justify-center gap-1.5 border cursor-pointer select-none',
                    filters.jenis === opt.value
                      ? 'bg-[#017E91]/10 border-[#017E91] text-[#017E91] shadow-xs ring-1 ring-[#017E91]'
                      : 'bg-slate-50 hover:bg-slate-100 border-slate-200 text-slate-700'
                  ]"
                >
                  <component
                    :is="getJenisIcon(opt.value)"
                    :size="20"
                    weight="bold"
                    :class="filters.jenis === opt.value ? 'text-[#017E91]' : 'text-slate-400'"
                  />
                  <span>{{ opt.label }}</span>
                </button>
              </div>
            </div>

            <!-- Section 2: Durasi Sewa (Harian, Mingguan, Bulanan) -->
            <div class="pt-5 space-y-3">
              <label class="block text-xs font-bold text-slate-900 dark:text-slate-100 uppercase tracking-wider">
                2. Durasi Sewa
              </label>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <button
                  v-for="opt in durasiOptions"
                  :key="opt.value"
                  @click="filters.durasi = opt.value"
                  type="button"
                  :class="[
                    'p-3 rounded-2xl text-xs font-bold transition flex flex-col items-center justify-center gap-1 border cursor-pointer select-none',
                    filters.durasi === opt.value
                      ? 'bg-[#017E91]/10 border-[#017E91] text-[#017E91] dark:text-cyan-400 shadow-xs ring-1 ring-[#017E91]'
                      : 'bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200'
                  ]"
                >
                  <span>{{ opt.label }}</span>
                  <span class="text-[10px] font-normal opacity-75">{{ opt.desc }}</span>
                </button>
              </div>
            </div>

            <!-- Section 3: Rentang Harga Sewa Bulanan -->
            <div class="pt-5 space-y-3">
              <div class="flex items-center justify-between">
                <label class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                  3. Batas Maksimal Harga Sewa Bulanan
                </label>
                <span class="text-xs font-extrabold text-[#017E91] bg-[#017E91]/10 px-2.5 py-1 rounded-lg">
                  {{ filters.harga_max ? formatRupiah(filters.harga_max) : 'Semua Harga' }}
                </span>
              </div>

              <!-- Range Slider -->
              <input
                v-model.number="filters.harga_max"
                type="range"
                min="300000"
                max="5000000"
                step="50000"
                class="w-full h-2.5 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-[#017E91]"
              />
              <div class="flex justify-between text-[11px] text-slate-400 font-mono">
                <span>Rp 300.000</span>
                <span>Rp 5.000.000+</span>
              </div>

              <!-- Quick Price Preset Pills -->
              <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <span class="text-[11px] text-slate-400 font-semibold mr-1">Preset:</span>
                <button
                  type="button"
                  @click="filters.harga_max = 1000000"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition cursor-pointer"
                  :class="filters.harga_max === 1000000 ? 'bg-[#017E91] text-white border-[#017E91]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                >
                  &le; Rp 1 Juta
                </button>
                <button
                  type="button"
                  @click="filters.harga_max = 2000000"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition cursor-pointer"
                  :class="filters.harga_max === 2000000 ? 'bg-[#017E91] text-white border-[#017E91]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                >
                  &le; Rp 2 Juta
                </button>
                <button
                  type="button"
                  @click="filters.harga_max = 3500000"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border transition cursor-pointer"
                  :class="filters.harga_max === 3500000 ? 'bg-[#017E91] text-white border-[#017E91]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                >
                  &le; Rp 3.5 Juta
                </button>
                <button
                  type="button"
                  @click="filters.harga_max = null"
                  class="px-2.5 py-1 text-xs font-semibold rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 cursor-pointer"
                >
                  Semua
                </button>
              </div>
            </div>

            <!-- Section 4: Fasilitas Kos & Kamar -->
            <div class="pt-5 space-y-3">
              <div class="flex items-center justify-between">
                <label class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                  4. Fasilitas Properti & Kamar
                </label>
                <span class="text-[11px] text-slate-400">
                  {{ filters.fasilitas.length }} dipilih
                </span>
              </div>

              <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 max-h-56 overflow-y-auto p-1">
                <label
                  v-for="fas in availableFasilitas"
                  :key="fas.id"
                  class="flex items-center gap-2.5 p-2.5 rounded-xl cursor-pointer text-xs font-semibold border transition select-none"
                  :class="filters.fasilitas.includes(fas.id)
                    ? 'bg-[#017E91]/10 text-[#017E91] border-[#017E91]/40'
                    : 'bg-slate-50 text-slate-700 border-slate-200/80 hover:bg-slate-100'"
                >
                  <input
                    type="checkbox"
                    :value="fas.id"
                    v-model="filters.fasilitas"
                    class="w-4 h-4 rounded text-[#017E91] focus:ring-[#017E91] border-slate-300 cursor-pointer"
                  />
                  <span class="truncate">{{ fas.nama }}</span>
                </label>
              </div>
            </div>

            <!-- Section 4: Ketersediaan Kamar (Hanya Tersedia) -->
            <div class="pt-5">
              <label class="flex items-center justify-between p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 cursor-pointer hover:bg-slate-100/70 transition">
                <div class="flex items-center gap-2.5">
                  <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                    <PhCheckCircle :size="18" weight="bold" />
                  </div>
                  <div>
                    <span class="text-xs font-bold text-slate-900 block">Hanya Tampilkan Kamar Tersedia (Aktif)</span>
                    <span class="text-[11px] text-slate-500">Sembunyikan kos yang seluruh unit kamarnya sedang penuh</span>
                  </div>
                </div>
                <input
                  type="checkbox"
                  v-model="filters.tersedia"
                  class="w-5 h-5 rounded text-[#017E91] focus:ring-[#017E91] border-slate-300 cursor-pointer"
                />
              </label>
            </div>
          </div>

          <!-- 3. Modal Sticky Footer -->
          <div class="p-4 sm:p-5 border-t border-slate-100 bg-slate-50/80 flex items-center justify-between gap-3 shrink-0">
            <button
              @click="resetFilters"
              type="button"
              class="px-4 py-2.5 text-xs font-bold text-red-600 hover:text-red-700 hover:bg-red-50 rounded-xl transition flex items-center gap-1.5 cursor-pointer"
            >
              <PhArrowClockwise :size="16" weight="bold" />
              <span>Reset Filter</span>
            </button>

            <div class="flex items-center gap-2">
              <button
                @click="showFilterModal = false"
                type="button"
                class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-semibold transition cursor-pointer"
              >
                Batal
              </button>
              <button
                @click="applyAndCloseFilterModal"
                type="button"
                class="px-6 py-2.5 rounded-xl bg-[#017E91] hover:bg-[#016877] text-white text-xs font-bold transition shadow-md active:scale-95 cursor-pointer flex items-center gap-1.5"
              >
                <PhCheck :size="16" weight="bold" />
                <span>Terapkan Filter</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useFavoritesStore } from '../stores/favorites'
import { useUiStore } from '../stores/ui'
import api from '../services/api'
import GenderBadge from '../components/GenderBadge.vue'
import { getKosThumbnail, getFallbackKosPhoto } from '../utils/media'
import {
  PhMagnifyingGlass,
  PhSlidersHorizontal,
  PhArrowsDownUp,
  PhX,
  PhStar,
  PhMapPin,
  PhCheckCircle,
  PhHeart,
  PhArrowClockwise,
  PhCheck,
  PhSpinnerGap,
  PhSparkle,
  PhHouse,
  PhGenderFemale,
  PhGenderMale,
  PhUsers,
  PhCaretDoubleDown,
  PhCalendar
} from '@phosphor-icons/vue'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const favoritesStore = useFavoritesStore()
const ui = useUiStore()

const loading = ref(false)
const loadingMore = ref(false)
const showFilterModal = ref(false) // Unified Pop-up modal state

// Lock body scroll when modal is open
watch(showFilterModal, (val) => {
  if (typeof document !== 'undefined') {
    document.body.style.overflow = val ? 'hidden' : ''
  }
})

onUnmounted(() => {
  if (typeof document !== 'undefined') {
    document.body.style.overflow = ''
  }
})

const kosList = ref([])
const availableFasilitas = ref([])

// Quick presets for types
const quickTypePresets = [
  { label: 'Semua Tipe', value: '' },
  { label: 'Khusus Putri', value: 'putri' },
  { label: 'Khusus Putra', value: 'putra' },
  { label: 'Campur', value: 'campur' },
]

// Popular suggestions for empty search state
const popularSuggestions = ['Khusus Putri', 'Khusus Putra', 'Campur', 'WiFi', 'AC']

const jenisOptions = [
  { label: 'Semua Jenis', value: '' },
  { label: 'Khusus Putri', value: 'putri' },
  { label: 'Khusus Putra', value: 'putra' },
  { label: 'Campur', value: 'campur' },
]

const durasiOptions = [
  { label: 'Semua Durasi', value: '', desc: 'Semua opsi' },
  { label: 'Harian', value: 'harian', desc: 'Sewa per hari' },
  { label: 'Mingguan', value: 'mingguan', desc: 'Sewa per minggu' },
  { label: 'Bulanan', value: 'bulanan', desc: 'Sewa per bulan' },
]

const getJenisIcon = (jenis) => {
  switch (jenis) {
    case 'putri': return PhGenderFemale
    case 'putra': return PhGenderMale
    case 'campur': return PhUsers
    default: return PhHouse
  }
}

const filters = reactive({
  q: route.query.q || '',
  jenis: route.query.jenis || '',
  durasi: route.query.durasi || '',
  harga_min: route.query.harga_min ? Number(route.query.harga_min) : null,
  harga_max: route.query.harga_max ? Number(route.query.harga_max) : null,
  fasilitas: [],
  tersedia: false,
  sort: '',
})

// Keep filters synchronized whenever route query changes (e.g. from Floating Navbar search)
watch(
  () => route.query,
  (newQ) => {
    filters.q = (newQ.q || '').toString()
    filters.jenis = (newQ.jenis || '').toString()
    filters.durasi = (newQ.durasi || '').toString()
    filters.harga_min = newQ.harga_min ? Number(newQ.harga_min) : null
    filters.harga_max = newQ.harga_max ? Number(newQ.harga_max) : null
    pagination.current_page = 1
    fetchKosList()
  }
)

const pagination = reactive({
  current_page: 1,
  last_page: 1,
  total: 0,
  from: 0,
  to: 0,
  per_page: 20,
})

// Count active filters
const activeFilterCount = computed(() => {
  let count = 0
  if (filters.q) count++
  if (filters.jenis) count++
  if (filters.durasi) count++
  if (filters.harga_min || filters.harga_max) count++
  if (filters.fasilitas && filters.fasilitas.length > 0) count += filters.fasilitas.length
  if (filters.tersedia) count++
  return count
})

const getFasilitasName = (id) => {
  const item = availableFasilitas.value.find((f) => f.id === id)
  return item ? item.nama : `Fasilitas #${id}`
}

const onFilterChange = () => {
  pagination.current_page = 1
  fetchKosList()
}

const clearSearchQuery = () => {
  filters.q = ''
  onFilterChange()
}

const setQuickJenis = (val) => {
  filters.jenis = val
  onFilterChange()
}

const setQuickDurasi = (val) => {
  filters.durasi = val
  onFilterChange()
}

const toggleQuickTersedia = () => {
  filters.tersedia = !filters.tersedia
  onFilterChange()
}

const applySuggestion = (sug) => {
  if (sug === 'Khusus Putri') filters.jenis = 'putri'
  else if (sug === 'Khusus Putra') filters.jenis = 'putra'
  else if (sug === 'Campur') filters.jenis = 'campur'
  else {
    filters.q = sug
  }
  onFilterChange()
}

const removeFilter = (key, val = null) => {
  if (key === 'q') filters.q = ''
  else if (key === 'jenis') filters.jenis = ''
  else if (key === 'durasi') filters.durasi = ''
  else if (key === 'harga_max') filters.harga_max = null
  else if (key === 'tersedia') filters.tersedia = false
  else if (key === 'fasilitas' && val) {
    filters.fasilitas = filters.fasilitas.filter((id) => id !== val)
  }
  onFilterChange()
}

const resetFilters = () => {
  filters.q = ''
  filters.jenis = ''
  filters.durasi = ''
  filters.harga_max = null
  filters.fasilitas = []
  filters.tersedia = false
  filters.sort = ''
  onFilterChange()
}

const applyAndCloseFilterModal = () => {
  onFilterChange()
  showFilterModal.value = false
  ui.success('Filter berhasil diterapkan.')
}

const handleToggleFavorite = (kos) => {
  if (!auth.isAuthenticated) {
    ui.warning('Silakan masuk (login) terlebih dahulu untuk menyimpan kos ke favorit.')
    router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }
  const isAdded = favoritesStore.toggleFavorite(kos)
  if (isAdded) {
    ui.success(`Kos "${kos.nama}" disimpan ke favorit!`)
  } else {
    ui.info(`Kos "${kos.nama}" dihapus dari favorit.`)
  }
}

const getImageForKos = (kos) => getKosThumbnail(kos)

const formatJenis = (jenis) => {
  if (!jenis) return '-'
  return jenis.charAt(0).toUpperCase() + jenis.slice(1)
}

const formatRupiah = (val) => {
  if (!val) return 'Rp 0'
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val)
}

let searchTimer = null
const debounceFetch = () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => {
    onFilterChange()
  }, 350)
}

const fetchKosList = async (page = 1, append = false) => {
  if (append) {
    loadingMore.value = true
  } else {
    loading.value = true
  }
  try {
    const params = {
      page,
      per_page: pagination.per_page,
    }
    if (filters.q) params.q = filters.q
    if (filters.jenis) params.jenis = filters.jenis
    if (filters.durasi) params.durasi = filters.durasi
    if (filters.harga_min) params.harga_min = filters.harga_min
    if (filters.harga_max) params.harga_max = filters.harga_max
    if (filters.fasilitas && filters.fasilitas.length > 0) params.fasilitas = filters.fasilitas
    if (filters.tersedia) params.tersedia = 1
    if (filters.sort) params.sort = filters.sort

    const res = await api.get('/kos', { params })
    const incomingData = res.data.data || []
    if (append) {
      kosList.value = [...kosList.value, ...incomingData]
    } else {
      kosList.value = incomingData
    }

    if (res.data?.meta) {
      pagination.current_page = res.data.meta.current_page || page
      pagination.last_page = res.data.meta.last_page || 1
      pagination.total = res.data.meta.total || 0
      pagination.from = res.data.meta.from || 0
      pagination.to = res.data.meta.to || 0
      pagination.per_page = res.data.meta.per_page || pagination.per_page
    } else {
      pagination.total = kosList.value.length
      pagination.from = kosList.value.length > 0 ? 1 : 0
      pagination.to = kosList.value.length
      pagination.last_page = 1
    }
  } catch (err) {
    // Abaikan
  } finally {
    loading.value = false
    loadingMore.value = false
  }
}

const loadMoreKos = () => {
  if (pagination.current_page >= pagination.last_page || loadingMore.value) return
  const nextPage = pagination.current_page + 1
  fetchKosList(nextPage, true)
}

const fetchFasilitas = async () => {
  try {
    const res = await api.get('/facilities')
    availableFasilitas.value = res.data.data || []
  } catch (err) {
    // Abaikan
  }
}

onMounted(() => {
  fetchFasilitas()
  fetchKosList()
})
</script>
