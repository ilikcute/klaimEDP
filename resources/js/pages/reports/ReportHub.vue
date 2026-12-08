<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs font-semibold text-indigo-600 mb-1">
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
          </svg>
          <span>Pusat Laporan & Analisa</span>
        </div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Direktori Laporan Klaim EDP
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Pilih modul laporan spesifik untuk analisa mendalam per halaman utuh dengan performa optimal.
        </p>
      </div>

      <button
        v-if="authStore.hasPermission('report.export')"
        type="button"
        @click="exportCsv"
        class="w-full sm:w-auto min-h-[44px] sm:min-h-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs shadow-xs transition cursor-pointer"
      >
        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        Ekspor Semua Klaim (CSV)
      </button>
    </div>

    <div
      v-if="errorMessage"
      role="alert"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3"
    >
      <span>{{ errorMessage }}</span>
      <button type="button" @click="errorMessage = ''" aria-label="Tutup pesan error" class="p-1 text-rose-700 hover:text-rose-900 font-bold cursor-pointer">✕</button>
    </div>

    <!-- Quick Navigation Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
      <router-link
        v-for="rep in reportModules"
        :key="rep.route"
        :to="rep.route"
        class="group bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-sm hover:border-indigo-300 transition-all duration-200 flex flex-col justify-between"
      >
        <div class="space-y-3">
          <div class="w-9 h-9 rounded-xl flex items-center justify-center font-mono font-black text-xs transition-colors" :class="rep.badgeClass">
            <span aria-hidden="true">{{ rep.code }}</span>
          </div>
          <div>
            <h2 class="text-sm font-bold text-slate-900 group-hover:text-indigo-600 transition-colors">
              {{ rep.title }}
            </h2>
            <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">
              {{ rep.description }}
            </p>
          </div>
        </div>

        <div class="pt-4 mt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-indigo-600 group-hover:translate-x-0.5 transition-transform">
          <span>Buka Laporan</span>
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
          </svg>
        </div>
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useAuthStore } from '../../stores/auth';
import { downloadAuthenticatedFile } from '../../api/client';

const authStore = useAuthStore();
const errorMessage = ref('');

async function exportCsv() {
  errorMessage.value = '';
  try {
    await downloadAuthenticatedFile('/reports/claims/export', 'rekap_klaim.csv');
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal mengekspor CSV klaim.';
  }
}

const reportModules = [
  {
    code: '01',
    title: 'Kategori Klaim',
    description: 'Analisa proporsi dan volume klaim berdasarkan kategori BBM, Tol, dan Pengobatan/Kesehatan.',
    route: '/reports/by-type',
    badgeClass: 'bg-emerald-50 text-emerald-700 border border-emerald-200/70',
  },
  {
    code: '02',
    title: 'Tren Historis',
    description: 'Perbandingan nominal pengajuan klaim vs realisasi pencairan (PAID) hingga 12 bulan terakhir.',
    route: '/reports/historical',
    badgeClass: 'bg-blue-50 text-blue-700 border border-blue-200/70',
  },
  {
    code: '03',
    title: 'SLA & Latensi',
    description: 'Monitoring persentase ketepatan waktu SLA, P90 tail latency, dan deteksi bottleneck per tahapan.',
    route: '/reports/sla',
    badgeClass: 'bg-indigo-50 text-indigo-700 border border-indigo-200/70',
  },
  {
    code: '04',
    title: 'Rasio Konsumsi BBM',
    description: 'Audit rasio KM/Liter per kendaraan, standar pemakaian, selisih variansi, dan status kepatuhan.',
    route: '/reports/bbm',
    badgeClass: 'bg-amber-50 text-amber-800 border border-amber-200/70',
  },
  {
    code: '05',
    title: 'Plafon Kesehatan',
    description: 'Pemanfaatan kuota plafon tahunan Rp 10.000.000 per karyawan, klaim terbayar, dan sisa saldo.',
    route: '/reports/health',
    badgeClass: 'bg-teal-50 text-teal-700 border border-teal-200/70',
  },
  {
    code: '06',
    title: 'Approval DBM / BM',
    description: 'Statistik approval manajemen di bawah kebijakan kuorum ANY_OF (satu tanda tangan DBM atau BM).',
    route: '/reports/approvals',
    badgeClass: 'bg-slate-100 text-slate-700 border border-slate-200',
  },
  {
    code: '07',
    title: 'Aging Klaim (Tunggakan)',
    description: 'Distribusi umur klaim berjalan (0-1 hari, 2-3 hari, 4-7 hari, hingga >14 hari) untuk mitigasi keterlambatan.',
    route: '/reports/aging',
    badgeClass: 'bg-rose-50 text-rose-700 border border-rose-200/70',
  },
  {
    code: '08',
    title: 'Deteksi Fraud & Duplikasi',
    description: 'Audit otomatis foto kuitansi duplikat (SHA-256), anomali odometer/BBM, dan cross-check GPS SPBU.',
    route: '/reports/duplicates',
    badgeClass: 'bg-orange-50 text-orange-800 border border-orange-200/70',
  },
  {
    code: '09',
    title: 'Heatmap & Forecasting',
    description: 'Peta intensitas klaim per wilayah operasional, bottleneck SLA manajemen, dan prediksi pengeluaran bulan depan.',
    route: '/reports/analytics',
    badgeClass: 'bg-indigo-50 text-indigo-800 border border-indigo-200/70',
  },
];
</script>
