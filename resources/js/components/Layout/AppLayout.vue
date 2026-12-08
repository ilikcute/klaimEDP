<template>
  <div
    class="min-h-screen overflow-x-clip bg-slate-50 flex flex-col md:flex-row print:bg-white print:pb-0 print:block print:overflow-visible"
    :class="$route.path === '/claims/create' ? 'pb-24 md:pb-0' : 'pb-16 md:pb-0'"
  >
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-indigo-600 focus:text-white focus:font-bold focus:text-xs focus:shadow-lg"
    >
      Lewati ke konten utama
    </a>

    <!-- Mobile Drawer Backdrop -->
    <div
      v-if="isMobileMenuOpen"
      @click="isMobileMenuOpen = false"
      class="md:hidden fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs print:hidden"
      aria-hidden="true"
    ></div>

    <!-- Responsive Sidebar (Drawer on mobile, Sticky sidebar on desktop) -->
    <aside
      class="flex-col h-dvh md:h-screen bg-slate-900 text-white shrink-0 border-r border-slate-800 transition-all duration-300 select-none print:hidden"
      :class="[
        isMobileMenuOpen ? 'flex fixed inset-y-0 left-0 z-50 w-72 shadow-2xl' : 'hidden md:flex md:sticky md:top-0 z-30',
        isCollapsed ? 'md:w-20' : 'md:w-64'
      ]"
    >
      <!-- Brand Logo & Minimize/Maximize Button -->
      <div
        class="h-16 shrink-0 flex items-center border-b border-slate-800/80 bg-slate-950/40 transition-all duration-300"
        :class="isCollapsed ? 'justify-center px-2' : 'justify-between px-4'"
      >
        <template v-if="!isCollapsed">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center font-black text-white text-lg shadow-xs shrink-0" aria-hidden="true">
              K
            </div>
            <div class="min-w-0">
              <span class="block font-extrabold text-sm tracking-wide text-white truncate">
                KlaimEDP
              </span>
              <p class="text-[10px] text-slate-300 font-medium tracking-wider uppercase truncate">
                Reimbursement Hub
              </p>
            </div>
          </div>
          <button
            type="button"
            @click="isMobileMenuOpen = false"
            class="md:hidden min-h-[44px] min-w-[44px] inline-flex items-center justify-center p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800/80 transition cursor-pointer"
            aria-label="Tutup menu navigasi"
          >
            ✕
          </button>
          <button
            type="button"
            @click="toggleSidebar"
            class="hidden md:inline-flex p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800/80 transition"
            title="Perkecil Sidebar (Minimize)"
            aria-label="Perkecil sidebar navigasi"
          >
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
            </svg>
          </button>
        </template>
        <template v-else>
          <button
            type="button"
            @click="toggleSidebar"
            class="w-10 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-500 flex items-center justify-center font-black text-white text-lg shadow-xs group relative transition cursor-pointer"
            title="Perbesar Sidebar (Maximize)"
            aria-label="Perbesar sidebar navigasi"
          >
            <span class="group-hover:hidden" aria-hidden="true">K</span>
            <svg class="w-5 h-5 hidden group-hover:block transition" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" />
            </svg>
          </button>
        </template>
      </div>

      <!-- Navigation Links Container with Independent Scrolling -->
      <nav aria-label="Navigasi Utama" class="flex-1 min-h-0 px-3 py-4 space-y-1.5 overflow-y-auto sidebar-scrollbar">
        <!-- Primary Action: Buat Klaim Baru -->
        <div v-if="canCreateClaim" class="pb-3 mb-2 border-b border-slate-800/80">
          <router-link
            to="/claims/create"
            class="flex items-center rounded-xl text-xs font-bold transition bg-indigo-600 hover:bg-indigo-500 text-white shadow-xs"
            :class="[
              isCollapsed ? 'justify-center py-2.5 px-0' : 'gap-3 px-3.5 py-2.5',
              $route.path === '/claims/create' ? 'ring-2 ring-white/50' : ''
            ]"
            title="Buat Klaim Baru"
          >
            <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
            </svg>
            <span v-if="!isCollapsed" class="truncate">Buat Klaim Baru</span>
          </router-link>
        </div>

        <!-- Single-Active Accordion Menu Groups -->
        <div
          v-for="(group, idx) in sidebarGroups"
          :key="group.key"
          class="space-y-1"
          :class="idx > 0 ? 'pt-2 border-t border-slate-800/80 mt-2' : ''"
        >
          <!-- Collapsed Desktop Mode (Icon Bar) -->
          <template v-if="isCollapsed">
            <router-link
              v-if="group.collapseAsSingleIcon"
              :to="group.collapseAsSingleIcon"
              class="flex items-center justify-center py-2.5 px-0 rounded-xl text-xs font-semibold transition"
              :class="group.isActive ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'"
              :title="group.label"
              :aria-label="group.label"
            >
              <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path v-for="(d, i) in group.iconPaths" :key="i" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="d" />
              </svg>
            </router-link>
            <template v-else>
              <router-link
                v-for="item in group.items"
                :key="item.to"
                :to="item.to"
                class="flex items-center justify-center py-2.5 px-0 rounded-xl text-xs font-semibold transition"
                :class="item.isActive ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'"
                :title="item.label"
                :aria-label="item.label"
              >
                <svg class="w-4 h-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path v-for="(d, i) in item.iconPaths" :key="i" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="d" />
                </svg>
              </router-link>
            </template>
          </template>

          <!-- Expanded Mode: Single-Open Accordion Header + Items -->
          <template v-else>
            <button
              type="button"
              @click="toggleGroup(group.key)"
              :aria-expanded="activeSection === group.key"
              :aria-controls="`sidebar-group-${group.key}`"
              class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition group cursor-pointer text-left"
              :class="group.isActive || activeSection === group.key ? 'bg-slate-800 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-slate-800/60'"
            >
              <div class="flex items-center gap-3 min-w-0">
                <svg
                  class="w-4 h-4 shrink-0"
                  :class="group.isActive || activeSection === group.key ? 'text-indigo-400' : 'text-slate-400 group-hover:text-white'"
                  aria-hidden="true"
                  fill="none"
                  stroke="currentColor"
                  viewBox="0 0 24 24"
                >
                  <path v-for="(d, i) in group.iconPaths" :key="i" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="d" />
                </svg>
                <span class="truncate">{{ group.label }}</span>
              </div>
              <svg
                class="w-3.5 h-3.5 text-slate-300 group-hover:text-white transition-transform duration-200 shrink-0"
                :class="{ 'rotate-180': activeSection === group.key }"
                aria-hidden="true"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>

            <transition
              enter-active-class="transition-all duration-200 ease-out"
              enter-from-class="opacity-0 -translate-y-1"
              enter-to-class="opacity-100 translate-y-0"
              leave-active-class="transition-all duration-150 ease-in"
              leave-from-class="opacity-100 translate-y-0"
              leave-to-class="opacity-0 -translate-y-1"
            >
              <div
                v-if="activeSection === group.key"
                :id="`sidebar-group-${group.key}`"
                class="pl-4 pr-1 py-1 space-y-1 border-l border-slate-800 ml-4"
              >
                <router-link
                  v-for="item in group.items"
                  :key="item.to"
                  :to="item.to"
                  class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-medium transition"
                  :class="item.isActive ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'text-slate-300 hover:text-white hover:bg-slate-800/50'"
                  :title="item.label"
                >
                  <span v-if="item.dot" aria-hidden="true" class="w-1.5 h-1.5 rounded-full shrink-0" :class="item.dot"></span>
                  <svg v-else class="w-3.5 h-3.5 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path v-for="(d, i) in item.iconPaths" :key="i" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="d" />
                  </svg>
                  <span class="truncate">{{ item.label }}</span>
                </router-link>
              </div>
            </transition>
          </template>
        </div>
      </nav>

      <!-- Bottom User Profile Card (Pinned at Bottom) -->
      <div class="shrink-0 p-3 border-t border-slate-800 bg-slate-950/60 transition-all duration-300">
        <!-- Expanded Profile -->
        <div v-if="!isCollapsed" class="p-2.5 rounded-xl bg-slate-800/60 flex items-center justify-between">
          <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-full bg-indigo-500/20 text-indigo-400 font-bold flex items-center justify-center shrink-0 border border-indigo-500/30 text-xs">
              {{ authStore.user?.name?.charAt(0) || 'U' }}
            </div>
            <div class="min-w-0">
              <p class="text-xs font-bold truncate text-white">
                {{ authStore.user?.name || 'User' }}
              </p>
              <p class="text-[10px] text-indigo-400 font-medium truncate">
                {{ authStore.primaryRole }}
              </p>
            </div>
          </div>
          <button type="button" @click="authStore.logout()" title="Logout" aria-label="Keluar dari akun" class="text-slate-300 hover:text-rose-400 p-1 rounded-lg transition">
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
          </button>
        </div>

        <!-- Collapsed Profile -->
        <div v-else class="flex flex-col items-center gap-2 py-1">
          <div
            class="w-8 h-8 rounded-full bg-indigo-500/20 text-indigo-300 font-bold flex items-center justify-center shrink-0 border border-indigo-500/30 text-xs"
            :title="`${authStore.user?.name || 'User'} (${authStore.primaryRole})`"
          >
            {{ authStore.user?.name?.charAt(0) || 'U' }}
          </div>
          <button
            type="button"
            @click="authStore.logout()"
            title="Logout"
            aria-label="Keluar dari akun"
            class="text-slate-300 hover:text-rose-400 p-1.5 rounded-lg hover:bg-slate-800/60 transition"
          >
            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 print:w-full print:block">
      <!-- Top Navigation Bar -->
      <header class="h-16 bg-white border-b border-slate-200/80 px-4 md:px-8 flex items-center justify-between sticky top-0 z-30 shadow-xs print:hidden">
        <!-- Left: Desktop Sidebar Toggle, Mobile Brand & Role Indicator -->
        <div class="flex items-center gap-3">
          <!-- Desktop Sidebar Toggle Button -->
          <button
            type="button"
            @click="toggleSidebar"
            class="hidden md:inline-flex items-center justify-center p-2 rounded-xl text-slate-600 hover:text-indigo-600 hover:bg-slate-100 border border-slate-200/80 transition"
            :title="isSidebarCollapsed ? 'Perbesar Sidebar (Maximize)' : 'Perkecil Sidebar (Minimize)'"
            :aria-label="isSidebarCollapsed ? 'Perbesar sidebar' : 'Perkecil sidebar'"
          >
            <svg class="w-5 h-5 transition-transform" :class="{ 'rotate-180': isSidebarCollapsed }" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16" />
            </svg>
          </button>

          <!-- Mobile Drawer Menu Toggle Button -->
          <button
            type="button"
            @click="isMobileMenuOpen = true"
            class="md:hidden inline-flex items-center justify-center p-2 -ml-1 rounded-xl text-slate-700 hover:text-indigo-600 hover:bg-slate-100 border border-slate-200/80 transition"
            aria-label="Buka menu navigasi"
          >
            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>

          <div class="md:hidden flex items-center gap-2">
            <div class="w-7 h-7 rounded-lg bg-indigo-600 text-white font-bold text-xs flex items-center justify-center" aria-hidden="true">
              K
            </div>
            <span class="font-extrabold text-sm text-slate-800">KlaimEDP</span>
          </div>

          <!-- Active Role Badge (Non-demo) -->
          <div class="hidden sm:flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700">
            <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
            <span>Role: <strong class="text-indigo-700 font-bold">{{ authStore.primaryRole }}</strong></span>
          </div>
        </div>

        <!-- Right: PWA Install, Notification & Mobile User -->
        <div class="flex items-center gap-2 sm:gap-3">
          <button
            v-if="deferredInstallPrompt"
            type="button"
            @click="installPwa"
            class="px-2.5 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-xs font-bold transition cursor-pointer whitespace-nowrap"
          >
            Install App
          </button>

          <!-- Notification Bell -->
          <div ref="notificationRef" class="relative">
            <button
              type="button"
              @click="toggleNotifications"
              :aria-expanded="showNotifications"
              aria-haspopup="true"
              :aria-label="unreadCount > 0 ? `Notifikasi (${unreadCount} belum dibaca)` : 'Notifikasi'"
              class="p-2 rounded-xl hover:bg-slate-100 text-slate-600 relative transition cursor-pointer"
            >
              <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
              </svg>
              <span
                v-if="unreadCount > 0"
                aria-hidden="true"
                class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-rose-600 text-white font-bold text-[10px] flex items-center justify-center motion-safe:animate-pulse"
              >
                {{ unreadCount }}
              </span>
            </button>

            <!-- Notifications Dropdown -->
            <div
              v-if="showNotifications"
              role="region"
              aria-label="Daftar Notifikasi"
              class="absolute right-0 mt-2 w-72 sm:w-80 max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-xl border border-slate-100 p-2 z-50 animate-in fade-in zoom-in-95 duration-150"
            >
              <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between text-xs gap-2">
                <span class="font-bold text-slate-800">Notifikasi</span>
                <div class="flex items-center gap-2">
                  <button
                    v-if="browserNotifSupported && browserNotifPermission !== 'granted'"
                    type="button"
                    @click="enableBrowserNotifications"
                    class="text-slate-600 hover:text-indigo-700 text-[11px] font-semibold cursor-pointer"
                  >
                    Aktifkan Push
                  </button>
                  <button type="button" @click="markAllRead" class="text-indigo-700 hover:underline text-[11px] font-semibold cursor-pointer">
                    Tandai Dibaca
                  </button>
                </div>
              </div>
              <div class="max-h-72 overflow-y-auto divide-y divide-slate-50 py-1">
                <div v-if="notifications.length === 0" class="p-4 text-center text-xs text-slate-600">
                  Tidak ada notifikasi baru.
                </div>
                <div
                  v-for="n in notifications"
                  :key="n.id"
                  class="p-3 hover:bg-slate-50 transition rounded-xl text-xs"
                >
                  <p class="font-bold text-slate-800">{{ n.title }}</p>
                  <p class="text-slate-600 text-[11px] mt-0.5 leading-relaxed">{{ n.message }}</p>
                  <p class="text-[10px] text-slate-500 mt-1">{{ formatTimeAgo(n.created_at) }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Mobile user initial -->
          <div class="md:hidden flex items-center gap-2">
            <button type="button" @click="authStore.logout()" aria-label="Keluar dari akun" title="Logout" class="w-8 h-8 rounded-full bg-slate-800 text-white font-bold text-xs flex items-center justify-center">
              {{ authStore.user?.name?.charAt(0) || 'U' }}
            </button>
          </div>
        </div>
      </header>

      <!-- Offline Connectivity Banner -->
      <div
        v-if="!isOnline"
        role="status"
        class="bg-amber-100 border-b border-amber-300 text-amber-950 px-4 py-2 text-xs font-semibold text-center print:hidden"
      >
        Mode Offline — Koneksi internet terputus. Draf klaim tetap tersimpan lokal di perangkat hingga terhubung kembali.
      </div>

      <!-- Router View Container -->
      <main id="main-content" tabindex="-1" class="flex-1 min-w-0 overflow-x-clip p-4 md:p-8 max-w-7xl w-full mx-auto print:p-0 print:m-0 print:max-w-none print:w-full print:overflow-visible focus:outline-hidden">
        <router-view />
      </main>
    </div>

    <!-- Mobile Bottom Navigation Bar (hidden on dedicated Create Claim flow to avoid overlapping CTA bar) -->
    <nav v-if="$route.path !== '/claims/create'" aria-label="Navigasi Mobile" class="md:hidden fixed bottom-0 left-0 right-0 h-16 bg-white border-t border-slate-200/80 px-4 flex items-center justify-around z-30 shadow-lg print:hidden">
      <router-link to="/" class="flex flex-col items-center gap-1 text-[11px] font-semibold text-slate-600" active-class="text-indigo-600">
        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
        </svg>
        <span>Home</span>
      </router-link>

      <router-link v-if="canViewClaims" to="/claims" class="flex flex-col items-center gap-1 text-[11px] font-semibold text-slate-600" :class="isClaimsListActive ? 'text-indigo-600' : ''">
        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <span>Klaim</span>
      </router-link>

      <!-- Center Plus Button -->
      <router-link v-if="canCreateClaim" to="/claims/create" aria-label="Buat klaim baru" title="Buat Klaim Baru" class="-mt-5 w-12 h-12 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white flex items-center justify-center shadow-md shadow-indigo-600/25">
        <svg class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
        </svg>
      </router-link>

      <router-link v-if="canViewTasks" to="/tasks" class="flex flex-col items-center gap-1 text-[11px] font-semibold text-slate-600" active-class="text-indigo-600">
        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
        </svg>
        <span>Tugas</span>
      </router-link>

      <router-link v-if="canViewReports" to="/reports" class="flex flex-col items-center gap-1 text-[11px] font-semibold text-slate-600" active-class="text-indigo-600">
        <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
        </svg>
        <span>Laporan</span>
      </router-link>
    </nav>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import api from '../../api/client';

const route = useRoute();
const authStore = useAuthStore();
const showNotifications = ref(false);
const notificationRef = ref(null);
const notifications = ref([]);
const unreadCount = ref(0);
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);
const deferredInstallPrompt = ref(null);
const browserNotifSupported = typeof window !== 'undefined' && 'Notification' in window;
const browserNotifPermission = ref(browserNotifSupported ? window.Notification.permission : 'denied');
let lastSeenNotifId = null;
let notifPollTimer = null;
const isSidebarCollapsed = ref(localStorage.getItem('klaimedp_sidebar_collapsed') === 'true');
const isMobileMenuOpen = ref(false);
const isCollapsed = computed(() => isSidebarCollapsed.value && !isMobileMenuOpen.value);
const isClaimsListActive = computed(() => route.path === '/claims' || /^\/claims\/\d+/.test(route.path));

