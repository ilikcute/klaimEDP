<template>
  <div class="space-y-6">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs font-medium text-slate-600 mb-1">
          <router-link to="/reports" class="hover:text-indigo-600 transition">Pusat Laporan</router-link>
          <span aria-hidden="true">/</span>
          <span class="text-indigo-600 font-bold">Plafon Kesehatan</span>
        </div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Laporan Pemanfaatan Plafon Kesehatan Karyawan
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Pemakaian plafon kesehatan tahunan per karyawan. Karyawan yang mendekati limit ditampilkan paling atas.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
        <select
          v-model="selectedYear"
          @change="fetchData"
          aria-label="Filter tahun plafon kesehatan"
          class="flex-1 sm:flex-none min-h-[44px] sm:min-h-0 px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 shadow-2xs focus:ring-2 focus:ring-indigo-500 focus:outline-hidden"
        >
          <option v-for="y in yearOptions" :key="y" :value="y">
            Tahun {{ y }}{{ y === currentYear ? ' (Aktif)' : '' }}
          </option>
        </select>

        <button
          type="button"
          @click="fetchData"
          :disabled="isLoading"
          class="min-h-[44px] sm:min-h-0 flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition disabled:opacity-50 cursor-pointer"
        >
          <svg aria-hidden="true" class="w-3.5 h-3.5" :class="{ 'motion-safe:animate-spin': isLoading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Segarkan
        </button>
      </div>
    </div>

    <div
      v-if="errorMessage"
      role="alert"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    >
      <span>{{ errorMessage }}</span>
      <button
        type="button"
        @click="fetchData"
        class="min-h-[40px] sm:min-h-0 px-3.5 py-1.5 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs transition self-start sm:self-auto cursor-pointer"
      >
        Coba Lagi
      </button>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="isLoading" class="space-y-4 motion-safe:animate-pulse" aria-hidden="true">
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div v-for="i in 4" :key="i" class="h-24 bg-slate-200/60 rounded-2xl"></div>
      </div>
      <div class="h-64 bg-slate-200/60 rounded-2xl"></div>
    </div>

    <template v-else-if="!errorMessage">
      <!-- Summary -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Plafon per Karyawan</p>
          <p class="text-lg sm:text-xl font-black text-slate-900 font-mono mt-1">Rp {{ formatNumber(healthData.annual_limit) }}</p>
          <p class="text-[11px] text-slate-600 mt-0.5">per tahun {{ selectedYear }}</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Karyawan Mengajukan</p>
          <p class="text-lg sm:text-xl font-black text-slate-900 font-mono mt-1">{{ usersList.length }}</p>
          <p class="text-[11px] text-slate-600 mt-0.5">punya klaim kesehatan aktif</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Perlu Perhatian</p>
          <p class="text-lg sm:text-xl font-black font-mono mt-1" :class="criticalCount + warningCount > 0 ? 'text-amber-700' : 'text-slate-900'">
            {{ criticalCount + warningCount }}
          </p>
          <p class="text-[11px] text-slate-600 mt-0.5">{{ criticalCount }} kritis (&ge; 90%), {{ warningCount }} perhatian (&ge; 75%)</p>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Total Terbayar</p>
          <p class="text-lg sm:text-xl font-black text-emerald-700 font-mono mt-1">Rp {{ formatNumber(totalPaid) }}</p>
          <p class="text-[11px] text-slate-600 mt-0.5">realisasi lunas tahun {{ selectedYear }}</p>
        </div>
      </div>

      <!-- Utilization -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
            Pemanfaatan Plafon per Karyawan (Tahun {{ selectedYear }})
          </h2>
          <span class="text-xs text-slate-600 font-medium">Diurutkan dari pemakaian tertinggi</span>
        </div>

        <div v-if="usersList.length === 0" class="py-8 text-center text-slate-600 text-xs">
          Belum ada pemanfaatan klaim kesehatan pada tahun {{ selectedYear }}.
        </div>

        <template v-else>
          <!-- Mobile & Tablet Card View -->
          <div class="grid grid-cols-1 md:grid-cols-2 lg:hidden gap-3">
            <div
              v-for="u in usersList"
              :key="`rhl-${u.user_id}`"
              class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2.5 text-xs"
            >
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <p class="font-bold text-slate-800 truncate">{{ u.name }}</p>
                  <p class="text-[10px] text-slate-600 font-mono truncate">{{ u.email }}</p>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 border" :class="limitStatus(u.utilization_percent).badge">
                  {{ limitStatus(u.utilization_percent).label }}
                </span>
              </div>

              <div class="space-y-1">
                <div class="flex justify-between text-[11px]">
                  <span class="text-slate-600">Pemakaian Plafon</span>
                  <span class="font-bold font-mono text-slate-800">{{ u.utilization_percent }}%</span>
                </div>
                <div
                  role="progressbar"
                  :aria-valuenow="Math.min(u.utilization_percent, 100)"
                  aria-valuemin="0"
                  aria-valuemax="100"
                  :aria-label="'Penggunaan plafon ' + u.name"
                  class="w-full bg-slate-200 h-2 rounded-full overflow-hidden"
                >
                  <div
                    class="h-full rounded-full transition-all duration-500"
                    :class="limitStatus(u.utilization_percent).bar"
                    :style="{ width: `${Math.min(u.utilization_percent, 100)}%` }"
                  ></div>
                </div>
              </div>

              <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-200/60 font-mono text-[11px]">
                <div>
                  <p class="text-[10px] font-sans text-slate-600">Terbayar</p>
                  <p class="font-bold text-emerald-700">Rp {{ formatNumber(u.paid) }}</p>
                </div>
                <div class="text-right">
                  <p class="text-[10px] font-sans text-slate-600">Diproses / Disetujui</p>
                  <p class="font-semibold text-amber-700">Rp {{ formatNumber(u.approved + u.pending) }}</p>
                </div>
                <div>
                  <p class="text-[10px] font-sans text-slate-600">Plafon Tahunan</p>
                  <p class="text-slate-700">Rp {{ formatNumber(u.annual_limit) }}</p>
                </div>
                <div class="text-right">
                  <p class="text-[10px] font-sans text-slate-600">Sisa Plafon</p>
                  <p class="font-bold text-slate-900">Rp {{ formatNumber(u.remaining) }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Desktop Table -->
          <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-100 text-slate-600 font-bold uppercase text-[10px]">
                  <th scope="col" class="pb-3">Karyawan</th>
                  <th scope="col" class="pb-3 text-right">Plafon Tahunan</th>
                  <th scope="col" class="pb-3 text-right">Terbayar (Lunas)</th>
                  <th scope="col" class="pb-3 text-right">Diproses / Disetujui</th>
                  <th scope="col" class="pb-3 text-right">Sisa Plafon</th>
                  <th scope="col" class="pb-3 text-center">Penggunaan</th>
                  <th scope="col" class="pb-3 text-center">Status Limit</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-50">
                <tr v-for="u in usersList" :key="u.user_id" class="hover:bg-slate-50">
                  <td class="py-3.5">
                    <p class="font-bold text-slate-800">{{ u.name }}</p>
                    <p class="text-[10px] text-slate-600 font-mono">{{ u.email }}</p>
                  </td>
                  <td class="py-3.5 text-right font-mono text-slate-600">Rp {{ formatNumber(u.annual_limit) }}</td>
                  <td class="py-3.5 text-right font-mono font-bold text-emerald-700">Rp {{ formatNumber(u.paid) }}</td>
                  <td class="py-3.5 text-right font-mono text-amber-700">Rp {{ formatNumber(u.approved + u.pending) }}</td>
                  <td class="py-3.5 text-right font-mono font-bold text-slate-900">Rp {{ formatNumber(u.remaining) }}</td>
                  <td class="py-3.5 text-center">
                    <div class="flex items-center justify-center gap-2">
                      <div
                        role="progressbar"
                        :aria-valuenow="Math.min(u.utilization_percent, 100)"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        :aria-label="'Penggunaan plafon ' + u.name"
                        class="w-16 bg-slate-100 h-2 rounded-full overflow-hidden"
                      >
                        <div
                          class="h-full rounded-full transition-all duration-500"
                          :class="limitStatus(u.utilization_percent).bar"
                          :style="{ width: `${Math.min(u.utilization_percent, 100)}%` }"
                        ></div>
                      </div>
                      <span class="text-[11px] font-bold font-mono text-slate-700">{{ u.utilization_percent }}%</span>
                    </div>
                  </td>
                  <td class="py-3.5 text-center">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border" :class="limitStatus(u.utilization_percent).badge">
                      {{ limitStatus(u.utilization_percent).label }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api/client';

const currentYear = new Date().getFullYear();
const yearOptions = [currentYear, currentYear - 1, currentYear - 2];

const isLoading = ref(true);
const errorMessage = ref('');
const selectedYear = ref(currentYear);
const healthData = ref({});

function formatNumber(num) {
  return new Intl.NumberFormat('id-ID').format(num || 0);
}

function limitStatus(percent) {
  if (percent >= 90) return { label: 'Limit Kritis', badge: 'bg-rose-50 text-rose-700 border-rose-200', bar: 'bg-rose-500' };
  if (percent >= 75) return { label: 'Perhatian', badge: 'bg-amber-50 text-amber-800 border-amber-200', bar: 'bg-amber-500' };
  return { label: 'Aman', badge: 'bg-emerald-50 text-emerald-700 border-emerald-200', bar: 'bg-emerald-500' };
}

const usersList = computed(() =>
  [...(healthData.value.users || [])].sort((a, b) => b.utilization_percent - a.utilization_percent)
);
const criticalCount = computed(() => usersList.value.filter((u) => u.utilization_percent >= 90).length);
const warningCount = computed(() => usersList.value.filter((u) => u.utilization_percent >= 75 && u.utilization_percent < 90).length);
const totalPaid = computed(() => usersList.value.reduce((sum, u) => sum + (Number(u.paid) || 0), 0));

async function fetchData() {
  isLoading.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get(`/reports/health?year=${selectedYear.value}`);
    healthData.value = res.data.data || {};
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat laporan plafon kesehatan. Periksa koneksi lalu coba lagi.';
  } finally {
    isLoading.value = false;
  }
}

onMounted(fetchData);
</script>
