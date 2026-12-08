<template>
  <div class="space-y-6">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs font-medium text-slate-600 mb-1">
          <router-link to="/reports" class="hover:text-indigo-600 transition">Pusat Laporan</router-link>
          <span aria-hidden="true">/</span>
          <span class="text-indigo-600 font-bold">Analitik &amp; Prediksi</span>
        </div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Advanced Analytics: Heatmap Wilayah, Bottleneck SLA &amp; Forecasting
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Distribusi klaim per wilayah operasional, titik hambatan workflow manajemen, dan estimasi pengeluaran bulan berikutnya
        </p>
      </div>

      <div class="flex items-center gap-2 w-full sm:w-auto">
        <select
          v-model="selectedMonths"
          @change="fetchData"
          aria-label="Basis periode forecasting"
          class="flex-1 sm:flex-none px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700"
        >
          <option :value="3">Basis 3 Bulan</option>
          <option :value="6">Basis 6 Bulan</option>
          <option :value="12">Basis 12 Bulan</option>
        </select>

        <button
          type="button"
          @click="fetchData"
          :disabled="isLoading"
          class="min-h-[44px] sm:min-h-0 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs cursor-pointer disabled:opacity-50"
        >
          Segarkan
        </button>
      </div>
    </div>

    <div
      v-if="errorMessage"
      role="alert"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3"
    >
      <span>{{ errorMessage }}</span>
      <button type="button" @click="fetchData" class="px-3 py-1.5 rounded-xl bg-rose-700 text-white font-bold text-xs cursor-pointer">
        Coba Lagi
      </button>
    </div>

    <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-3 gap-4 motion-safe:animate-pulse">
      <div v-for="i in 3" :key="i" class="h-32 bg-slate-200/60 rounded-2xl"></div>
    </div>

    <template v-else>
      <!-- 1. Spending Forecast Section -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-700">
              1. Forecasting Pengeluaran — {{ forecast.next_period || 'Bulan Depan' }}
            </p>
            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 font-mono mt-1">
              Rp {{ formatNumber(forecast.predicted_amount) }}
            </h2>
            <p class="text-xs text-slate-600 mt-1">
              Estimasi <strong>{{ forecast.predicted_claim_count || 0 }} berkas</strong> • Metode: {{ forecast.method }}
            </p>
          </div>
          <span
            class="px-3 py-1 rounded-full text-xs font-bold border"
            :class="{
              'bg-rose-50 text-rose-700 border-rose-200': forecast.trend_direction === 'UP',
              'bg-emerald-50 text-emerald-700 border-emerald-200': forecast.trend_direction === 'DOWN',
              'bg-slate-100 text-slate-700 border-slate-200': forecast.trend_direction === 'STABLE',
            }"
          >
            {{ trendLabel }} ({{ forecast.delta_percent > 0 ? '+' : '' }}{{ forecast.delta_percent || 0 }}%)
          </span>
        </div>

        <!-- Category Forecast Split -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div
            v-for="cat in forecast.by_category || []"
            :key="cat.type"
            class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70"
          >
            <div class="flex items-center justify-between text-xs">
              <span class="font-bold text-slate-700">{{ cat.label }}</span>
              <span class="font-mono text-[11px] text-indigo-700 font-bold">{{ cat.share_percent }}%</span>
            </div>
            <p class="font-mono font-black text-base text-slate-900 mt-1">
              Rp {{ formatNumber(cat.predicted_amount) }}
            </p>
          </div>
        </div>

        <!-- Historical + Forecast Mini Bar Series -->
        <div class="space-y-2.5 pt-2 border-t border-slate-100">
          <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Historis vs Proyeksi</p>
          <div v-for="h in forecastSeries" :key="h.period" class="space-y-1">
            <div class="flex items-center justify-between text-xs">
              <span :class="h.isForecast ? 'font-extrabold text-indigo-700' : 'font-semibold text-slate-700'">
                {{ h.period }} <span v-if="h.isForecast" class="text-[10px] uppercase">(Prediksi)</span>
              </span>
              <span class="font-mono text-[11px]" :class="h.isForecast ? 'font-bold text-indigo-700' : 'text-slate-600'">
                Rp {{ formatNumber(h.amount) }}
              </span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
              <div
                class="h-full rounded-full transition-all duration-500"
                :class="h.isForecast ? 'bg-indigo-600' : 'bg-slate-400'"
                :style="{ width: `${getForecastBarWidth(h.amount)}%` }"
              ></div>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Regional Heatmap (users.wilayah) -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
              2. Heatmap Klaim per Wilayah Operasional
            </h2>
            <p class="text-[11px] text-slate-600 mt-0.5">
              Intensitas warna menunjukkan konsentrasi nominal dan volume pengajuan berdasarkan wilayah karyawan.
            </p>
          </div>
          <span v-if="heatmap.top_region" class="px-3 py-1 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200 text-xs font-bold">
            Tertinggi: {{ heatmap.top_region.wilayah }} ({{ heatmap.top_region.share_percent }}%)
          </span>
        </div>

        <div v-if="!heatmap.regions || heatmap.regions.length === 0" class="py-8 text-center text-xs text-slate-600">
          Belum ada data klaim aktif untuk dipetakan per wilayah.
        </div>

        <template v-else>
          <!-- Visual Heatmap Tiles -->
          <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
            <div
              v-for="r in heatmap.regions"
              :key="r.wilayah"
              class="p-3.5 rounded-xl border transition space-y-1.5"
              :class="getHeatmapTileClass(r.intensity)"
            >
              <div class="flex items-center justify-between gap-1">
                <p class="text-xs font-bold truncate">{{ r.wilayah }}</p>
                <span class="font-mono text-[10px] font-bold opacity-80">{{ r.share_percent }}%</span>
              </div>
              <p class="font-mono font-black text-sm">Rp {{ formatNumber(r.total_amount) }}</p>
              <p class="text-[10px] opacity-85">
                {{ r.claim_count }} klaim • {{ r.unique_requesters }} personel
              </p>
            </div>
          </div>

          <!-- Ranked Table -->
          <div class="overflow-x-auto pt-2 border-t border-slate-100">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-slate-100 text-slate-600 font-bold uppercase text-[10px]">
                  <th class="pb-2.5">Wilayah</th>
                  <th class="pb-2.5 text-right">Volume Klaim</th>
                  <th class="pb-2.5 text-right">Personel</th>
                  <th class="pb-2.5 text-right">Total Nominal</th>
                  <th class="pb-2.5 text-right">Terealisasi (PAID)</th>
                  <th class="pb-2.5 text-right">Porsi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-50">
                <tr v-for="r in heatmap.regions" :key="`tbl-${r.wilayah}`" class="hover:bg-slate-50">
                  <td class="py-2.5 font-bold text-slate-800">{{ r.wilayah }}</td>
                  <td class="py-2.5 text-right font-mono text-slate-700">{{ r.claim_count }}</td>
                  <td class="py-2.5 text-right font-mono text-slate-700">{{ r.unique_requesters }}</td>
                  <td class="py-2.5 text-right font-mono font-bold text-slate-900">Rp {{ formatNumber(r.total_amount) }}</td>
                  <td class="py-2.5 text-right font-mono text-emerald-700">Rp {{ formatNumber(r.paid_amount) }}</td>
                  <td class="py-2.5 text-right font-mono font-bold text-indigo-700">{{ r.share_percent }}%</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
      </div>

      <!-- 3. Management SLA Bottleneck Monitor -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
              3. Monitoring Bottleneck SLA Manajemen
            </h2>
            <p class="text-[11px] text-slate-600 mt-0.5">
              Mengidentifikasi tahapan workflow dengan antrean aktif terbanyak dan pelanggaran SLA tertinggi.
            </p>
          </div>
          <router-link to="/reports/sla" class="text-xs font-bold text-indigo-700 hover:underline">
            Buka Laporan SLA Lengkap →
          </router-link>
        </div>

        <div
          v-if="sla.bottleneck_stage"
          class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          :class="sla.bottleneck_stage.breached_count > 0 ? 'bg-rose-50 border-rose-200 text-rose-950' : 'bg-slate-50 border-slate-200 text-slate-800'"
        >
          <div>
            <p class="text-[10px] font-bold uppercase tracking-wider opacity-80">Tahap Paling Rawan Hambatan (Top Bottleneck)</p>
            <p class="text-sm font-black mt-0.5">{{ sla.bottleneck_stage.stage_name }}</p>
            <p class="text-xs mt-0.5">
              {{ sla.bottleneck_stage.breached_count }} SLA terlewat ({{ sla.bottleneck_stage.breach_rate }}%) • {{ sla.bottleneck_stage.open_count }} klaim sedang menunggu • rata-rata {{ formatDuration(sla.bottleneck_stage.avg_duration) }}
            </p>
          </div>
          <span class="font-mono text-xs font-bold px-3 py-1 rounded-lg bg-white border border-current/20 self-start sm:self-auto">
            {{ sla.bottleneck_stage.stage_code }}
          </span>
        </div>

        <div v-if="!sla.stage_breakdown || sla.stage_breakdown.length === 0" class="py-6 text-center text-xs text-slate-600">
          Belum ada data tahapan SLA tercatat.
        </div>

        <div v-else class="space-y-3">
          <div
            v-for="s in sla.stage_breakdown"
            :key="s.stage_code"
            class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 space-y-1.5 text-xs"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <span class="font-bold text-slate-900">{{ s.stage_name }}</span>
                <span class="ml-2 text-[11px] font-mono text-slate-600">Antrean aktif: {{ s.open_count }}</span>
              </div>
              <div class="font-mono text-[11px] flex items-center gap-3">
                <span class="text-slate-700">Avg: <strong>{{ formatDuration(s.avg_duration) }}</strong></span>
                <span :class="s.breached_count > 0 ? 'text-rose-700 font-bold' : 'text-emerald-700 font-bold'">
                  Breach: {{ s.breached_count }}/{{ s.total }} ({{ s.breach_rate }}%)
                </span>
              </div>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
              <div
                class="h-full rounded-full"
                :class="s.breach_rate > 25 ? 'bg-rose-600' : s.breach_rate > 0 ? 'bg-amber-500' : 'bg-emerald-500'"
                :style="{ width: `${Math.max(s.breach_rate, s.total > 0 ? 4 : 0)}%` }"
              ></div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api/client';

