<template>
  <div class="space-y-6">
    <!-- Operational Header -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <div class="flex flex-wrap items-center gap-2 mb-2">
          <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-xs font-semibold border border-slate-200">
            <span class="w-2 h-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
            <span>Role: {{ authStore.primaryRole }}</span>
          </div>
          <router-link
            v-if="pendingTasks.length > 0"
            to="/tasks"
            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold border border-amber-200 transition"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
            <span>{{ pendingTasks.length }} tugas perlu ditinjau</span>
          </router-link>
        </div>
        <h1 class="text-xl md:text-2xl font-bold text-slate-900 tracking-tight">
          Halo, {{ authStore.user?.name || 'Pengguna' }}
        </h1>
        <p class="text-slate-600 text-xs md:text-sm mt-1 max-w-xl">
          Ringkasan pengajuan, status verifikasi workflow, SLA layanan, dan realisasi reimbursement EDP.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          @click="fetchDashboard"
          :disabled="loading"
          aria-label="Muat ulang data dashboard"
          class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs border border-slate-200 transition flex items-center gap-1.5 disabled:opacity-60 cursor-pointer"
        >
          <svg
            aria-hidden="true"
            class="w-4 h-4"
            :class="{ 'motion-safe:animate-spin': loading }"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          <span>Segarkan</span>
        </button>

        <router-link
          v-if="canViewReports"
          to="/reports/analytics"
          class="px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 font-semibold text-xs transition flex items-center gap-1.5 whitespace-nowrap"
        >
          <span>Analitik &amp; Prediksi</span>
        </router-link>

        <router-link
          v-if="pendingTasks.length > 0"
          to="/tasks"
          class="px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-300 font-bold text-xs transition flex items-center gap-1.5"
        >
          <span>Antrean Tugas ({{ pendingTasks.length }})</span>
        </router-link>

        <router-link
          v-if="canCreateClaim"
          to="/claims/create"
          class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 whitespace-nowrap shrink-0"
        >
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
          </svg>
          <span>Buat Klaim Baru</span>
        </router-link>
      </div>
    </div>

    <!-- Error State Banner -->
    <div
      v-if="errorMessage"
      role="alert"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    >
      <span>{{ errorMessage }}</span>
      <button
        type="button"
        @click="fetchDashboard"
        class="px-3.5 py-1.5 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs transition self-start sm:self-auto"
      >
        Coba Lagi
      </button>
    </div>

    <!-- Loading Skeleton (Initial Load) -->
    <template v-if="loading && !loadedOnce">
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 motion-safe:animate-pulse" aria-hidden="true">
        <div v-for="i in 4" :key="i" class="h-32 bg-slate-200/70 rounded-2xl"></div>
      </div>
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 motion-safe:animate-pulse" aria-hidden="true">
        <div class="lg:col-span-2 space-y-6">
          <div class="h-36 bg-slate-200/70 rounded-3xl"></div>
          <div class="h-60 bg-slate-200/70 rounded-3xl"></div>
        </div>
        <div class="space-y-6">
          <div class="h-52 bg-slate-200/70 rounded-3xl"></div>
          <div class="h-40 bg-slate-200/70 rounded-3xl"></div>
        </div>
      </div>
    </template>

    <template v-else>
      <!-- KPI Metric Cards Grid -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Klaim -->
        <router-link
          to="/claims"
          class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-indigo-300 hover:shadow-sm transition block"
        >
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Total Klaim</span>
            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
              <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
            </div>
          </div>
          <p class="text-2xl font-black text-slate-900 font-mono tabular-nums">{{ kpi.total_claims || 0 }}</p>
          <p class="text-[11px] text-slate-600 font-mono tabular-nums mt-1">
            Total: Rp {{ formatNumber(kpi.total_amount) }}
          </p>
        </router-link>

        <!-- Paid Amount & Realization -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-2">
              <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Terbayar</span>
              <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
            </div>
            <p class="text-xl md:text-2xl font-black text-emerald-700 font-mono tabular-nums">
              Rp {{ formatNumber(kpi.paid_amount) }}
            </p>
          </div>
          <div class="mt-2 space-y-1">
            <div class="flex items-center justify-between text-[11px] text-slate-600">
              <span>Realisasi cair</span>
              <span class="font-bold font-mono text-emerald-700">{{ kpi.realization_percent || 0 }}%</span>
            </div>
            <div
              role="progressbar"
              :aria-valuenow="Math.min(100, Math.round(kpi.realization_percent || 0))"
              aria-valuemin="0"
              aria-valuemax="100"
              aria-label="Persentase realisasi pembayaran"
              class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden"
            >
              <div
                class="bg-emerald-500 h-full rounded-full transition-all duration-500"
                :style="{ width: `${Math.min(100, kpi.realization_percent || 0)}%` }"
              ></div>
            </div>
          </div>
        </div>

        <!-- Pending Tasks -->
        <router-link
          to="/tasks"
          class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:border-amber-300 hover:shadow-sm transition block"
        >
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Dalam Proses</span>
            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
              <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
          </div>
          <p class="text-2xl font-black text-amber-700 font-mono tabular-nums">{{ kpi.pending_claims || 0 }}</p>
          <p class="text-[11px] text-slate-600 mt-1">
            {{ kpi.pending_verification || 0 }} verifikasi • {{ kpi.pending_approval || 0 }} approval
          </p>
        </router-link>

        <!-- SLA Status -->
        <component
          :is="canViewReports ? 'router-link' : 'div'"
          v-bind="canViewReports ? { to: '/reports/sla' } : {}"
          class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs transition block"
          :class="canViewReports ? 'hover:border-purple-300 hover:shadow-sm' : ''"
        >
          <div class="flex items-center justify-between mb-2">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Status SLA</span>
            <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center">
              <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
              </svg>
            </div>
          </div>
          <div class="flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-baseline gap-1.5">
              <span class="text-2xl font-black text-slate-900 font-mono tabular-nums">{{ kpi.sla_breached || 0 }}</span>
              <span class="text-xs font-bold" :class="(kpi.sla_breached || 0) > 0 ? 'text-rose-700' : 'text-slate-600'">Terlewat</span>
            </div>
            <span
              class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
              :class="slaHealthBadge.classes"
            >
              {{ slaHealthBadge.label }}
            </span>
          </div>
          <p class="text-[11px] text-slate-600 mt-1">
            {{ kpi.sla_at_risk || 0 }} berisiko • Rata-rata {{ kpi.average_processing_days || 0 }} hari
          </p>
        </component>
      </div>

      <!-- Main Section: 2 Columns on Desktop -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 2 Cols: Distribution, Pending Queue, Recent Claims -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Category Distribution Chart Widget -->
          <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">
                  Proporsi Klaim per Kategori
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">
                  Distribusi nominal pengajuan aktif untuk BBM, Tol &amp; Parkir, dan Kesehatan
                </p>
              </div>
              <router-link
                v-if="canViewReports"
                to="/reports/by-type"
                class="text-xs font-bold text-indigo-600 hover:text-indigo-700 whitespace-nowrap shrink-0"
              >
                Analisa Kategori →
              </router-link>
            </div>

            <div v-if="activeCategoryTotal === 0" class="py-6 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200 text-xs text-slate-600">
              Belum ada klaim aktif untuk ditampilkan pada grafik distribusi kategori.
            </div>

            <template v-else>
              <!-- Stacked Proportional Bar -->
              <div
                class="w-full h-3 rounded-full bg-slate-100 overflow-hidden flex"
                role="img"
                aria-label="Grafik proporsi nominal klaim berdasarkan kategori BBM, Tol, dan Kesehatan"
              >
                <div
                  v-for="item in byTypeItems"
                  :key="item.type"
                  v-show="item.percentage > 0"
                  class="h-full transition-all duration-500"
                  :class="categoryMeta[item.type]?.barClass || 'bg-indigo-500'"
                  :style="{ width: `${item.percentage}%` }"
                  :title="`${item.label}: ${item.percentage}%`"
                ></div>
              </div>

              <!-- Legend & Breakdown Cards -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div
                  v-for="item in byTypeItems"
                  :key="item.type"
                  class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-200/70 space-y-1"
                >
                  <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                      <span class="w-2.5 h-2.5 rounded-full" :class="categoryMeta[item.type]?.barClass" aria-hidden="true"></span>
                      <span>{{ item.label }}</span>
                    </span>
                    <span class="font-mono font-bold text-slate-700">{{ item.percentage }}%</span>
                  </div>
                  <p class="text-sm font-black text-slate-900 font-mono tabular-nums">
                    Rp {{ formatNumber(item.total_amount) }}
                  </p>
                  <p class="text-[11px] text-slate-600">{{ item.count }} berkas</p>
                </div>
              </div>
            </template>
          </div>

          <!-- Pending Action Queue -->
          <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
              <div>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                  <span>Tugas Butuh Tindakan Anda</span>
                </h2>
                <p class="text-xs text-slate-600 mt-0.5">Daftar klaim yang menunggu review, verifikasi, atau approval Anda</p>
              </div>
              <router-link to="/tasks" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 flex items-center gap-1 whitespace-nowrap shrink-0">
                Lihat Semua →
              </router-link>
            </div>

            <div v-if="pendingTasks.length === 0" class="py-8 px-4 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-200 space-y-2">
              <svg aria-hidden="true" class="w-10 h-10 text-slate-400 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <p class="text-xs font-bold text-slate-700">Tidak ada antrean tugas saat ini</p>
              <p class="text-[11px] text-slate-600">Semua klaim pada hak akses Anda telah selesai diproses.</p>
              <div class="pt-1">
                <router-link
                  :to="canCreateClaim ? '/claims/create' : '/claims'"
                  class="inline-flex items-center px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-indigo-700 hover:bg-indigo-50 text-xs font-bold transition"
                >
                  {{ canCreateClaim ? '+ Ajukan Klaim Baru' : 'Buka Daftar Klaim →' }}
                </router-link>
              </div>
            </div>

            <div v-else class="divide-y divide-slate-100">
              <div
                v-for="task in pendingTasks"
                :key="task.id"
                class="py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/80 px-2 rounded-xl transition"
              >
                <div class="min-w-0">
                  <div class="flex items-center gap-2 flex-wrap mb-1">
                    <span class="text-xs font-bold text-slate-900 font-mono">{{ task.claim_number }}</span>
                    <StatusBadge :status="task.current_state" />
                    <SlaBadge v-if="getActiveSla(task)" :status="getActiveSla(task).status" />
                    <span class="text-[10px] px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700">
                      {{ task.claim_type }}
                    </span>
                  </div>
                  <p class="text-xs text-slate-700 truncate">{{ task.description || 'Tidak ada keterangan' }}</p>
                  <p class="text-[11px] text-slate-600 font-mono mt-0.5">
                    Oleh: {{ task.requester?.name || '-' }} • Rp {{ formatNumber(task.total_amount) }}
                  </p>
                </div>

                <router-link
                  :to="`/claims/${task.id}`"
                  class="px-3.5 py-1.5 bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 rounded-xl text-xs font-bold transition shrink-0"
                >
                  Proses →
                </router-link>
              </div>
            </div>
          </div>

          <!-- Recent Claims Table / Mobile Cards -->
          <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
              <div>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Klaim Terbaru</h2>
                <p class="text-xs text-slate-600 mt-0.5">Klaim yang baru diajukan atau diproses</p>
              </div>
              <router-link to="/claims" class="min-h-[40px] sm:min-h-0 inline-flex items-center text-xs font-bold text-indigo-600 hover:text-indigo-700 whitespace-nowrap shrink-0">
                Lihat Rekap →
              </router-link>
            </div>

            <!-- Mobile & Tablet Card List (No horizontal scroll or column collision) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:hidden gap-3">
              <div v-if="recentClaims.length === 0" class="sm:col-span-2 py-8 text-center text-slate-600 border border-dashed border-slate-200 rounded-2xl text-xs">
                <p class="font-bold text-slate-700">Belum ada data pengajuan klaim</p>
                <p class="text-[11px] text-slate-600 mt-0.5">Pengajuan klaim terbaru akan muncul di daftar ini.</p>
              </div>
              <div
                v-for="c in recentClaims"
                :key="`dash-m-${c.id}`"
                class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-2.5 text-xs"
              >
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <span class="font-mono font-bold text-slate-900">{{ c.claim_number }}</span>
                  <StatusBadge :status="c.current_state" />
                </div>
                <div class="flex items-center justify-between gap-2">
                  <div class="min-w-0">
                    <p class="font-semibold text-slate-800 truncate">{{ c.requester?.name || '-' }}</p>
                    <p class="text-[11px] text-slate-600">{{ c.claim_type }} • {{ formatDate(c.claim_date) }}</p>
                  </div>
                  <p class="font-black font-mono tabular-nums text-slate-900 text-sm shrink-0">
                    Rp {{ formatNumber(c.total_amount) }}
                  </p>
                </div>
                <div class="pt-2 border-t border-slate-200/70 flex justify-end">
                  <router-link
                    :to="`/claims/${c.id}`"
                    class="min-h-[40px] w-full inline-flex items-center justify-center rounded-xl bg-white border border-slate-200 text-indigo-700 font-bold text-xs hover:bg-indigo-50 transition"
                  >
                    Lihat Detail →
                  </router-link>
                </div>
              </div>
            </div>

            <!-- Desktop Table -->
            <div class="hidden lg:block">
              <table class="w-full text-left text-xs">
                <thead>
                  <tr class="border-b border-slate-100 text-slate-600 font-bold uppercase tracking-wider text-[10px]">
                    <th class="pb-3">No. Klaim</th>
                    <th class="pb-3">Pemohon</th>
                    <th class="pb-3">Jenis</th>
                    <th class="pb-3">Tanggal</th>
                    <th class="pb-3 text-right">Total</th>
                    <th class="pb-3">Status</th>
                    <th class="pb-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                  <tr v-if="recentClaims.length === 0">
                    <td colspan="7" class="py-10 text-center text-slate-600">
                      <p class="font-bold text-slate-700">Belum ada data pengajuan klaim</p>
                      <p class="text-[11px] text-slate-600 mt-0.5">Pengajuan klaim terbaru akan muncul di tabel ini.</p>
                    </td>
                  </tr>
                  <tr v-for="c in recentClaims" :key="c.id" class="hover:bg-slate-50/60 transition">
                    <td class="py-3 font-mono font-bold text-slate-800 whitespace-nowrap">{{ c.claim_number }}</td>
                    <td class="py-3 text-slate-700">{{ c.requester?.name || '-' }}</td>
                    <td class="py-3 font-semibold text-slate-700">{{ c.claim_type }}</td>
                    <td class="py-3 text-slate-600 font-mono whitespace-nowrap">{{ formatDate(c.claim_date) }}</td>
                    <td class="py-3 text-right font-bold font-mono tabular-nums text-slate-900 whitespace-nowrap">
                      Rp {{ formatNumber(c.total_amount) }}
                    </td>
                    <td class="py-3"><StatusBadge :status="c.current_state" /></td>
                    <td class="py-3 text-right">
                      <router-link :to="`/claims/${c.id}`" class="text-indigo-600 font-bold hover:underline">
                        Detail
                      </router-link>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Right Column: Quick Info & Health / BBM Widgets -->
        <div class="space-y-6">
          <!-- Health Utilization Widget -->
          <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center justify-between mb-4">
              <span>Plafon Kesehatan {{ healthSummary.year || currentYear }}</span>
              <span class="text-emerald-700 text-[11px] font-bold font-mono">
                Limit Rp {{ formatCompactLimit(healthSummary.limit) }}
              </span>
            </h2>

            <div class="space-y-3 text-xs">
              <div class="flex justify-between items-center text-slate-600">
                <span>Terpakai (Lunas)</span>
                <span class="font-bold font-mono tabular-nums text-slate-800">Rp {{ formatNumber(healthSummary.paid) }}</span>
              </div>
              <div class="flex justify-between items-center text-slate-600">
                <span>Disetujui / Proses Bayar</span>
                <span class="font-bold font-mono tabular-nums text-amber-700">Rp {{ formatNumber(healthSummary.approved) }}</span>
              </div>
              <div class="flex justify-between items-center text-slate-600">
                <span>Sedang Verifikasi</span>
                <span class="font-bold font-mono tabular-nums text-indigo-700">Rp {{ formatNumber(healthSummary.pending) }}</span>
              </div>
              <div class="flex justify-between items-center text-slate-600 pt-2 border-t border-slate-100">
                <span class="font-semibold text-slate-700">Sisa Plafon Tersedia</span>
                <span class="font-bold font-mono tabular-nums text-emerald-700">Rp {{ formatNumber(healthSummary.remaining) }}</span>
              </div>

              <!-- Progress bar -->
              <div
                role="progressbar"
                :aria-valuenow="cappedHealthPercent"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-label="Persentase pemanfaatan plafon kesehatan"
                class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden mt-2"
              >
                <div
                  class="h-2.5 rounded-full transition-all duration-500"
                  :class="healthBarClass"
                  :style="{ width: `${cappedHealthPercent}%` }"
                ></div>
              </div>
              <p class="text-[10px] text-right text-slate-600 font-medium">
                Penggunaan efektif: {{ healthSummary.utilization_percent || 0 }}%
              </p>
            </div>
          </div>

          <!-- Collapsible Policy & BBM Reference -->
          <details class="bg-white rounded-2xl border border-slate-200/80 shadow-xs group">
            <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 select-none">
              <span>Referensi Kebijakan &amp; Standar BBM</span>
              <svg
                aria-hidden="true"
                class="w-4 h-4 text-slate-500 transition-transform group-open:rotate-180 shrink-0"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </summary>
            <div class="px-5 pb-5 pt-1 border-t border-slate-100 space-y-4">
              <div class="space-y-1.5 text-xs">
                <p class="font-bold text-slate-800">Approval Manajemen (DBM / BM)</p>
                <p class="text-slate-600 leading-relaxed">
                  Kuorum minimal 1 persetujuan (<strong class="text-slate-900">ANY_OF: DBM atau BM</strong>). Salah satu persetujuan langsung memenuhi gate manajemen.
                </p>
              </div>
              <div class="space-y-2 text-xs">
                <p class="font-bold text-slate-800">Standar Rasio Konsumsi BBM</p>
                <div class="flex justify-between items-center p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                  <span class="font-medium text-slate-700">Sepeda Motor</span>
                  <span class="font-bold font-mono text-indigo-700">{{ formatBbmStandard('MOTOR', '40.00') }} KM / Liter</span>
                </div>
                <div class="flex justify-between items-center p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                  <span class="font-medium text-slate-700">Mobil Operasional</span>
                  <span class="font-bold font-mono text-indigo-700">{{ formatBbmStandard('CAR', '13.00') }} KM / Liter</span>
                </div>
              </div>
            </div>
          </details>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useAuthStore } from '../stores/auth';