function detectSectionByPath(path) {
  if (path === '/claims/create') return null;
  if (path.startsWith('/reports')) return 'reports';
  if (path.startsWith('/master')) return 'master';
  if (path === '/audit' || path.startsWith('/users')) return 'system';
  return 'main';
}

const activeSection = ref(detectSectionByPath(route.path));

function toggleGroup(key) {
  activeSection.value = activeSection.value === key ? null : key;
}

const reportLinks = [
  { to: '/reports', label: 'Direktori Laporan', dot: 'bg-indigo-400' },
  { to: '/reports/by-type', label: 'Kategori Klaim', dot: 'bg-emerald-400' },
  { to: '/reports/historical', label: 'Tren Historis', dot: 'bg-sky-400' },
  { to: '/reports/sla', label: 'SLA & Latensi', dot: 'bg-amber-400' },
  { to: '/reports/bbm', label: 'Rasio BBM', dot: 'bg-orange-400' },
  { to: '/reports/health', label: 'Plafon Kesehatan', dot: 'bg-teal-400' },
  { to: '/reports/approvals', label: 'Approval DBM/BM', dot: 'bg-violet-400' },
  { to: '/reports/aging', label: 'Aging Klaim', dot: 'bg-yellow-400' },
  { to: '/reports/duplicates', label: 'Fraud & Duplikasi', dot: 'bg-rose-400' },
  { to: '/reports/analytics', label: 'Heatmap & Prediksi', dot: 'bg-indigo-300' },
];

