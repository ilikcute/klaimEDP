<template>
  <div class="space-y-6">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs font-medium text-slate-600 mb-1">
          <router-link to="/reports" class="hover:text-indigo-600 transition">Pusat Laporan</router-link>
          <span aria-hidden="true">/</span>
          <span class="text-indigo-600 font-bold">SLA &amp; Latensi</span>
        </div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Laporan SLA &amp; Analisis Latensi Workflow
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Monitoring kepatuhan target durasi layanan, deteksi bottleneck per tahapan, dan kalkulasi P90 tail latency
        </p>
      </div>

      <div class="flex items-center gap-2 w-full sm:w-auto">
        <button
          type="button"
          @click="fetchData"
          :disabled="isLoading"
          class="min-h-[44px] sm:min-h-0 w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition disabled:opacity-50 cursor-pointer"
        >
          <svg aria-hidden="true" class="w-3.5 h-3.5" :class="{ 'animate-spin': isLoading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Segarkan
        </button>
      </div>
    </div>

    <!-- Loading Skeleton -->
    <div v-if="isLoading" class="grid grid-cols-2 sm:grid-cols-4 gap-4 motion-safe:animate-pulse">
      <div v-for="i in 4" :key="i" class="h-24 bg-slate-200/60 rounded-2xl"></div>
    </div>

    <!-- SLA KPI Metrics Grid -->
    <div v-else class="space-y-4">
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Total Tugas Terproses</p>
          <p class="text-xl sm:text-2xl font-black text-slate-900 mt-1 font-mono">{{ slaData.metrics?.total_tasks || 0 }}</p>
          <p class="text-[11px] text-slate-600 mt-1">Siklus SLA instance</p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">On Time %</p>
          <p class="text-xl sm:text-2xl font-black text-emerald-700 mt-1 font-mono">{{ slaData.metrics?.on_time_percent || 0 }}%</p>
          <p class="text-[11px] text-slate-600 mt-1">Tepat sebelum batas waktu</p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-amber-700">At Risk %</p>
          <p class="text-xl sm:text-2xl font-black text-amber-700 mt-1 font-mono">{{ slaData.metrics?.at_risk_percent || 0 }}%</p>
          <p class="text-[11px] text-slate-600 mt-1">Sisa durasi &le; 25%</p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Breached %</p>
          <p class="text-xl sm:text-2xl font-black text-rose-600 mt-1 font-mono">{{ slaData.metrics?.breached_percent || 0 }}%</p>
          <p class="text-[11px] text-slate-600 mt-1">Melebihi target SLA</p>
        </div>
      </div>

      <!-- Latency Distribution Statistics -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Rata-rata Durasi (Mean)</p>
          <p class="text-xl sm:text-2xl font-black text-indigo-600 mt-1 font-mono">
            {{ slaData.metrics?.average_duration_hours || 0 }} <span class="text-xs text-slate-600 font-normal">Jam</span>
          </p>
          <p class="text-[11px] text-slate-600 mt-1">Durasi keseluruhan dibagi jumlah tugas</p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
          <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Median (P50)</p>
          <p class="text-xl sm:text-2xl font-black text-slate-800 mt-1 font-mono">
            {{ slaData.metrics?.median_duration_hours || 0 }} <span class="text-xs text-slate-600 font-normal">Jam</span>
          </p>
          <p class="text-[11px] text-slate-600 mt-1">Nilai tengah kecepatan pemrosesan</p>
        </div>

        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-1.5">
            <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">Tail Latency (P90)</p>
            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-50 text-purple-700">Audit Metric</span>
          </div>
          <p class="text-xl sm:text-2xl font-black text-purple-700 mt-1 font-mono">
            {{ slaData.metrics?.p90_duration_hours || 0 }} <span class="text-xs text-slate-600 font-normal">Jam</span>
          </p>
          <p class="text-[11px] text-slate-600 mt-1">90% tugas diselesaikan dalam batas ini</p>
        </div>
      </div>
    </div>

    <!-- Top Bottleneck Highlight -->
    <div
      v-if="!isLoading && slaData.bottleneck_stage"
      class="p-4 rounded-2xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs"
      :class="slaData.bottleneck_stage.breached_count > 0 ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-slate-50 border-slate-200 text-slate-800'"
    >
      <div>
        <span class="font-bold uppercase tracking-wider text-[10px]">Tahap Bottleneck Utama:</span>
        <strong class="ml-1.5">{{ slaData.bottleneck_stage.stage_name }}</strong>
        <span class="ml-2">({{ slaData.bottleneck_stage.breached_count }} breached • {{ slaData.bottleneck_stage.open_count || 0 }} antrean aktif)</span>
      </div>
      <router-link to="/reports/analytics" class="font-bold text-indigo-700 hover:underline shrink-0">
        Heatmap &amp; Forecasting →
      </router-link>
    </div>

    <!-- Bottleneck Detection per Workflow Stage -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
            Analisis Durasi per Tahapan Workflow (Bottleneck Detection)
          </h2>
          <p class="text-[11px] text-slate-600 mt-0.5">
            Mendeteksi tahap verifikasi atau persetujuan yang memakan waktu terlama dan memiliki rasio keterlambatan tertinggi.
          </p>
        </div>
        <span class="text-[11px] font-bold text-indigo-700 bg-indigo-50 px-3 py-1 rounded-xl self-start sm:self-auto">
          Workflow V1
        </span>
      </div>

      <!-- Mobile Card View (No horizontal scroll) -->
      <div class="md:hidden space-y-3">
        <div v-if="!isLoading && (!slaData.stage_breakdown || slaData.stage_breakdown.length === 0)" class="py-8 text-center text-slate-600 text-xs">
          Belum ada riwayat tahap workflow tercatat.
        </div>
        <div
          v-for="s in slaData.stage_breakdown"
          :key="`rsm-${s.stage_code}`"
          class="p-3.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 space-y-2.5 text-xs"
        >
          <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
              <p class="font-bold text-slate-800">{{ s.stage_name }}</p>
              <p class="text-[10px] text-slate-600 font-mono">{{ s.stage_code }}</p>
            </div>
            <span
              class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0"
              :class="s.breached_count > 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
            >
              {{ s.breached_count > 0 ? 'Potensi Kendala' : 'Lancar' }}
            </span>
          </div>
          <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/60">
            <div>
              <p class="text-[10px] text-slate-600">Volume</p>
              <p class="font-mono font-bold text-slate-800">{{ s.total }} tugas</p>
            </div>
            <div>
              <p class="text-[10px] text-slate-600">Rata-rata</p>
              <p class="font-mono font-bold text-indigo-600">{{ formatDuration(s.avg_duration) }}</p>
            </div>
            <div class="text-right">
              <p class="text-[10px] text-slate-600">Breached</p>
              <p class="font-mono font-bold" :class="s.breached_count > 0 ? 'text-rose-600' : 'text-slate-600'">{{ s.breached_count }}</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-slate-100 text-slate-600 font-bold uppercase text-[10px]">
              <th class="pb-3">Tahap Workflow</th>
              <th class="pb-3 text-right">Volume Klaim</th>
              <th class="pb-3 text-right">Rata-rata Waktu</th>
              <th class="pb-3 text-right">SLA Terlewat (Breached)</th>
              <th class="pb-3 text-center">Status Bottleneck</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr v-if="!isLoading && (!slaData.stage_breakdown || slaData.stage_breakdown.length === 0)">
              <td colspan="5" class="py-8 text-center text-slate-600">Belum ada riwayat tahap workflow tercatat.</td>
            </tr>
            <tr v-for="s in slaData.stage_breakdown" :key="s.stage_code" class="hover:bg-slate-50">
              <td class="py-3.5">
                <p class="font-bold text-slate-800">{{ s.stage_name }}</p>
                <p class="text-[10px] text-slate-600 font-mono">{{ s.stage_code }}</p>
              </td>
              <td class="py-3.5 text-right font-mono text-slate-700">{{ s.total }} tugas</td>
              <td class="py-3.5 text-right font-mono font-bold text-indigo-600">
                {{ formatDuration(s.avg_duration) }}
              </td>
              <td class="py-3.5 text-right font-mono font-bold" :class="s.breached_count > 0 ? 'text-rose-600' : 'text-slate-600'">
                {{ s.breached_count }}
              </td>
              <td class="py-3.5 text-center">
                <span
                  class="px-2.5 py-1 rounded-full text-[10px] font-bold"
                  :class="s.breached_count > 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                >
                  {{ s.breached_count > 0 ? 'Potensi Kendala' : 'Lancar' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api/client';

const isLoading = ref(true);
const slaData = ref({});

function formatDuration(minutes) {
  if (!minutes) return '0 mnt';
  const m = Math.round(minutes);
  if (m >= 60) {
    const hours = (m / 60).toFixed(1);
    return `${hours} jam (${m} mnt)`;
  }
  return `${m} mnt`;
}

async function fetchData() {
  isLoading.value = true;
  try {
    const res = await api.get('/reports/sla');
    slaData.value = res.data.data || {};
  } catch (e) {
    // handled
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  fetchData();
});
</script>