import api from '../api/client';
import StatusBadge from '../components/Common/StatusBadge.vue';
import SlaBadge from '../components/Common/SlaBadge.vue';

const authStore = useAuthStore();
const currentYear = new Date().getFullYear();

const loading = ref(true);
const loadedOnce = ref(false);
const errorMessage = ref('');
const kpi = ref({});
const recentClaims = ref([]);
const pendingTasks = ref([]);
const bbmStandards = ref([]);
const healthSummary = ref({});

const categoryMeta = {
  BBM: { barClass: 'bg-amber-500' },
  TOL: { barClass: 'bg-blue-500' },
  HEALTH: { barClass: 'bg-teal-500' },
};

const canCreateClaim = computed(() =>
  authStore.hasPermission('claim.create') || authStore.hasPermission('page.claims.create')
);
const canViewReports = computed(() =>
  authStore.hasPermission('page.reports') || authStore.hasPermission('report.view')
);

const byTypeItems = computed(() => kpi.value.by_type || []);
const activeCategoryTotal = computed(() =>
  byTypeItems.value.reduce((sum, item) => sum + (Number(item.total_amount) || 0), 0)
);

const cappedHealthPercent = computed(() =>
  Math.min(100, Math.max(0, Math.round(Number(healthSummary.value.utilization_percent) || 0)))
);