watch(() => route.fullPath, () => {
  isMobileMenuOpen.value = false;
  showNotifications.value = false;
  activeSection.value = detectSectionByPath(route.path);
});

const canCreateClaim = computed(() =>
  authStore.hasPermission('page.claims.create') || authStore.hasPermission('claim.create')
);
const canViewClaims = computed(() =>
  authStore.hasPermission('page.claims.index') || authStore.hasPermission('claim.view') || authStore.hasPermission('claim.view.own')
);
const canViewTasks = computed(() =>
  authStore.hasPermission('page.tasks')
  || authStore.hasPermission('claim.review')
  || authStore.hasPermission('claim.verify')
  || authStore.hasPermission('claim.finance_verify')
  || authStore.hasPermission('claim.approve')
  || authStore.hasPermission('claim.pay')
);
const canViewReports = computed(() =>
  authStore.hasPermission('page.reports') || authStore.hasPermission('report.view')
);
const canMasterEdp = computed(() =>
  authStore.hasPermission('page.master.edp')
);
const canMasterVehicles = computed(() =>
  authStore.hasPermission('page.master.vehicles')
);
const canViewAudit = computed(() =>
  authStore.hasPermission('page.audit')
);
const canManageUsers = computed(() =>
  authStore.hasPermission('page.users')
);