const isLoading = ref(true);
const errorMessage = ref('');
const selectedMonths = ref(6);
const analytics = ref({ heatmap: {}, forecast: {}, sla: {} });

const heatmap = computed(() => analytics.value.heatmap || {});
const forecast = computed(() => analytics.value.forecast || {});
const sla = computed(() => analytics.value.sla || {});

const trendLabel = computed(() => {
  if (forecast.value.trend_direction === 'UP') return 'Tren Naik';
  if (forecast.value.trend_direction === 'DOWN') return 'Tren Turun';
  return 'Tren Stabil';
});

const forecastSeries = computed(() => {
  const hist = (forecast.value.history || []).map((h) => ({
    period: h.period,
    amount: Number(h.claimed_amount) || 0,
    isForecast: false,
  }));
  if (forecast.value.next_period) {
    hist.push({
      period: forecast.value.next_period,
      amount: Number(forecast.value.predicted_amount) || 0,
      isForecast: true,
    });
  }
  return hist;
});

const maxSeriesAmount = computed(() => {
  const max = Math.max(0, ...forecastSeries.value.map((x) => x.amount));
  return max > 0 ? max : 1;
});

function getForecastBarWidth(amount) {
  if (!amount) return 0;
  return Math.min(100, Math.max(4, Math.round((amount / maxSeriesAmount.value) * 100)));
}

function getHeatmapTileClass(intensity) {
  if (intensity >= 75) return 'bg-indigo-600 text-white border-indigo-700';
  if (intensity >= 50) return 'bg-indigo-100 text-indigo-950 border-indigo-300';
  if (intensity >= 25) return 'bg-indigo-50 text-indigo-900 border-indigo-200';
  return 'bg-slate-50 text-slate-800 border-slate-200';
}

function formatNumber(num) {
  return new Intl.NumberFormat('id-ID').format(Math.round(num || 0));
}

function formatDuration(minutes) {
  if (!minutes) return '0 mnt';
  const m = Math.round(minutes);
  return m >= 60 ? `${(m / 60).toFixed(1)} jam` : `${m} mnt`;
}

async function fetchData() {
  isLoading.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get(`/reports/analytics?months=${selectedMonths.value}`);
    analytics.value = res.data.data || { heatmap: {}, forecast: {}, sla: {} };
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat analitik & prediksi.';
  } finally {
    isLoading.value = false;
  }
}

onMounted(fetchData);
</script>