const healthBarClass = computed(() => {
  const pct = Number(healthSummary.value.utilization_percent) || 0;
  if (pct >= 90) return 'bg-rose-500';
  if (pct >= 75) return 'bg-amber-500';
  return 'bg-indigo-600';
});

const slaHealthBadge = computed(() => {
  const breached = Number(kpi.value.sla_breached) || 0;
  const atRisk = Number(kpi.value.sla_at_risk) || 0;
  if (breached > 0) {
    return {
      label: 'Perlu Tindakan',
      classes: 'bg-rose-50 text-rose-700 border-rose-200',
    };
  }
  if (atRisk > 0) {
    return {
      label: 'Waspada SLA',
      classes: 'bg-amber-50 text-amber-800 border-amber-200',
    };
  }
  return {
    label: 'Tepat Waktu',
    classes: 'bg-emerald-50 text-emerald-700 border-emerald-200',
  };
});

function formatNumber(num) {
  return new Intl.NumberFormat('id-ID').format(num || 0);
}

function formatCompactLimit(limit) {
  const val = Number(limit) || 10000000;
  if (val >= 1000000 && val % 1000000 === 0) {
    return `${val / 1000000} Jt`;
  }
  return formatNumber(val);
}

function formatDate(dateStr) {
  if (!dateStr) return '-';
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
}

