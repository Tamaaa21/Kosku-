<template>
  <div class="w-full">
    <!-- Hero Section with Background Slider & Stable Visual Anchor -->
    <section
      class="relative z-20 w-full group select-none"
      @mouseenter="isHovered = true"
      @mouseleave="isHovered = false"
      @touchstart="onTouchStart"
      @touchend="onTouchEnd"
    >
      <div class="relative w-full min-h-[540px] sm:min-h-[580px] lg:min-h-[640px] flex items-center justify-center">
        <!-- Background Slider Layer (Smooth Crossfade Transitions with isolated overflow-hidden) -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
          <div
            v-for="(banner, idx) in activeBanners"
            :key="banner.id || idx"
            class="absolute inset-0 bg-cover bg-center transition-opacity duration-1000 ease-in-out transform will-change-transform"
            :class="idx === currentSlideIndex ? 'opacity-100 z-0' : 'opacity-0 -z-10'"
            :style="{ backgroundImage: `url('${resolveImageUrl(banner.gambar_url)}')` }"
          ></div>

          <!-- High contrast scrim gradient overlay:
               Left is dark for crisp text legibility, top has subtle vignette so transparent navbar is crystal clear -->
          <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-950/55 to-slate-950/25 z-0"></div>
          <div class="absolute inset-0 bg-gradient-to-b from-slate-950/75 via-transparent to-slate-950/60 z-0"></div>
        </div>

        <!-- Manual Navigation Arrows (Desktop hover) -->
        <button
          v-if="activeBanners.length > 1"
          @click.stop="prevSlide"
          class="hidden lg:flex absolute left-6 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-slate-900/40 hover:bg-slate-900/80 backdrop-blur-md text-white items-center justify-center border border-white/20 transition-all opacity-0 group-hover:opacity-100 hover:scale-105 active:scale-95 shadow-lg cursor-pointer"
          title="Slide Sebelumnya"
          type="button"
        >
          <PhCaretLeft :size="20" weight="bold" />
        </button>
        <button
          v-if="activeBanners.length > 1"
          @click.stop="nextSlide"
          class="hidden lg:flex absolute right-6 top-1/2 -translate-y-1/2 z-20 w-11 h-11 rounded-full bg-slate-900/40 hover:bg-slate-900/80 backdrop-blur-md text-white items-center justify-center border border-white/20 transition-all opacity-0 group-hover:opacity-100 hover:scale-105 active:scale-95 shadow-lg cursor-pointer"
          title="Slide Selanjutnya"
          type="button"
        >
          <PhCaretRight :size="20" weight="bold" />
        </button>

        <!-- Main Hero Content -->
        <div class="relative z-10 max-w-7xl mx-auto w-full px-margin pt-24 sm:pt-28 lg:pt-32 pb-8 sm:pb-10 flex flex-col justify-between gap-6 sm:gap-8 min-h-[520px] sm:min-h-[560px] lg:min-h-[620px]">
          <!-- Top Left Content: Badge, H1, Subtitle (Dynamic from Admin Hero Banner) -->
          <div class="w-full max-w-2xl lg:max-w-3xl flex-1 flex flex-col justify-center items-start text-left py-2">
            <transition
              enter-active-class="transition duration-400 ease-out"
              enter-from-class="opacity-0 translate-y-1.5"
              enter-to-class="opacity-100 translate-y-0"
              leave-active-class="transition duration-200 ease-in"
              leave-from-class="opacity-100 translate-y-0"
              leave-to-class="opacity-0 -translate-y-1"
              mode="out-in"
            >
              <div :key="currentSlideIndex" class="w-full flex flex-col items-start text-left">
                <!-- Badge: Location Pill / Custom Badge Text from Admin -->
                <div
                  class="inline-flex items-center gap-2 max-w-full px-3.5 py-1.5 rounded-full bg-slate-900/65 backdrop-blur-md border border-white/15 text-white/95 text-xs sm:text-sm font-medium mb-3.5 sm:mb-4 shadow-sm"
                >
                  <PhMapPin :size="15" weight="fill" class="text-amber-400 select-none shrink-0" />
                  <span class="truncate">{{ currentBanner?.badge_text?.trim() || 'Cari kos di seluruh Indonesia' }}</span>
                </div>

                <!-- Headline: Dynamic with Admin Judul & Amber accent highlight -->
                <h1
                  class="text-3xl sm:text-4xl lg:text-[52px] font-extrabold tracking-tight text-white leading-[1.15] drop-shadow-sm line-clamp-3"
                >
                  <span>{{ formattedTitle.part1 }}</span>
                  <template v-if="formattedTitle.part2">
                    <br v-if="formattedTitle.breakLine" />
                    <span v-else>&nbsp;</span>
                    <span class="text-amber-400">{{ formattedTitle.part2 }}</span>
                  </template>
                </h1>

                <!-- Subtitle (Dynamic Copy from Admin) -->
                <p
                  class="text-sm sm:text-base lg:text-[17px] text-slate-200/95 max-w-xl mt-3 sm:mt-3.5 leading-relaxed font-normal drop-shadow-xs whitespace-pre-line line-clamp-3"
                >
                  {{ currentBanner?.subjudul?.trim() || 'Temukan kos terbaik sesuai kebutuhanmu di seluruh Indonesia. Lokasi strategis, fasilitas lengkap, dan harga transparan langsung dari pemilik.' }}
                </p>
              </div>
            </transition>
          </div>

          <!-- Bottom: Floating Search Bar Card (Desktop Segmented Pill & Mobile 1-Line - Clean Glassmorphism ala Rukita) -->
          <div class="w-full max-w-4xl mx-auto mt-6 sm:mt-8 translate-y-1 sm:translate-y-2 lg:translate-y-3">
            <!-- 1. Mobile 1-Line Search Bar (Glassmorphic & Clean Single Line ala Rukita) -->
            <div
              @click="openMobileSearchModal"
              class="flex lg:hidden w-full items-center justify-between gap-3 bg-white/85 dark:bg-slate-900/85 hover:bg-white/95 dark:hover:bg-slate-900/95 backdrop-blur-xl rounded-full shadow-[0_16px_40px_rgba(0,0,0,0.18)] p-2 pl-3.5 pr-2 border border-white/60 dark:border-slate-700/80 ring-1 ring-black/5 dark:ring-white/10 cursor-pointer active:scale-[0.98] transition-all"
            >
              <div class="flex items-center gap-2.5 min-w-0 flex-1">
                <div class="w-8 h-8 rounded-full bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400 flex items-center justify-center shrink-0">
                  <PhMagnifyingGlass :size="16" weight="bold" />
                </div>
                <div class="min-w-0 flex-1 text-left">
                  <template v-if="activeSearchSummary">
                    <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ activeSearchSummary.title }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 font-medium truncate">{{ activeSearchSummary.subtitle }}</p>
                  </template>
                  <template v-else>
                    <p class="text-xs sm:text-sm font-medium text-slate-500 dark:text-slate-400 truncate">Cari lokasi, kota, atau kampus...</p>
                  </template>
                </div>
              </div>

              <!-- Filter / Action button indicator -->
              <div class="w-8 h-8 rounded-full bg-primary text-white flex items-center justify-center shadow-xs shrink-0">
                <PhSlidersHorizontal :size="15" weight="bold" />
              </div>
            </div>

            <!-- 2. Desktop Segmented Search Bar (Clean Single-Line Glassmorphism ala Rukita) -->
            <div
              ref="searchBarContainerRef"
              class="hidden lg:flex relative z-30 w-full bg-white/85 dark:bg-slate-900/85 hover:bg-white/95 dark:hover:bg-slate-900/95 focus-within:bg-white/95 dark:focus-within:bg-slate-900/95 backdrop-blur-xl rounded-full shadow-[0_20px_50px_rgba(0,0,0,0.18),0_4px_16px_rgba(0,0,0,0.06)] border border-white/60 dark:border-slate-700/80 ring-1 ring-black/5 dark:ring-white/10 p-1.5 items-center transition-all duration-300"
            >
              <!-- Segment 1: Lokasi / Area (Clean Single Line Input) -->
              <div
                @click="focusLocationInput"
                class="flex-1 flex items-center gap-3 px-4 py-2.5 rounded-full cursor-text transition-all group/loc relative"
                :class="activeDropdown === 'location' ? 'bg-white/90 dark:bg-slate-800 shadow-xs' : 'hover:bg-white/50 dark:hover:bg-slate-800/60'"
              >
                <div
                  class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-colors"
                  :class="searchQuery ? 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400' : 'bg-slate-100/80 dark:bg-slate-800 text-slate-500 dark:text-slate-400 group-hover/loc:text-primary dark:group-hover/loc:text-cyan-400 group-hover/loc:bg-primary/10'"
                >
                  <PhMapPin :size="18" weight="bold" />
                </div>
                <div class="flex-1 min-w-0">
                  <input
                    ref="locationInputRef"
                    v-model="searchQuery"
                    type="text"
                    class="w-full bg-transparent text-sm font-medium text-slate-800 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 border-none focus:outline-none focus:ring-0 p-0 leading-normal"
                    placeholder="Cari lokasi, kota, atau kampus..."
                    @focus="activeDropdown = 'location'"
                    @keyup.enter="handleSearch"
                  />
                </div>
                <button
                  v-if="searchQuery"
                  @click.stop="searchQuery = ''"
                  class="p-1 rounded-full text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-200/60 dark:hover:bg-slate-700 transition shrink-0 cursor-pointer"
                  title="Hapus lokasi"
                  type="button"
                >
                  <PhXCircle :size="17" weight="fill" />
                </button>

                <!-- Location Suggestions Popover -->
                <transition
                  enter-active-class="transition duration-150 ease-out"
                  enter-from-class="transform scale-95 opacity-0 -translate-y-1"
                  enter-to-class="transform scale-100 opacity-100 translate-y-0"
                  leave-active-class="transition duration-100 ease-in"
                  leave-from-class="transform scale-100 opacity-100 translate-y-0"
                  leave-to-class="transform scale-95 opacity-0 -translate-y-1"
                >
                  <div
                    v-if="activeDropdown === 'location'"
                    class="absolute top-full left-0 mt-3 w-80 max-h-[360px] overflow-y-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-white/60 dark:border-slate-700 p-4 z-50 text-left select-none"
                    @click.stop
                  >
                    <div class="flex items-center justify-between mb-2.5">
                      <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Kota Populer</span>
                      <span class="text-[11px] text-slate-500 dark:text-slate-400">Pilih cepat</span>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                      <button
                        v-for="city in popularCities"
                        :key="city"
                        type="button"
                        @click.stop="selectCity(city)"
                        class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-left"
                        :class="searchQuery.toLowerCase() === city.toLowerCase()
                          ? 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400 font-bold'
                          : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white'"
                      >
                        <PhMapPin :size="13" weight="fill" class="text-primary/70 dark:text-cyan-400/80 shrink-0" />
                        <span class="truncate">{{ city }}</span>
                      </button>
                    </div>
                  </div>
                </transition>
              </div>

              <!-- Divider 1 -->
              <div
                class="w-px h-6 bg-slate-200/80 dark:bg-slate-700 shrink-0 transition-opacity"
                :class="{ 'opacity-0': activeDropdown === 'location' || activeDropdown === 'jenis' }"
              ></div>

              <!-- Segment 2: Tipe Hunian (Clean Selector ala Rukita) -->
              <div class="relative min-w-[145px] xl:min-w-[165px]">
                <button
                  type="button"
                  @click.stop="toggleDropdown('jenis')"
                  class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-full text-left transition-all cursor-pointer group/type"
                  :class="activeDropdown === 'jenis' ? 'bg-white/90 dark:bg-slate-800 shadow-xs' : 'hover:bg-white/50 dark:hover:bg-slate-800/60'"
                >
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div
                      class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-colors"
                      :class="selectedJenis ? 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400' : 'bg-slate-100/80 dark:bg-slate-800 text-slate-500 dark:text-slate-400 group-hover/type:text-primary dark:group-hover/type:text-cyan-400 group-hover/type:bg-primary/10'"
                    >
                      <PhBed :size="18" weight="bold" />
                    </div>
                    <span
                      class="text-xs xl:text-sm font-medium whitespace-nowrap leading-tight"
                      :class="selectedJenis ? 'text-primary dark:text-cyan-400 font-semibold' : 'text-slate-600 dark:text-slate-300'"
                    >
                      {{ selectedJenis ? getJenisLabel(selectedJenis) : 'Semua Tipe' }}
                    </span>
                  </div>
                  <PhCaretDown
                    :size="13"
                    weight="bold"
                    class="text-slate-400 transition-transform duration-200 shrink-0 ml-1"
                    :class="{ 'rotate-180 text-primary dark:text-cyan-400': activeDropdown === 'jenis' }"
                  />
                </button>

                <!-- Tipe Hunian Dropdown Menu -->
                <transition
                  enter-active-class="transition duration-150 ease-out"
                  enter-from-class="transform scale-95 opacity-0 -translate-y-1"
                  enter-to-class="transform scale-100 opacity-100 translate-y-0"
                  leave-active-class="transition duration-100 ease-in"
                  leave-from-class="transform scale-100 opacity-100 translate-y-0"
                  leave-to-class="transform scale-95 opacity-0 -translate-y-1"
                >
                  <div
                    v-if="activeDropdown === 'jenis'"
                    class="absolute top-full left-0 mt-3 w-64 max-h-[340px] overflow-y-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-white/60 dark:border-slate-700 p-2 z-50 select-none"
                    @click.stop
                  >
                    <div class="px-3 py-1.5 mb-1 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                      <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Filter Tipe Kos</span>
                      <button
                        v-if="selectedJenis"
                        @click.stop="selectJenis('')"
                        class="text-[11px] font-semibold text-primary dark:text-cyan-400 hover:underline cursor-pointer"
                        type="button"
                      >
                        Reset
                      </button>
                    </div>
                    <button
                      v-for="opt in jenisOptions"
                      :key="opt.val"
                      type="button"
                      @click.stop="selectJenis(opt.val)"
                      class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-left"
                      :class="selectedJenis === opt.val
                        ? 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400 font-bold'
                        : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white'"
                    >
                      <div>
                        <p class="leading-snug">{{ opt.val ? `Kos ${opt.label}` : 'Semua Tipe' }}</p>
                        <p class="text-[11px] font-normal text-slate-500 dark:text-slate-400">{{ opt.desc }}</p>
                      </div>
                      <PhCheck v-if="selectedJenis === opt.val" :size="14" weight="bold" class="text-primary dark:text-cyan-400 shrink-0" />
                    </button>
                  </div>
                </transition>
              </div>

              <!-- Divider 2 -->
              <div
                class="w-px h-6 bg-slate-200/80 dark:bg-slate-700 shrink-0 transition-opacity"
                :class="{ 'opacity-0': activeDropdown === 'jenis' || activeDropdown === 'price' }"
              ></div>

              <!-- Segment 3: Rentang Budget (Clean Selector ala Rukita) -->
              <div class="relative min-w-[170px] xl:min-w-[195px]">
                <button
                  type="button"
                  @click.stop="toggleDropdown('price')"
                  class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-full text-left transition-all cursor-pointer group/price"
                  :class="activeDropdown === 'price' ? 'bg-white/90 dark:bg-slate-800 shadow-xs' : 'hover:bg-white/50 dark:hover:bg-slate-800/60'"
                >
                  <div class="flex items-center gap-2.5 min-w-0">
                    <div
                      class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 transition-colors"
                      :class="selectedPriceRange ? 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400' : 'bg-slate-100/80 dark:bg-slate-800 text-slate-500 dark:text-slate-400 group-hover/price:text-primary dark:group-hover/price:text-cyan-400 group-hover/price:bg-primary/10'"
                    >
                      <PhCurrencyCircleDollar :size="18" weight="bold" />
                    </div>
                    <span
                      class="text-xs xl:text-sm font-medium whitespace-nowrap leading-tight"
                      :class="selectedPriceRange ? 'text-primary dark:text-cyan-400 font-semibold' : 'text-slate-600 dark:text-slate-300'"
                    >
                      {{ selectedPriceRange ? getPriceLabel(selectedPriceRange) : 'Semua Harga' }}
                    </span>
                  </div>
                  <PhCaretDown
                    :size="13"
                    weight="bold"
                    class="text-slate-400 transition-transform duration-200 shrink-0 ml-1"
                    :class="{ 'rotate-180 text-primary dark:text-cyan-400': activeDropdown === 'price' }"
                  />
                </button>

                <!-- Budget Dropdown Menu (Positioned to right-0 so it never overflows to the right) -->
                <transition
                  enter-active-class="transition duration-150 ease-out"
                  enter-from-class="transform scale-95 opacity-0 -translate-y-1"
                  enter-to-class="transform scale-100 opacity-100 translate-y-0"
                  leave-active-class="transition duration-100 ease-in"
                  leave-from-class="transform scale-100 opacity-100 translate-y-0"
                  leave-to-class="transform scale-95 opacity-0 -translate-y-1"
                >
                  <div
                    v-if="activeDropdown === 'price'"
                    class="absolute top-full right-0 mt-3 w-72 max-h-[360px] overflow-y-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-white/60 dark:border-slate-700 p-2.5 z-50 select-none"
                    @click.stop
                  >
                    <div class="px-3 py-1.5 mb-1 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                      <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Rentang Budget</span>
                      <button
                        v-if="selectedPriceRange"
                        @click.stop="selectPrice('')"
                        class="text-[11px] font-semibold text-primary dark:text-cyan-400 hover:underline cursor-pointer"
                        type="button"
                      >
                        Reset
                      </button>
                    </div>
                    <button
                      v-for="pOpt in priceOptions"
                      :key="pOpt.val"
                      type="button"
                      @click.stop="selectPrice(pOpt.val)"
                      class="w-full flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-left"
                      :class="selectedPriceRange === pOpt.val
                        ? 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-cyan-400 font-bold'
                        : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 hover:text-slate-900 dark:hover:text-white'"
                    >
                      <div>
                        <p class="leading-snug">{{ pOpt.label }}</p>
                        <p class="text-[11px] font-normal text-slate-500 dark:text-slate-400">{{ pOpt.desc }}</p>
                      </div>
                      <PhCheck v-if="selectedPriceRange === pOpt.val" :size="14" weight="bold" class="text-primary dark:text-cyan-400 shrink-0" />
                    </button>
                  </div>
                </transition>
              </div>

              <!-- Search CTA Button -->
              <button
                @click="handleSearch"
                class="bg-primary hover:bg-primary-hover text-white px-7 py-2.5 rounded-full text-sm font-bold flex items-center justify-center gap-2 transition-all shadow-md hover:shadow-lg hover:shadow-primary/25 active:scale-95 whitespace-nowrap cursor-pointer shrink-0 ml-1.5"
                type="button"
              >
                <PhMagnifyingGlass :size="17" weight="bold" class="select-none" />
                <span>Cari Kos</span>
              </button>
            </div>

            <!-- Slider Indicators (Sejajar rapi di kiri bawah Search Bar) -->
            <div v-if="activeBanners.length > 1" class="flex items-center gap-2 mt-4 px-1 justify-start">
              <button
                v-for="(b, idx) in activeBanners"
                :key="idx"
                @click="goToSlide(idx)"
                class="py-1 px-1 first:pl-0 flex items-center justify-center cursor-pointer focus:outline-none transition-transform hover:scale-125 active:scale-95"
                :title="`Pindah ke foto ${idx + 1}`"
                type="button"
              >
                <span
                  class="rounded-full transition-all duration-300 block"
                  :class="idx === currentSlideIndex
                    ? 'w-6 h-2 bg-amber-400 shadow-sm ring-2 ring-amber-400/40'
                    : 'w-2 h-2 bg-white/50 hover:bg-amber-400/80'"
                ></span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Popular Kos Section (Directly below Hero for Instant Gratification) -->
    <section class="max-w-7xl mx-auto w-full px-margin pt-8 pb-space-xl">
      <!-- Section Header -->
      <div class="flex items-center justify-between gap-space-md mb-space-lg">
        <div class="space-y-1">
          <h2 class="text-2xl font-bold text-on-surface tracking-tight">Kos Populer</h2>
          <p class="text-xs text-on-surface-variant">Paling banyak diminati dan berlokasi strategis di berbagai kota di Indonesia</p>
        </div>
        <router-link
          to="/kos"
          class="text-xs font-semibold text-primary hover:text-primary-container flex items-center gap-1 group"
        >
          <span>Lihat Semua</span>
          <PhArrowRight :size="16" weight="bold" class="group-hover:translate-x-1 transition-transform select-none" />
        </router-link>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg">
        <div v-for="i in 6" :key="i" class="h-80 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 animate-pulse"></div>
      </div>

      <!-- Cards Grid -->
      <div v-else-if="kosList.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg">
        <article
          v-for="kos in kosList"
          :key="kos.id"
          class="bg-surface-container-lowest rounded-2xl shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden group border border-slate-100 dark:border-slate-800"
        >
          <!-- Thumbnail Image (16:9 Cinematic Aspect Video) -->
          <div class="relative w-full aspect-video overflow-hidden bg-surface-container">
            <img
              :src="getImageForKos(kos)"
              :alt="kos.nama"
              loading="lazy"
              decoding="async"
              class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
              @error="(e) => { e.target.src = getFallbackKosPhoto(kos.id) }"
            />
            <div class="absolute top-3 left-3 flex items-center gap-1.5 flex-wrap">
              <span
                v-if="kos.rating_rata_rata && Number(kos.rating_rata_rata) >= 4.5"
                class="bg-accent text-white text-[10px] font-bold px-2 py-0.5 rounded-full shadow-xs tracking-wide"
              >
                Top Rating
              </span>
              <GenderBadge :jenis="kos.jenis" />
              <span
                class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-500 text-white shadow-xs backdrop-blur-xs select-none"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                Aktif
              </span>
            </div>
            <button
              @click.stop.prevent="handleToggleFavorite(kos)"
              class="absolute top-3 right-3 min-w-[36px] min-h-[36px] sm:min-w-[40px] sm:min-h-[40px] rounded-full bg-surface-container-lowest/90 backdrop-blur-sm flex items-center justify-center shadow-sm transition-all"
              :class="favoritesStore.isFavorite(kos.id) ? 'text-error hover:scale-110' : 'text-secondary hover:text-error hover:scale-105'"
              :title="favoritesStore.isFavorite(kos.id) ? 'Hapus dari Favorit' : 'Simpan Kos ke Favorit'"
              type="button"
            >
              <PhHeart
                :size="18"
                :weight="favoritesStore.isFavorite(kos.id) ? 'fill' : 'bold'"
                class="select-none"
              />
            </button>
          </div>

          <!-- Card Body -->
          <div class="p-space-md flex-1 flex flex-col justify-between space-y-space-sm">
            <div>
              <div class="flex items-center justify-between gap-space-xs mb-1">
                <router-link :to="`/kos/${kos.id}`" class="text-base font-bold text-on-surface group-hover:text-primary transition-colors truncate">
                  {{ kos.nama }}
                </router-link>
                <div class="flex items-center gap-1 text-on-surface text-xs">
                  <PhStar :size="14" weight="fill" class="text-amber-500 select-none" />
                  <span class="font-semibold">{{ kos.rating_rata_rata ? Number(kos.rating_rata_rata).toFixed(1) : 'Baru' }}</span>
                  <span v-if="kos.ulasan_count" class="text-[10px] text-slate-400 font-normal">({{ kos.ulasan_count }})</span>
                </div>
              </div>

              <div class="flex items-center gap-1 text-on-surface-variant text-xs mb-space-sm">
                <PhMapPin :size="14" weight="bold" class="text-primary select-none shrink-0" />
                <span class="truncate">{{ kos.alamat }}</span>
              </div>

              <!-- Facilities Badges -->
              <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <span
                  v-for="fas in (kos.fasilitas || []).slice(0, 3)"
                  :key="fas.id"
                  class="inline-flex items-center gap-1 bg-surface-container-low text-primary text-[11px] font-semibold px-2.5 py-1 rounded-full"
                >
                  <PhCheckCircle :size="13" weight="bold" class="select-none shrink-0" />
                  <span>{{ fas.nama }}</span>
                </span>
                <span v-if="(kos.fasilitas || []).length > 3" class="text-[11px] text-on-surface-variant">
                  +{{ kos.fasilitas.length - 3 }} lainnya
                </span>
              </div>
            </div>

            <!-- Price & Action -->
            <div class="pt-space-sm border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <span class="text-base font-bold text-primary dark:text-cyan-400">{{ formatRupiah(kos.harga) }}</span>
                <span class="text-xs text-on-surface-variant font-normal"> / bln</span>
              </div>
              <div class="flex items-center gap-1.5 shrink-0">
                <button
                  @click.stop.prevent="handleWhatsAppInquiry(kos)"
                  class="px-2.5 py-1.5 bg-emerald-50 dark:bg-emerald-950/50 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 hover:text-emerald-800 dark:hover:text-emerald-200 text-xs font-semibold rounded-lg transition-colors flex items-center gap-1 border border-emerald-200/80 dark:border-emerald-800/70 cursor-pointer active:scale-95 shadow-2xs"
                  title="Hubungi Pemilik via WhatsApp"
                  type="button"
                >
                  <PhWhatsappLogo :size="15" weight="fill" class="shrink-0 text-emerald-600 dark:text-emerald-400" />
                  <span>WA</span>
                </button>
                <router-link
                  :to="`/kos/${kos.id}`"
                  class="px-3.5 py-1.5 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl transition shadow-xs active:scale-95"
                >
                  Lihat Detail
                </router-link>
              </div>
            </div>
          </div>
        </article>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-12 bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800">
        <p class="text-sm text-on-surface-variant">Belum ada properti kos yang tersedia.</p>
      </div>
    </section>

    <!-- Campus & City Quick Shortcuts Replacement: Visual City Cards Carousel -->
    <section class="max-w-7xl mx-auto w-full px-margin pb-8 sm:pb-10">
      <div class="flex items-center justify-between gap-3 mb-3.5 sm:mb-4">
        <div>
          <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-100 tracking-tight">Cari Kos Berdasarkan Kota</h2>
        </div>
        <div class="flex items-center">
          <button
            @click="scrollCarousel('city', 'right')"
            type="button"
            class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 border border-slate-200/90 dark:border-slate-700 shadow-xs flex items-center justify-center text-slate-700 dark:text-slate-200 hover:text-slate-900 dark:hover:text-white transition-all cursor-pointer active:scale-95 shrink-0"
            title="Geser kota selanjutnya"
          >
            <PhCaretRight :size="16" weight="bold" />
          </button>
        </div>
      </div>

      <div
        ref="cityContainerRef"
        class="flex items-center gap-3 sm:gap-4 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden py-1 px-0.5 scroll-smooth snap-x"
      >
        <div
          v-for="city in popularCitiesList"
          :key="city.name"
          @click="searchByCity(city.name)"
          class="group relative min-w-[170px] sm:min-w-[195px] md:min-w-[215px] w-[170px] sm:w-[195px] md:w-[215px] h-[105px] sm:h-[115px] md:h-[125px] rounded-2xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-300 cursor-pointer snap-start shrink-0 active:scale-95 select-none"
        >
          <img
            :src="city.image"
            :alt="city.name"
            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
            loading="lazy"
          />
          <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-transparent"></div>
          <div class="absolute bottom-3 left-3 flex items-center gap-1.5 text-white">
            <PhMapPin :size="16" weight="fill" class="text-white drop-shadow-sm shrink-0" />
            <span class="font-bold text-sm sm:text-base leading-none drop-shadow-sm">{{ city.name }}</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Visual Campus Cards Carousel -->
    <section class="max-w-7xl mx-auto w-full px-margin pb-8 sm:pb-10">
      <div class="flex items-center justify-between gap-3 mb-3.5 sm:mb-4">
        <div>
          <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-100 tracking-tight">Cari Kos Berdasarkan Kampus</h2>
        </div>
        <div class="flex items-center">
          <button
            @click="scrollCarousel('campus', 'right')"
            type="button"
            class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 border border-slate-200/90 dark:border-slate-700 shadow-xs flex items-center justify-center text-slate-700 dark:text-slate-200 hover:text-slate-900 dark:hover:text-white transition-all cursor-pointer active:scale-95 shrink-0"
            title="Geser kampus selanjutnya"
          >
            <PhCaretRight :size="16" weight="bold" />
          </button>
        </div>
      </div>

      <div
        ref="campusContainerRef"
        class="flex items-center gap-3 sm:gap-4 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden py-1 px-0.5 scroll-smooth snap-x"
      >
        <div
          v-for="campus in popularCampusesList"
          :key="campus.name"
          @click="searchByCampus(campus.query)"
          class="group relative min-w-[170px] sm:min-w-[195px] md:min-w-[215px] w-[170px] sm:w-[195px] md:w-[215px] h-[105px] sm:h-[115px] md:h-[125px] rounded-2xl overflow-hidden shadow-xs hover:shadow-md transition-all duration-300 cursor-pointer snap-start shrink-0 active:scale-95 select-none"
        >
          <img
            :src="campus.image"
            :alt="campus.name"
            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
            loading="lazy"
          />
          <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent"></div>
          <div class="absolute bottom-2.5 left-3 text-white">
            <p class="font-black text-lg sm:text-xl leading-none drop-shadow-md tracking-wide">{{ campus.name }}</p>
            <div class="flex items-center gap-1 text-[11px] sm:text-xs text-slate-200 mt-1 font-medium drop-shadow-sm">
              <PhMapPin :size="12" weight="fill" class="text-slate-300 shrink-0" />
              <span>{{ campus.city }}</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Platform Advantages Band (Keunggulan Kostara: Horizontal Media Cards) -->
    <section id="tentang" class="max-w-7xl mx-auto w-full px-margin pb-space-xl">
      <div class="mb-4">
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-slate-100 tracking-tight">Keunggulan Kostara</h2>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4 lg:gap-5">
        <div
          v-for="item in advantagesList"
          :key="item.title"
          class="bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition-all flex items-center gap-3.5 sm:gap-4 group"
        >
          <div class="w-24 sm:w-28 md:w-24 lg:w-32 h-20 sm:h-22 md:h-20 lg:h-22 rounded-xl overflow-hidden shrink-0 bg-slate-100 dark:bg-slate-800">
            <img
              :src="item.image"
              :alt="item.title"
              class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
              loading="lazy"
              decoding="async"
            />
          </div>
          <div class="flex-1 min-w-0">
            <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-slate-100 group-hover:text-primary dark:group-hover:text-cyan-400 transition-colors leading-snug">
              {{ item.title }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 sm:mt-1.5 leading-relaxed">
              {{ item.desc }}
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- Mobile Search Detail Pop-up Modal -->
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
          v-if="isMobileSearchOpen"
          class="fixed inset-0 z-[2000] flex items-end sm:items-center justify-center bg-slate-950/65 backdrop-blur-xs p-0 sm:p-4 select-auto"
          @click.self="closeMobileSearchModal"
        >
          <div
            class="w-full sm:max-w-md bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-800 max-h-[88vh] flex flex-col overflow-hidden animate-in fade-in slide-in-from-bottom-4 duration-200"
          >
          <!-- Modal Header -->
          <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/50 dark:bg-slate-800/50">
            <div>
              <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Cari Properti Kos</h3>
              <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tentukan filter pencarian lebih detail</p>
            </div>
            <button
              @click="closeMobileSearchModal"
              type="button"
              class="w-10 h-10 min-w-[40px] rounded-full flex items-center justify-center text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-800 transition cursor-pointer active:scale-95"
              aria-label="Tutup pencarian"
              title="Tutup"
            >
              <PhX :size="18" weight="bold" />
            </button>
          </div>

          <!-- Modal Body -->
          <div class="p-5 space-y-4 overflow-y-auto">
            <!-- 1. Lokasi / Area -->
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Lokasi / Area / Kampus</label>
              <div class="flex items-center gap-2.5 px-3.5 py-2.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl focus-within:bg-white dark:focus-within:bg-slate-800 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/15 transition">
                <PhMapPin :size="20" weight="fill" class="text-primary/70 dark:text-cyan-400 shrink-0" />
                <input
                  v-model="searchQuery"
                  type="text"
                  class="w-full bg-transparent text-sm font-semibold text-slate-800 dark:text-slate-100 placeholder:text-slate-400 border-none focus:outline-none focus:ring-0 p-0 leading-tight"
                  placeholder="Nama kota, jalan, area, atau kampus..."
                  @keyup.enter="handleMobileSearchSubmit"
                />
                <button
                  v-if="searchQuery"
                  @click="searchQuery = ''"
                  type="button"
                  class="p-1 rounded-full text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                >
                  <PhXCircle :size="16" weight="fill" />
                </button>
              </div>
            </div>

            <!-- 2. Tipe Hunian (Segmented Buttons) -->
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Tipe Hunian</label>
              <div class="grid grid-cols-4 gap-2">
                <button
                  v-for="opt in jenisOptions"
                  :key="opt.val"
                  @click="selectedJenis = opt.val"
                  type="button"
                  class="py-2.5 px-2 rounded-xl text-xs font-semibold text-center transition border cursor-pointer"
                  :class="selectedJenis === opt.val ? 'bg-primary text-white border-primary shadow-xs' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'"
                >
                  {{ opt.label }}
                </button>
              </div>
            </div>

            <!-- 3. Durasi Sewa (Harian, Mingguan, Bulanan) -->
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Durasi Sewa</label>
              <div class="grid grid-cols-4 gap-2">
                <button
                  v-for="dOpt in durasiOptions"
                  :key="dOpt.val"
                  @click="selectedDurasi = dOpt.val"
                  type="button"
                  class="py-2.5 px-2 rounded-xl text-xs font-semibold text-center transition border cursor-pointer"
                  :class="selectedDurasi === dOpt.val ? 'bg-primary text-white border-primary shadow-xs' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'"
                >
                  {{ dOpt.label }}
                </button>
              </div>
            </div>

            <!-- 4. Rentang Harga (Budget Cards) -->
            <div class="space-y-1.5">
              <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Rentang Budget</label>
              <div class="grid grid-cols-2 gap-2">
                <button
                  v-for="pOpt in priceOptions"
                  :key="pOpt.val"
                  @click="selectedPriceRange = pOpt.val"
                  type="button"
                  class="py-2.5 px-3 rounded-xl text-xs font-semibold text-left transition border cursor-pointer flex items-center justify-between"
                  :class="selectedPriceRange === pOpt.val ? 'bg-primary text-white border-primary shadow-xs' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700'"
                >
                  <div class="min-w-0">
                    <p class="truncate leading-tight">{{ pOpt.label }}</p>
                    <p class="text-[10px] opacity-75 font-normal truncate">{{ pOpt.desc }}</p>
                  </div>
                  <span v-if="selectedPriceRange === pOpt.val" class="w-2 h-2 rounded-full bg-amber-400 shrink-0 ml-1"></span>
                </button>
              </div>
            </div>

            <!-- 4. Pencarian Populer (1 Baris Scrollable) -->
            <div class="space-y-1.5 pt-1">
              <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Pilihan Cepat Populer</label>
              <div class="flex items-center gap-1.5 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden flex-nowrap pb-1">
                <button
                  v-for="(tag, tIdx) in quickTags"
                  :key="tIdx"
                  @click="applyQuickTag(tag)"
                  type="button"
                  class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-medium transition cursor-pointer border shrink-0 whitespace-nowrap"
                  :class="isTagActive(tag) ? 'bg-amber-400 text-slate-900 border-amber-300 font-bold shadow-xs' : 'bg-slate-100 dark:bg-slate-800 hover:bg-slate-200/70 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200/70 dark:border-slate-700'"
                >
                  {{ tag.label }}
                </button>
              </div>
            </div>
          </div>

          <!-- Modal Footer CTA -->
          <div class="p-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 flex items-center gap-3">
            <button
              @click="resetSearchFilters"
              type="button"
              class="px-4 py-3 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-700 transition cursor-pointer"
            >
              Reset
            </button>
            <button
              @click="handleMobileSearchSubmit"
              type="button"
              class="flex-1 py-3 px-5 rounded-xl bg-primary hover:bg-[#083569] text-white text-sm font-bold shadow-md hover:shadow-lg active:scale-95 transition flex items-center justify-center gap-2 cursor-pointer"
            >
              <PhMagnifyingGlass :size="18" weight="bold" />
              <span>Tampilkan Kos</span>
            </button>
          </div>
        </div>
      </div>
    </transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import { useFavoritesStore } from '../stores/favorites'
import { useUiStore } from '../stores/ui'
import api from '../services/api'
import GenderBadge from '../components/GenderBadge.vue'
import { openWhatsAppChat, buildInquiryTemplate } from '../utils/whatsapp'
import { resolveImageUrl, getKosThumbnail, getFallbackKosPhoto } from '../utils/media'
import {
  PhMagnifyingGlass,
  PhBed,
  PhCurrencyCircleDollar,
  PhMapPin,
  PhShieldCheck,
  PhWhatsappLogo,
  PhArrowRight,
  PhHeart,
  PhStar,
  PhCheckCircle,
  PhCheck,
  PhTrendUp,
  PhCaretDown,
  PhCaretLeft,
  PhCaretRight,
  PhXCircle,
  PhSlidersHorizontal,
  PhX,
  PhPause,
  PhPlay,
  PhGraduationCap
} from '@phosphor-icons/vue'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()
const favoritesStore = useFavoritesStore()
const ui = useUiStore()

const searchQuery = ref('')
const selectedJenis = ref('')
const selectedDurasi = ref('')
const selectedPriceRange = ref('')
const kosList = ref([])
const loading = ref(false)

// Desktop Dropdowns & Popovers
const searchBarContainerRef = ref(null)
const locationInputRef = ref(null)
const activeDropdown = ref(null) // 'location' | 'jenis' | 'price' | null

const popularCities = ['Yogyakarta', 'Jakarta', 'Bandung', 'Surabaya', 'Malang', 'Semarang']

const toggleDropdown = (name) => {
  if (activeDropdown.value === name) {
    activeDropdown.value = null
  } else {
    activeDropdown.value = name
  }
}

const selectJenis = (val) => {
  selectedJenis.value = val
  activeDropdown.value = null
}

const selectPrice = (val) => {
  selectedPriceRange.value = val
  activeDropdown.value = null
}

const selectCity = (city) => {
  searchQuery.value = city
  activeDropdown.value = null
}

const focusLocationInput = () => {
  activeDropdown.value = 'location'
  locationInputRef.value?.focus()
}

const getJenisLabel = (val) => {
  if (!val) return 'Semua Tipe'
  const found = jenisOptions.find((o) => o.val === val)
  return found ? (found.val ? `Kos ${found.label}` : 'Semua Tipe') : 'Semua Tipe'
}

const getPriceLabel = (val) => {
  if (!val) return 'Semua Harga'
  const found = priceOptions.find((o) => o.val === val)
  return found ? found.label : 'Semua Harga'
}

const handleClickOutside = (e) => {
  if (searchBarContainerRef.value && !searchBarContainerRef.value.contains(e.target)) {
    activeDropdown.value = null
  }
}

// Mobile Search Modal State
const isMobileSearchOpen = ref(false)

const openMobileSearchModal = () => {
  isMobileSearchOpen.value = true
}

const closeMobileSearchModal = () => {
  isMobileSearchOpen.value = false
}

const jenisOptions = [
  { label: 'Semua', val: '', desc: 'Semua tipe hunian' },
  { label: 'Putra', val: 'putra', desc: 'Khusus pria' },
  { label: 'Putri', val: 'putri', desc: 'Khusus wanita' },
  { label: 'Campur', val: 'campur', desc: 'Pria & wanita' }
]

const durasiOptions = [
  { label: 'Semua', val: '' },
  { label: 'Harian', val: 'harian' },
  { label: 'Mingguan', val: 'mingguan' },
  { label: 'Bulanan', val: 'bulanan' }
]

const priceOptions = [
  { label: 'Semua Harga', val: '', desc: 'Tanpa batas budget' },
  { label: '< Rp 1 Juta', val: 'under1000', desc: 'Hemat & ekonomis' },
  { label: 'Rp 1 - 2 Juta', val: '1000-2000', desc: 'Standar paling populer' },
  { label: 'Rp 2 - 3.5 Juta', val: '2000-3500', desc: 'Kamar mandi dalam & AC' },
  { label: '> Rp 3.5 Juta', val: 'above3500', desc: 'Eksklusif & premium' }
]

const activeSearchSummary = computed(() => {
  const parts = []
  if (searchQuery.value) parts.push(searchQuery.value)
  if (selectedJenis.value) {
    const formatted = selectedJenis.value.charAt(0).toUpperCase() + selectedJenis.value.slice(1)
    parts.push(`Kos ${formatted}`)
  }
  if (selectedDurasi.value) {
    parts.push(selectedDurasi.value.charAt(0).toUpperCase() + selectedDurasi.value.slice(1))
  }
  if (selectedPriceRange.value === 'under1000') parts.push('< Rp 1jt')
  else if (selectedPriceRange.value === '1000-2000') parts.push('Rp 1 - 2jt')
  else if (selectedPriceRange.value === '2000-3500') parts.push('Rp 2 - 3.5jt')
  else if (selectedPriceRange.value === 'above3500') parts.push('> Rp 3.5jt')

  if (parts.length > 0) {
    return {
      title: parts[0],
      subtitle: parts.slice(1).join(' • ') || 'Filter aktif'
    }
  }
  return null
})

const resetSearchFilters = () => {
  searchQuery.value = ''
  selectedJenis.value = ''
  selectedDurasi.value = ''
  selectedPriceRange.value = ''
}

const handleMobileSearchSubmit = () => {
  closeMobileSearchModal()
  handleSearch()
}

// Popular Quick Tags
const quickTags = [
  { label: 'Yogyakarta', type: 'city', val: 'Yogyakarta' },
  { label: 'Jakarta', type: 'city', val: 'Jakarta' },
  { label: 'Bandung', type: 'city', val: 'Bandung' },
  { label: 'Kos Putri', type: 'jenis', val: 'putri' },
  { label: 'Kos Putra', type: 'jenis', val: 'putra' },
  { label: '< Rp 1 Juta', type: 'price', val: 'under1000' }
]

// Carousel Containers Ref
const cityContainerRef = ref(null)
const campusContainerRef = ref(null)

const scrollCarousel = (type, direction = 'right') => {
  const container = type === 'city' ? cityContainerRef.value : campusContainerRef.value
  if (!container) return
  const scrollAmount = direction === 'right' ? 360 : -360

  // If at the end and scrolling right, loop back to beginning
  if (direction === 'right' && container.scrollLeft + container.clientWidth >= container.scrollWidth - 15) {
    container.scrollTo({ left: 0, behavior: 'smooth' })
    return
  }
  container.scrollBy({ left: scrollAmount, behavior: 'smooth' })
}

const searchByCity = (cityName) => {
  searchQuery.value = cityName
  handleSearch()
}

// Popular Cities List (Visual Cards with iconic landmarks)
const popularCitiesList = [
  {
    name: 'Jakarta',
    image: '/images/cities/jakarta.jpg'
  },
  {
    name: 'Bandung',
    image: '/images/cities/bandung.jpg'
  },
  {
    name: 'Yogyakarta',
    image: '/images/cities/yogyakarta.jpg'
  },
  {
    name: 'Semarang',
    image: '/images/cities/semarang.jpg'
  },
  {
    name: 'Surabaya',
    image: '/images/cities/surabaya.jpg'
  },
  {
    name: 'Malang',
    image: '/images/cities/malang.jpg'
  },
  {
    name: 'Surakarta',
    image: '/images/cities/surakarta.jpg'
  },
  {
    name: 'Denpasar',
    image: '/images/cities/denpasar.jpg'
  }
]

// Popular Campus Directory (Visual Cards with iconic campus buildings)
const popularCampusesList = [
  {
    name: 'UI',
    city: 'Depok',
    query: 'UI',
    image: '/images/campuses/ui.jpg'
  },
  {
    name: 'UGM',
    city: 'Yogyakarta',
    query: 'UGM',
    image: '/images/campuses/ugm.jpg'
  },
  {
    name: 'ITB',
    city: 'Bandung',
    query: 'ITB',
    image: '/images/campuses/itb.jpg'
  },
  {
    name: 'UNDIP',
    city: 'Semarang',
    query: 'UNDIP',
    image: '/images/campuses/undip.jpg'
  },
  {
    name: 'UNAIR',
    city: 'Surabaya',
    query: 'UNAIR',
    image: '/images/campuses/unair.jpg'
  },
  {
    name: 'UB',
    city: 'Malang',
    query: 'Brawijaya',
    image: '/images/campuses/ub.jpg'
  },
  {
    name: 'ITS',
    city: 'Surabaya',
    query: 'ITS',
    image: '/images/campuses/its.jpg'
  },
  {
    name: 'UNS',
    city: 'Surakarta',
    query: 'UNS',
    image: '/images/campuses/uns.jpg'
  }
]

// Keunggulan Kostara (Horizontal Media Cards ala image.png)
const advantagesList = [
  {
    title: 'Peta Lokasi Presisi',
    desc: 'Temukan lokasi kos dengan mudah melalui peta digital.',
    image: '/images/features/peta-presisi.jpg'
  },
  {
    title: 'Fasilitas & Harga Transparan',
    desc: 'Lihat fasilitas dan harga kos secara jelas.',
    image: '/images/features/fasilitas-transparan.jpg'
  },
  {
    title: 'Hubungi Langsung Pemilik',
    desc: 'Komunikasi langsung dengan pemilik kos.',
    image: '/images/features/hubungi-pemilik.jpg'
  }
]

const searchByCampus = (query) => {
  searchQuery.value = query
  handleSearch()
}

const isTagActive = (tag) => {
  if (tag.type === 'city') return searchQuery.value.trim().toLowerCase() === tag.val.toLowerCase()
  if (tag.type === 'jenis') return selectedJenis.value === tag.val
  if (tag.type === 'price') return selectedPriceRange.value === tag.val
  return false
}

const applyQuickTag = (tag) => {
  if (tag.type === 'city') {
    searchQuery.value = searchQuery.value === tag.val ? '' : tag.val
  } else if (tag.type === 'jenis') {
    selectedJenis.value = selectedJenis.value === tag.val ? '' : tag.val
  } else if (tag.type === 'price') {
    selectedPriceRange.value = selectedPriceRange.value === tag.val ? '' : tag.val
  }
  if (!isMobileSearchOpen.value) {
    handleSearch()
  }
}

// Hero Banner Slider State
const defaultSlides = [
  {
    id: 1,
    judul: 'Kos Nyaman, Hidup Lebih Mudah',
    subjudul: 'Temukan kos terbaik sesuai kebutuhanmu.\nLokasi strategis, fasilitas lengkap, harga transparan.',
    badge_text: 'Cari kos di seluruh Indonesia',
    gambar_url: 'https://images.unsplash.com/photo-1595526114035-0d45ed16cfbf?q=75&w=1400&auto=format&fit=crop'
  },
  {
    id: 2,
    judul: 'Hunian Idaman, Dekat Kampus & Kantor',
    subjudul: 'Fasilitas lengkap dengan akses mudah, WiFi super cepat, dan lingkungan nyaman.',
    badge_text: 'Pilihan Hunian Eksklusif & Nyaman',
    gambar_url: 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?q=75&w=1400&auto=format&fit=crop'
  },
  {
    id: 3,
    judul: 'Pesan Kamar Kos, Langsung Huni',
    subjudul: 'Kemudahan reservasi langsung ke pemilik properti tanpa biaya tersembunyi.',
    badge_text: 'Sewa Transparan Bebas Cemas',
    gambar_url: 'https://images.unsplash.com/photo-1540518614846-7ede433c4ef7?q=75&w=1400&auto=format&fit=crop'
  },
  {
    id: 4,
    judul: 'Kenyamanan Maksimal, Harga Bersahabat',
    subjudul: 'Temukan kamar sewa dengan ulasan riil dan foto kondisi asli yang terverifikasi.',
    badge_text: 'Ribuan Pilihan Kos Terverifikasi',
    gambar_url: 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?q=75&w=1400&auto=format&fit=crop'
  }
]

const banners = ref([])
const currentSlideIndex = ref(0)
let sliderTimer = null
const isHovered = ref(false)

const activeBanners = computed(() => {
  if (banners.value && banners.value.length > 0) {
    return banners.value
  }
  return defaultSlides
})

const currentBanner = computed(() => {
  const list = activeBanners.value
  if (!list || list.length === 0) return defaultSlides[0]
  return list[currentSlideIndex.value % list.length]
})

// Splits title cleanly: breaks onto a new line at explicit comma/pipe/newline, otherwise highlights trailing words inline
const formattedTitle = computed(() => {
  const raw = currentBanner.value?.judul || 'Kos Nyaman, Hidup Lebih Mudah'
  const full = raw.replace(/\s+/g, ' ').trim()

  if (full.includes('\n') || raw.includes('\n')) {
    const lines = raw.split('\n').map((s) => s.trim()).filter(Boolean)
    if (lines.length > 1) {
      return {
        part1: lines[0],
        part2: lines.slice(1).join(' '),
        breakLine: true,
      }
    }
  }

  if (full.includes('|')) {
    const [first, ...rest] = full.split('|')
    return {
      part1: first.trim(),
      part2: rest.join(' ').trim(),
      breakLine: true,
    }
  }

  if (full.includes(',')) {
    const commaIdx = full.indexOf(',')
    const first = full.slice(0, commaIdx + 1).trim()
    const second = full.slice(commaIdx + 1).trim()
    return {
      part1: first,
      part2: second,
      breakLine: Boolean(second),
    }
  }

  const words = full.split(' ')
  if (words.length > 2) {
    const highlightCount = words.length >= 4 ? 2 : 1
    return {
      part1: words.slice(0, words.length - highlightCount).join(' '),
      part2: words.slice(words.length - highlightCount).join(' '),
      breakLine: false,
    }
  }

  return {
    part1: full,
    part2: '',
    breakLine: false,
  }
})

const nextSlide = () => {
  if (activeBanners.value.length <= 1) return
  currentSlideIndex.value = (currentSlideIndex.value + 1) % activeBanners.value.length
}

const prevSlide = () => {
  if (activeBanners.value.length <= 1) return
  currentSlideIndex.value = (currentSlideIndex.value - 1 + activeBanners.value.length) % activeBanners.value.length
}

const isAutoPlayPaused = ref(false)

const toggleAutoPlay = () => {
  isAutoPlayPaused.value = !isAutoPlayPaused.value
}

let touchStartX = 0
let touchEndX = 0

const onTouchStart = (e) => {
  isHovered.value = true
  if (e.changedTouches && e.changedTouches[0]) {
    touchStartX = e.changedTouches[0].screenX
  }
}

const onTouchEnd = (e) => {
  isHovered.value = false
  if (e.changedTouches && e.changedTouches[0]) {
    touchEndX = e.changedTouches[0].screenX
    if (touchStartX - touchEndX > 50) {
      nextSlide()
    } else if (touchEndX - touchStartX > 50) {
      prevSlide()
    }
  }
}

const goToSlide = (idx) => {
  currentSlideIndex.value = idx
  startSlider()
}

const startSlider = () => {
  stopSlider()
  sliderTimer = setInterval(() => {
    if (
      !isHovered.value &&
      !isAutoPlayPaused.value &&
      activeDropdown.value === null &&
      !isMobileSearchOpen.value &&
      activeBanners.value.length > 1
    ) {
      nextSlide()
    }
  }, 6000)
}

const stopSlider = () => {
  if (sliderTimer) {
    clearInterval(sliderTimer)
    sliderTimer = null
  }
}

const fetchHeroBanners = async () => {
  try {
    const res = await api.get('/hero-banners')
    if (res.data?.data && res.data.data.length > 0) {
      banners.value = res.data.data
      // Lazily preload only the second banner so initial load stays fast
      if (res.data.data[1]?.gambar_url) {
        setTimeout(() => {
          const img = new Image()
          img.src = resolveImageUrl(res.data.data[1].gambar_url)
        }, 800)
      }
    }
  } catch (err) {
    // Graceful fallback to defaultSlides
  }
}

const handleWhatsAppInquiry = (kos) => {
  const phone = kos.pemilik?.telepon || kos.pemilik?.no_hp
  const ownerName = kos.pemilik?.nama || 'Pemilik Kos'
  const kosUrl = `${window.location.origin}/kos/${kos.id}`
  const message = buildInquiryTemplate({
    ownerName,
    kosName: kos.nama || 'Kos',
    kosUrl,
  })

  if (!phone) {
    ui.info(`Nomor WhatsApp pemilik ${kos.nama} belum tersedia. Silakan periksa halaman detail properti.`)
    router.push(`/kos/${kos.id}`)
    return
  }

  openWhatsAppChat(phone, message)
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

const formatRupiah = (val) => {
  if (!val) return 'Rp 0'
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val)
}

const handleSearch = () => {
  activeDropdown.value = null
  const query = {}
  if (searchQuery.value) query.q = searchQuery.value
  if (selectedJenis.value) query.jenis = selectedJenis.value
  if (selectedDurasi.value) query.durasi = selectedDurasi.value

  if (selectedPriceRange.value === 'under1000') {
    query.harga_max = 1000000
  } else if (selectedPriceRange.value === '1000-2000') {
    query.harga_min = 1000000
    query.harga_max = 2000000
  } else if (selectedPriceRange.value === '2000-3500') {
    query.harga_min = 2000000
    query.harga_max = 3500000
  } else if (selectedPriceRange.value === 'above3500') {
    query.harga_min = 3500000
  }

  router.push({ path: '/kos', query })
}

const fetchPopularKos = async () => {
  loading.value = true
  try {
    const res = await api.get('/kos', { params: { per_page: 6 } })
    kosList.value = res.data.data || []
  } catch (err) {
    // Abaikan error saat fetch
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  Promise.allSettled([fetchPopularKos(), fetchHeroBanners()])
  startSlider()
  window.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  stopSlider()
  window.removeEventListener('click', handleClickOutside)
})
</script>
