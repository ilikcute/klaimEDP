<template>
  <div class="space-y-6">
    <!-- Header & Breadcrumbs -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs font-medium text-slate-600 mb-1">
          <router-link to="/reports" class="hover:text-indigo-600 transition">Pusat Laporan</router-link>
          <span aria-hidden="true">/</span>
          <span class="text-indigo-600 font-bold">Deteksi Fraud &amp; Duplikasi</span>
        </div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Sistem Deteksi Fraud &amp; Duplikasi Klaim
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Audit otomatis duplikat foto/kuitansi, anomali odometer &amp; rasio BBM, serta cross-check koordinat GPS SPBU terdaftar
        </p>
      </div>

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

    <div
      v-if="errorMessage"
      role="alert"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3"
    >
      <span>{{ errorMessage }}</span>
      <button type="button" @click="errorMessage = ''" aria-label="Tutup pesan error" class="p-1 text-rose-700 hover:text-rose-900 font-bold cursor-pointer">✕</button>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Foto Duplikat (SHA-256)</p>
        <p class="text-2xl font-black font-mono mt-1" :class="duplicateDocs.length > 0 ? 'text-rose-600' : 'text-emerald-700'">
          {{ duplicateDocs.length }}
        </p>
        <p class="text-[11px] text-slate-600 mt-0.5">Hash gambar identik lintas klaim</p>
      </div>

      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Nota Ganda</p>
        <p class="text-2xl font-black font-mono mt-1" :class="(duplicateData.potential_duplicates_count || 0) > 0 ? 'text-amber-700' : 'text-emerald-700'">
          {{ duplicateData.potential_duplicates_count || 0 }}
        </p>
        <p class="text-[11px] text-slate-600 mt-0.5">Nominal &amp; tanggal sama</p>
      </div>

      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Anomali Odometer/BBM</p>
        <p class="text-2xl font-black font-mono mt-1" :class="odometerAnomalies.length > 0 ? 'text-rose-600' : 'text-emerald-700'">
          {{ odometerAnomalies.length }}
        </p>
        <p class="text-[11px] text-slate-600 mt-0.5">Rasio ekstrem / lonjakan KM</p>
      </div>

      <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">GPS di Luar SPBU</p>
        <p class="text-2xl font-black font-mono mt-1" :class="gpsMismatches.length > 0 ? 'text-amber-700' : 'text-emerald-700'">
          {{ gpsMismatches.length }}
        </p>
        <p class="text-[11px] text-slate-600 mt-0.5">{{ spbuList.length }} SPBU terdaftar</p>
      </div>
    </div>

    <div v-if="isLoading" class="h-64 bg-slate-200/60 rounded-2xl motion-safe:animate-pulse"></div>

    <template v-else>
      <!-- 1. Duplicate Photos (SHA-256) -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
            1. Deteksi Foto Kuitansi Duplikat (SHA-256)
          </h2>
          <span class="text-[11px] text-slate-600">Mencocokkan hash file asli &amp; tersimpan</span>
        </div>

        <div v-if="duplicateDocs.length === 0" class="py-5 text-center text-xs text-slate-600">
          Tidak ditemukan foto kuitansi identik yang diunggah lebih dari satu kali.
        </div>

        <div v-else class="space-y-2.5">
          <div
            v-for="(item, idx) in duplicateDocs"
            :key="`dd-${idx}`"
            class="p-3.5 rounded-xl bg-rose-50/60 border border-rose-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2"
          >
            <div>
              <p class="font-bold text-rose-900">Hash {{ item.hash_prefix }}… ({{ item.claims.length }} klaim)</p>
              <p class="text-[11px] text-slate-700 mt-0.5">File: {{ item.filenames.join(', ') }}</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
              <router-link
                v-for="c in item.claims"
                :key="c.claim_id"
                :to="`/claims/${c.claim_id}`"
                class="px-2.5 py-1 rounded-lg bg-white border border-rose-200 text-rose-800 hover:bg-rose-100 font-mono font-bold text-[11px]"
              >
                {{ c.claim_number }} ({{ c.requester_name }})
              </router-link>
            </div>
          </div>
        </div>
      </div>

      <!-- 2. Odometer & BBM Anomalies -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
            2. Analisis Anomali Odometer &amp; Rasio BBM
          </h2>
          <span class="text-[11px] text-slate-600">Rasio &lt;50% / &gt;250% standar, mundur, atau &gt;800 KM</span>
        </div>

        <div v-if="odometerAnomalies.length === 0" class="py-5 text-center text-xs text-slate-600">
          Tidak ditemukan anomali odometer atau konsumsi BBM yang tidak wajar.
        </div>

        <div v-else class="space-y-2.5">
          <div
            v-for="(a, idx) in odometerAnomalies"
            :key="`oa-${idx}`"
            class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div class="space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <router-link :to="`/claims/${a.claim_id}`" class="font-mono font-bold text-indigo-700 hover:underline">
                  {{ a.claim_number }}
                </router-link>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold" :class="a.severity === 'HIGH' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900'">
                  {{ a.title }}
                </span>
              </div>
              <p class="text-[11px] text-slate-700">{{ a.detail }}</p>
              <p class="text-[10px] text-slate-500 font-mono">
                {{ a.requester_name }} • {{ a.vehicle }} • {{ a.distance_km }} KM / {{ a.fuel_liter }} L ({{ a.actual_km_per_liter }} KM/L)
              </p>
            </div>
            <router-link
              :to="`/claims/${a.claim_id}`"
              class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-indigo-50 text-indigo-700 font-bold text-[11px] shrink-0 text-center"
            >
              Periksa →
            </router-link>
          </div>
        </div>
      </div>

      <!-- 3. GPS Cross-Check Against Registered SPBU -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
              3. Cross-Check Koordinat GPS Foto Struk vs SPBU Terdaftar
            </h2>
            <p class="text-[11px] text-slate-600 mt-0.5">
              Memvalidasi jarak lokasi pengambilan foto struk BBM terhadap radius SPBU resmi.
            </p>
          </div>
          <button
            v-if="canManageSpbu"
            type="button"
            @click="showSpbuManager = !showSpbuManager"
            class="px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-xs cursor-pointer"
          >
            {{ showSpbuManager ? 'Tutup Master SPBU' : `Kelola SPBU (${spbuList.length})` }}
          </button>
        </div>

        <!-- Inline SPBU Manager (Admin / EDP Adm) -->
        <div v-if="canManageSpbu && showSpbuManager" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
          <form @submit.prevent="addSpbu" class="grid grid-cols-1 sm:grid-cols-6 gap-2 text-xs">
            <input v-model="newSpbu.code" required placeholder="Kode (44.551.01)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2" />
            <input v-model="newSpbu.name" required placeholder="Nama SPBU" class="sm:col-span-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2" />
            <input v-model.number="newSpbu.latitude" type="number" step="any" required placeholder="Latitude (-7.78)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 font-mono" />
            <input v-model.number="newSpbu.longitude" type="number" step="any" required placeholder="Longitude (110.39)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 font-mono" />
            <button type="submit" :disabled="savingSpbu" class="rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-3 py-2 cursor-pointer disabled:opacity-50">
              Tambah SPBU
            </button>
          </form>

          <div v-if="spbuList.length > 0" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
            <div v-for="s in spbuList" :key="s.id" class="p-2.5 rounded-lg bg-white border border-slate-200 flex items-center justify-between gap-2 text-[11px]">
              <div class="min-w-0">
                <p class="font-bold text-slate-800 truncate">{{ s.name }}</p>
                <p class="font-mono text-[10px] text-slate-600">{{ s.code }} • {{ Number(s.latitude).toFixed(4) }}, {{ Number(s.longitude).toFixed(4) }} ({{ s.radius_meters }}m)</p>
              </div>
              <button type="button" @click="deleteSpbu(s)" aria-label="Hapus SPBU" class="p-1 text-rose-600 hover:text-rose-800 font-bold cursor-pointer">✕</button>
            </div>
          </div>
        </div>

        <div v-if="gpsMismatches.length === 0" class="py-5 text-center text-xs text-slate-600">
          Tidak ditemukan foto struk BBM dengan koordinat di luar radius SPBU terdaftar.
        </div>

        <div v-else class="space-y-2.5">
          <div
            v-for="(g, idx) in gpsMismatches"
            :key="`gps-${idx}`"
            class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2"
          >
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <router-link :to="`/claims/${g.claim_id}`" class="font-mono font-bold text-indigo-700 hover:underline">
                  {{ g.claim_number }}
                </router-link>
                <span class="text-slate-700 font-semibold">{{ g.requester_name }}</span>
              </div>
              <p class="text-[11px] text-amber-950 mt-0.5">
                Jarak <strong>{{ g.distance_meters >= 1000 ? (g.distance_meters / 1000).toFixed(2) + ' km' : Math.round(g.distance_meters) + ' m' }}</strong> dari {{ g.nearest_spbu }} (batas {{ g.radius_meters }} m).
              </p>
              <p class="text-[10px] font-mono text-slate-600 mt-0.5">
                {{ g.filename }} • {{ g.latitude.toFixed(6) }}, {{ g.longitude.toFixed(6) }}
              </p>
            </div>
            <a
              :href="`https://www.google.com/maps?q=${g.latitude},${g.longitude}`"
              target="_blank"
              rel="noopener noreferrer"
              class="px-3 py-1.5 rounded-xl bg-white border border-amber-300 text-amber-900 font-bold text-[11px] shrink-0 text-center"
            >
              Cek Peta ↗
            </a>
          </div>
        </div>
      </div>

      <!-- 4. Duplicate Receipt Entries (Nominal + Tanggal) -->
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
            4. Pasangan Nota dengan Nominal &amp; Tanggal Identik
          </h2>
          <span class="text-xs text-slate-600 font-medium">Kriteria: Nominal &amp; Tanggal Transaksi Sama</span>
        </div>

        <div v-if="!duplicateData.records || duplicateData.records.length === 0" class="py-6 text-center text-slate-600 text-xs">
          Tidak ditemukan potensi nota ganda dalam database.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-slate-100 text-slate-600 font-bold uppercase text-[10px]">
                <th class="pb-3">Nominal</th>
                <th class="pb-3">Tanggal Nota</th>
                <th class="pb-3">Merchant</th>
                <th class="pb-3">Klaim 1</th>
                <th class="pb-3">Klaim 2</th>
                <th class="pb-3">Pemohon</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr v-for="(rec, idx) in duplicateData.records" :key="idx" class="hover:bg-slate-50">
                <td class="py-3 font-bold font-mono text-slate-900">Rp {{ formatNumber(rec.amount) }}</td>
                <td class="py-3 text-slate-600 font-mono">{{ rec.transaction_date }}</td>
                <td class="py-3 font-medium text-slate-800">{{ rec.merchant || '-' }}</td>
                <td class="py-3"><span class="font-mono font-bold text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md">{{ rec.claim1_number }}</span></td>
                <td class="py-3"><span class="font-mono font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md">{{ rec.claim2_number }}</span></td>
                <td class="py-3 text-slate-700">{{ rec.requester_name }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '../../api/client';
import { useAuthStore } from '../../stores/auth';

const authStore = useAuthStore();
const isLoading = ref(true);
const errorMessage = ref('');
const duplicateData = ref({});
const spbuList = ref([]);
const showSpbuManager = ref(false);
const savingSpbu = ref(false);

const newSpbu = reactive({
  code: '',
  name: '',
  latitude: null,
  longitude: null,
  radius_meters: 500,
});

const canManageSpbu = computed(() => authStore.hasRole(['ADMIN', 'EDP_ADM']));
const duplicateDocs = computed(() => duplicateData.value.duplicate_documents || []);
const odometerAnomalies = computed(() => duplicateData.value.odometer_anomalies || []);
const gpsMismatches = computed(() => duplicateData.value.gps_mismatches || []);

function formatNumber(num) {
  return new Intl.NumberFormat('id-ID').format(num || 0);
}

async function fetchData() {
  isLoading.value = true;
  errorMessage.value = '';
  try {
    const [dupRes, spbuRes] = await Promise.all([
      api.get('/reports/duplicates'),
      api.get('/spbu-locations'),
    ]);
    duplicateData.value = dupRes.data.data || {};
    spbuList.value = spbuRes.data.data || [];
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat laporan deteksi fraud.';
  } finally {
    isLoading.value = false;
  }
}

async function addSpbu() {
  savingSpbu.value = true;
  errorMessage.value = '';
  try {
    await api.post('/spbu-locations', { ...newSpbu });
    newSpbu.code = '';
    newSpbu.name = '';
    newSpbu.latitude = null;
    newSpbu.longitude = null;
    await fetchData();
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal menambah titik SPBU.';
  } finally {
    savingSpbu.value = false;
  }
}

async function deleteSpbu(spbu) {
  if (!confirm(`Hapus lokasi ${spbu.name}?`)) return;
  errorMessage.value = '';
  try {
    await api.delete(`/spbu-locations/${spbu.id}`);
    await fetchData();
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal menghapus lokasi SPBU.';
  }
}

onMounted(fetchData);
</script>