function formatBbmStandard(vehicleType, fallback) {
  const found = bbmStandards.value.find((s) => s.vehicle_type === vehicleType);
  if (!found || found.standard_km_per_liter == null) {
    return fallback;
  }
  return Number(found.standard_km_per_liter).toFixed(2);
}

function getActiveSla(task) {
  const open = task?.sla_instances?.find((s) => !s.completed_at);
  if (!open) return null;
  if (open.due_at && new Date(open.due_at) < new Date()) {
    return { ...open, status: 'BREACHED' };
  }
  return open;
}

async function fetchDashboard() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const [dashRes, healthRes] = await Promise.allSettled([
      api.get('/dashboard'),
      api.get('/health/summary'),
    ]);

    if (dashRes.status === 'fulfilled') {
      const data = dashRes.value.data.data || {};
      kpi.value = data.kpi || {};
      recentClaims.value = data.recent_claims || [];
      pendingTasks.value = data.pending_tasks || [];
      bbmStandards.value = data.bbm_standards || [];
      loadedOnce.value = true;
    } else {
      errorMessage.value = dashRes.reason?.response?.data?.message || 'Gagal memuat data dashboard.';
    }

    if (healthRes.status === 'fulfilled') {
      healthSummary.value = healthRes.value.data.data || {};
    }
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  fetchDashboard();
});
</script>