const sidebarGroups = computed(() => {
  const groups = [
    {
      key: 'main',
      label: 'Menu Utama',
      iconPaths: ['M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
      isActive: route.path === '/' || isClaimsListActive.value || route.path === '/tasks',
      items: [
        {
          to: '/',
          label: 'Dashboard',
          isActive: route.path === '/',
          iconPaths: ['M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        },
        ...(canViewClaims.value ? [{
          to: '/claims',
          label: 'Daftar Klaim',
          isActive: isClaimsListActive.value,
          iconPaths: ['M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        }] : []),
        ...(canViewTasks.value ? [{
          to: '/tasks',
          label: 'Antrean Tugas',
          isActive: route.path === '/tasks',
          iconPaths: ['M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        }] : []),
      ],
    },
  ];

  if (canViewReports.value) {
    groups.push({
      key: 'reports',
      label: 'Laporan & Analisa',
      collapseAsSingleIcon: '/reports',
      iconPaths: ['M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
      isActive: route.path.startsWith('/reports'),
      items: reportLinks.map((rep) => ({
        ...rep,
        isActive: route.path === rep.to,
      })),
    });
  }

  const masterItems = [
    ...(canMasterEdp.value ? [{
      to: '/master/edp-operasional',
      label: 'Master EDP Lapangan',
      isActive: route.path.startsWith('/master/edp-operasional'),
      iconPaths: ['M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
    }] : []),
    ...(canMasterVehicles.value ? [{
      to: '/master/vehicles',
      label: 'Master Kendaraan Dinas',
      isActive: route.path.startsWith('/master/vehicles'),
      iconPaths: [
        'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z',
        'M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h2m-6 0a1 1 0 001-1v-4',
      ],
    }] : []),
  ];
  if (masterItems.length > 0) {
    groups.push({
      key: 'master',
      label: 'Master Data',
      iconPaths: ['M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4'],
      isActive: route.path.startsWith('/master'),
      items: masterItems,
    });
  }

  const systemItems = [
    ...(canViewAudit.value ? [{
      to: '/audit',
      label: 'Audit Trail Log',
      isActive: route.path === '/audit',
      iconPaths: ['M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004.07 3.738M4.07 3.738C2.793 5.485 2 7.653 2 10c0 4.418 3.582 8 8 8'],
    }] : []),
    ...(canManageUsers.value ? [{
      to: '/users',
      label: 'User & Role Permission',
      isActive: route.path.startsWith('/users'),
      iconPaths: ['M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
    }] : []),
  ];
  if (systemItems.length > 0) {
    groups.push({
      key: 'system',
      label: 'Sistem & Audit',
      iconPaths: ['M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
      isActive: route.path === '/audit' || route.path.startsWith('/users'),
      items: systemItems,
    });
  }

  return groups;
});

function toggleSidebar() {
  isSidebarCollapsed.value = !isSidebarCollapsed.value;
  try {
    localStorage.setItem('klaimedp_sidebar_collapsed', isSidebarCollapsed.value ? 'true' : 'false');
  } catch (e) {
    // ignore
  }
}

async function fetchNotifications(triggerBrowserPush = false) {
  if (!isOnline.value) return;
  try {
    const res = await api.get('/notifications');
    const items = res.data.data || [];
    notifications.value = items;
    unreadCount.value = res.data.unread_count;

    const newest = items[0];
    if (triggerBrowserPush && newest && !newest.read_at && lastSeenNotifId !== null && newest.id > lastSeenNotifId) {
      dispatchBrowserNotification(newest);
    }
    if (newest) {
      lastSeenNotifId = Math.max(lastSeenNotifId || 0, newest.id);
    }
  } catch (e) {
    // ignore
  }
}

async function enableBrowserNotifications() {
  if (!browserNotifSupported) return;
  try {
    const result = await window.Notification.requestPermission();
    browserNotifPermission.value = result;
  } catch {
    // ignore
  }
}

function dispatchBrowserNotification(item) {
  if (!browserNotifSupported || window.Notification.permission !== 'granted') return;
  const targetUrl = item.reference_id && String(item.reference_type || '').includes('Claim')
    ? `/claims/${item.reference_id}`
    : '/';
  const options = {
    body: item.message,
    icon: '/icons/icon-192.png',
    tag: `klaimedp-notif-${item.id}`,
    data: { url: targetUrl },
  };
  if (navigator.serviceWorker?.controller) {
    navigator.serviceWorker.ready
      .then((reg) => reg.showNotification(item.title, options))
      .catch(() => new window.Notification(item.title, options));
  } else {
    new window.Notification(item.title, options);
  }
}

async function installPwa() {
  if (!deferredInstallPrompt.value) return;
  deferredInstallPrompt.value.prompt();
  await deferredInstallPrompt.value.userChoice;
  deferredInstallPrompt.value = null;
}

function handleBeforeInstallPrompt(e) {
  e.preventDefault();
  deferredInstallPrompt.value = e;
}

function handleOnlineStatus() {
  isOnline.value = navigator.onLine;
  if (isOnline.value) {
    fetchNotifications(true);
  }
}

function toggleNotifications() {
  showNotifications.value = !showNotifications.value;
  if (showNotifications.value) {
    fetchNotifications();
  }
}

async function markAllRead() {
  try {
    await api.post('/notifications/read-all');
    unreadCount.value = 0;
  } catch (e) {
    // ignore
  }
}

function handleEscape(e) {
  if (e.key === 'Escape') {
    showNotifications.value = false;
    isMobileMenuOpen.value = false;
  }
}

function handleOutsideClick(e) {
  if (showNotifications.value && notificationRef.value && !notificationRef.value.contains(e.target)) {
    showNotifications.value = false;
  }
}

function formatTimeAgo(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
}

onMounted(() => {
  authStore.fetchUser();
  fetchNotifications(false);
  window.addEventListener('keydown', handleEscape);
  document.addEventListener('pointerdown', handleOutsideClick);
  window.addEventListener('online', handleOnlineStatus);
  window.addEventListener('offline', handleOnlineStatus);
  window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
  notifPollTimer = window.setInterval(() => {
    if (document.visibilityState === 'visible') {
      fetchNotifications(true);
    }
  }, 60000);
});

onUnmounted(() => {
  window.removeEventListener('keydown', handleEscape);
  document.removeEventListener('pointerdown', handleOutsideClick);
  window.removeEventListener('online', handleOnlineStatus);
  window.removeEventListener('offline', handleOnlineStatus);
  window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
  if (notifPollTimer) {
    window.clearInterval(notifPollTimer);
  }
});
</script>
