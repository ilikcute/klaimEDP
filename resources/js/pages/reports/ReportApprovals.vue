<template>
  <div class="space-y-6">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs font-medium text-slate-600 mb-1">
          <router-link to="/reports" class="hover:text-indigo-600 transition">Pusat Laporan</router-link>
          <span aria-hidden="true">/</span>
          <span class="text-indigo-600 font-bold">Persetujuan Manajemen</span>
        </div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Laporan Persetujuan Manajemen (DBM / BM)
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Jumlah dan nominal klaim yang disetujui masing-masing approver manajemen
        </p>
      </div>

      <div class="flex items-center gap-2 w-full sm:w-auto">
        <button
          type="button"
          @click="fetchData"
          :disabled="isLoading"
          class="min-h-[44px] sm:min-h-0 w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-2xs transition disabled:opacity-50 cursor-pointer"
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
    <div v-if="isLoading" class="grid grid-cols-1 md:grid-cols-2 gap-4 motion-safe:animate-pulse" aria-hidden="true">
      <div v-for="i in 2" :key="i" class="h-44 bg-slate-200/60 rounded-2xl"></div>
    </div>

    <template v-else-if="!errorMessage">
      <!-- Policy note -->
      <p class="text-xs text-slate-700 leading-relaxed bg-slate-50 border border-slate-200 rounded-xl px-4 py-3">
        <strong class="text-slate-900">Kebijakan kuorum: {{ approvalData.rule || 'ANY_OF (DBM OR BM)' }}.</strong>
        Klaim yang lolos Verifikasi Finance cukup disetujui salah satu dari DBM atau BM (kuorum 1). Setelah itu status langsung APPROVED dan siap dibayar Finance.
      </p>

      <!-- Approver Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div
          v-for="a in approvers"
          :key="a.code"
          class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4"
        >
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl border flex items-center justify-center font-black text-sm" :class="a.badgeClass">
                {{ a.code }}
              </div>
              <div>
                <h2 class="text-sm font-bold text-slate-900">{{ a.title }}</h2>
                <p class="text-[11px] text-slate-600">{{ a.subtitle }}</p>
              </div>
            </div>
            <span v-if="totalApprovals > 0" class="text-xs font-bold px-2.5 py-1 rounded-full border" :class="a.badgeClass">
              {{ a.share }}% porsi
            </span>
          </div>

          <div class="space-y-1">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Klaim Disetujui</p>
            <p class="text-3xl font-black text-slate-900 font-mono">
              {{ a.count }} <span class="text-xs text-slate-600 font-normal">klaim</span>
            </p>
          </div>

          <div class="pt-3 border-t border-slate-100 space-y-1">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Nominal Disetujui</p>
            <p class="text-xl font-black font-mono" :class="a.amountClass">Rp {{ formatNumber(a.amount) }}</p>
          </div>
        </div>
      </div>

      <!-- Workload Distribution -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-3">
        <div class="flex items-center justify-between gap-2 text-xs font-bold text-slate-800">
          <h2>Distribusi Persetujuan (DBM vs BM)</h2>
          <span class="text-slate-600 font-normal">{{ totalApprovals }} total persetujuan</span>
        </div>

        <p v-if="totalApprovals === 0" class="py-4 text-center text-xs text-slate-600">
          Belum ada persetujuan manajemen yang tercatat.
        </p>

        <template v-else>
          <div
            role="progressbar"
            :aria-valuenow="approvers[0].share"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-label="Distribusi persetujuan DBM dan BM"
            class="w-full bg-slate-100 h-3 rounded-full overflow-hidden flex"
          >
            <div
              v-for="a in approvers"
              :key="a.code"
              class="h-full transition-all duration-500"
              :class="a.barClass"
              :style="{ width: `${a.share}%` }"
              :title="`Porsi ${a.code}`"
            ></div>
          </div>

          <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px] text-slate-600">
            <div v-for="a in approvers" :key="a.code" class="flex items-center gap-1.5">
              <span class="w-2.5 h-2.5 rounded-full" :class="a.barClass" aria-hidden="true"></span>
              <span>{{ a.code }}: {{ a.share }}%</span>
            </div>
          </div>
        </template>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api/client';

const isLoading = ref(true);
const errorMessage = ref('');
const approvalData = ref({});

function formatNumber(num) {
  return new Intl.NumberFormat('id-ID').format(num || 0);
}

const totalApprovals = computed(
  () => (approvalData.value.dbm?.approved_count || 0) + (approvalData.value.bm?.approved_count || 0)
);

const dbmShare = computed(() => {
  if (totalApprovals.value === 0) return 0;
  return Math.round(((approvalData.value.dbm?.approved_count || 0) / totalApprovals.value) * 100);
});

const approvers = computed(() => {
  const empty = totalApprovals.value === 0;

  return [
    {
      code: 'DBM',
      title: 'Deputy Branch Manager',
      subtitle: 'Wakil Kepala Cabang',
      count: approvalData.value.dbm?.approved_count || 0,
      amount: approvalData.value.dbm?.total_amount,
      share: dbmShare.value,
      badgeClass: 'bg-indigo-50 border-indigo-100 text-indigo-700',
      amountClass: 'text-indigo-700',
      barClass: 'bg-indigo-600',
    },
    {
      code: 'BM',
      title: 'Branch Manager',
      subtitle: 'Kepala Cabang',
      count: approvalData.value.bm?.approved_count || 0,
      amount: approvalData.value.bm?.total_amount,
      share: empty ? 0 : 100 - dbmShare.value,
      badgeClass: 'bg-teal-50 border-teal-100 text-teal-700',
      amountClass: 'text-teal-700',
      barClass: 'bg-teal-600',
    },
  ];
});

async function fetchData() {
  isLoading.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get('/reports/management-approval');
    approvalData.value = res.data.data || {};
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat laporan persetujuan manajemen. Periksa koneksi lalu coba lagi.';
  } finally {
    isLoading.value = false;
  }
}

onMounted(fetchData);
</script>
