<template>
  <div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Catatan Audit Trail Visual (Immutable Events)
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Linimasa seluruh aktivitas transisi workflow, dokumen, pembayaran, dan peringatan fraud secara append-only
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-1.5">
        <button
          v-for="f in categoryFilters"
          :key="f.key"
          type="button"
          @click="selectedCategory = f.key"
          class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer border"
          :class="selectedCategory === f.key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'"
        >
          {{ f.label }}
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
        @click="fetchAuditEvents"
        class="min-h-[40px] sm:min-h-0 px-3.5 py-1.5 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs transition self-start sm:self-auto cursor-pointer"
      >
        Coba Lagi
      </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-4 sm:p-6">
      <div v-if="loading" class="p-10 text-center text-xs text-slate-600">
        Memuat audit log...
      </div>

      <div v-else-if="filteredEvents.length === 0" class="p-10 text-center text-xs text-slate-600">
        Tidak ada event audit untuk kategori ini.
      </div>

      <ol v-else class="relative border-l-2 border-slate-200 ml-3 space-y-4 text-xs">
        <li v-for="ev in filteredEvents" :key="ev.id" class="pl-5 relative">
          <span
            aria-hidden="true"
            class="absolute -left-[9px] top-2 w-4 h-4 rounded-full border-2 border-white shadow-2xs"
            :class="getEventDotClass(ev.event_type)"
          ></span>

          <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/70 space-y-2">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2 py-0.5 rounded font-mono font-bold text-[10px] border" :class="getEventBadgeClass(ev.event_type)">
                  {{ ev.event_type }}
                </span>
                <span class="font-bold text-slate-800">{{ ev.actor?.name || 'Sistem / Anonim' }}</span>
                <span class="text-[10px] text-slate-500 font-mono">IP: {{ ev.ip_address || '127.0.0.1' }}</span>
              </div>
              <span class="text-[11px] text-slate-600 font-mono whitespace-nowrap">
                {{ formatDateTime(ev.created_at) }}
              </span>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
              <span>
                Entitas: <span class="font-mono text-slate-800">{{ shortEntity(ev.entity_type) }} #{{ ev.entity_id }}</span>
                <router-link
                  v-if="shortEntity(ev.entity_type) === 'Claim' && ev.entity_id > 0"
                  :to="`/claims/${ev.entity_id}`"
                  class="ml-2 text-indigo-700 font-bold hover:underline"
                >
                  Buka Klaim →
                </router-link>
              </span>

              <button
                v-if="ev.before_data || ev.after_data"
                type="button"
                @click="expanded[ev.id] = !expanded[ev.id]"
                class="text-indigo-700 font-bold hover:underline cursor-pointer"
              >
                {{ expanded[ev.id] ? 'Tutup Diff' : 'Inspeksi Before / After' }}
              </button>
            </div>

            <div v-if="expanded[ev.id]" class="grid grid-cols-1 md:grid-cols-2 gap-2 pt-1 font-mono text-[10px]">
              <div v-if="ev.before_data" class="p-2.5 rounded-lg bg-rose-50/70 border border-rose-200 overflow-x-auto">
                <p class="font-bold text-rose-800 uppercase mb-1">Before</p>
                <pre class="whitespace-pre-wrap break-all text-rose-950">{{ JSON.stringify(ev.before_data, null, 2) }}</pre>
              </div>
              <div v-if="ev.after_data" class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200 overflow-x-auto" :class="{ 'md:col-span-2': !ev.before_data }">
                <p class="font-bold text-emerald-800 uppercase mb-1">After</p>
                <pre class="whitespace-pre-wrap break-all text-emerald-950">{{ JSON.stringify(ev.after_data, null, 2) }}</pre>
              </div>
            </div>
          </div>
        </li>
      </ol>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '../api/client';

const events = ref([]);
const loading = ref(true);
const errorMessage = ref('');
const selectedCategory = ref('ALL');
const expanded = reactive({});

const categoryFilters = [
  { key: 'ALL', label: 'Semua' },
  { key: 'WORKFLOW', label: 'Workflow' },
  { key: 'DOCUMENT', label: 'Dokumen' },
  { key: 'PAYMENT', label: 'Pembayaran' },
  { key: 'FRAUD', label: 'Fraud' },
];

const filteredEvents = computed(() => {
  if (selectedCategory.value === 'ALL') return events.value;
  return events.value.filter((ev) => {
    const t = String(ev.event_type || '');
    if (selectedCategory.value === 'WORKFLOW') return t.includes('WORKFLOW') || t.includes('CLAIM_');
    if (selectedCategory.value === 'DOCUMENT') return t.includes('DOCUMENT') || t.includes('RECEIPT');
    if (selectedCategory.value === 'PAYMENT') return t.includes('PAYMENT');
    if (selectedCategory.value === 'FRAUD') return t.includes('DUPLICATE') || t.includes('SPBU');
    return true;
  });
});

function shortEntity(type) {
  return String(type || '').split('\\').pop() || type;
}

function getEventDotClass(type) {
  const t = String(type || '');
  if (t.includes('DUPLICATE') || t.includes('REJECT') || t.includes('DELETED')) return 'bg-rose-500';
  if (t.includes('PAYMENT') || t.includes('APPROVE')) return 'bg-emerald-500';
  if (t.includes('REVISION')) return 'bg-amber-500';
  return 'bg-indigo-600';
}

function getEventBadgeClass(type) {
  const t = String(type || '');
  if (t.includes('DUPLICATE') || t.includes('REJECT') || t.includes('DELETED')) return 'bg-rose-50 text-rose-800 border-rose-200';
  if (t.includes('PAYMENT') || t.includes('APPROVE')) return 'bg-emerald-50 text-emerald-800 border-emerald-200';
  if (t.includes('REVISION')) return 'bg-amber-50 text-amber-900 border-amber-200';
  return 'bg-indigo-50 text-indigo-800 border-indigo-200';
}

async function fetchAuditEvents() {
  loading.value = true;
  errorMessage.value = '';
  try {
    const res = await api.get('/audit-events');
    events.value = res.data.data || [];
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Gagal memuat catatan audit. Periksa koneksi lalu coba lagi.';
  } finally {
    loading.value = false;
  }
}

function formatDateTime(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
  });
}

onMounted(fetchAuditEvents);
</script>
