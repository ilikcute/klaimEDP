<template>
  <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-xs space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="text-sm font-bold text-slate-800 tracking-wide uppercase flex items-center gap-2">
        <svg aria-hidden="true" class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
        </svg>
        <span>Pelacakan Klaim &amp; Audit Trail</span>
      </h2>
      <span class="text-[11px] text-slate-600 font-medium">
        Klik tahap untuk inspeksi detail
      </span>
    </div>

    <!-- Interactive E-Commerce Style Milestone Track -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
      <button
        v-for="(step, idx) in mainSteps"
        :key="step.key"
        type="button"
        @click="toggleStepFilter(step.key)"
        :aria-pressed="selectedStep === step.key"
        class="p-2.5 rounded-xl border text-left transition cursor-pointer flex items-center gap-2.5"
        :class="getStepCardClass(step.key)"
      >
        <div
          class="w-6 h-6 rounded-full flex items-center justify-center font-bold text-[11px] shrink-0"
          :class="getStepCircleClass(step.key)"
        >
          <svg aria-hidden="true" v-if="isStepPassed(step.key)" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
          </svg>
          <span v-else>{{ idx + 1 }}</span>
        </div>
        <div class="min-w-0">
          <p class="text-[11px] font-bold truncate">{{ step.label }}</p>
          <p class="text-[10px] opacity-80 truncate">
            {{ stepTimestamp(step.key) || (isStepActive(step.key) ? 'Sedang proses' : 'Menunggu') }}
          </p>
        </div>
      </button>
    </div>

    <!-- Selected Stage Filter Pill -->
    <div v-if="selectedStep" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-indigo-50 border border-indigo-200 text-xs text-indigo-900">
      <span>Menampilkan aktivitas untuk tahap: <strong>{{ getStepLabel(selectedStep) }}</strong></span>
      <button type="button" @click="selectedStep = null" class="font-bold text-indigo-700 hover:underline cursor-pointer">
        Tampilkan Semua
      </button>
    </div>

    <!-- Activity Feed Filter Tabs -->
    <div class="border-t border-slate-100 pt-4 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">
          Linimasa Aktivitas ({{ filteredEntries.length }})
        </h3>
        <div class="inline-flex rounded-xl bg-slate-100 p-0.5 text-[11px] font-bold">
          <button
            v-for="tab in filterTabs"
            :key="tab.key"
            type="button"
            @click="activeFilter = tab.key"
            class="px-2.5 py-1 rounded-lg transition cursor-pointer"
            :class="activeFilter === tab.key ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-600 hover:text-slate-800'"
          >
            {{ tab.label }}
          </button>
        </div>
      </div>

      <div v-if="filteredEntries.length === 0" class="text-xs text-slate-600 italic py-3 text-center">
        Belum ada catatan aktivitas untuk filter ini.
      </div>

      <!-- Visual Vertical Parcel-Tracking Rail -->
      <ol v-else class="relative border-l-2 border-slate-200 ml-3 space-y-4">
        <li
          v-for="(entry, i) in filteredEntries"
          :key="entry.uid"
          class="pl-5 relative"
        >
          <!-- Status Node Dot -->
          <span
            aria-hidden="true"
            class="absolute -left-[9px] top-1.5 w-4 h-4 rounded-full border-2 border-white shadow-2xs"
            :class="entry.dotClass"
          ></span>

          <div class="p-3 rounded-xl border text-xs space-y-1.5" :class="i === 0 && !selectedStep ? 'bg-indigo-50/40 border-indigo-200' : 'bg-slate-50/70 border-slate-200/70'">
            <div class="flex flex-wrap items-center justify-between gap-1.5">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-bold text-slate-900">{{ entry.title }}</span>
                <span
                  v-if="entry.fromState || entry.toState"
                  class="px-1.5 py-0.5 rounded bg-white border border-slate-200 font-mono text-[10px] text-slate-700"
                >
                  {{ entry.fromState ? `${entry.fromState} → ` : '' }}{{ entry.toState }}
                </span>
              </div>
              <div class="flex items-center gap-1.5 text-[10px] text-slate-600 font-mono">
                <span v-if="entry.elapsed" class="px-1.5 py-0.5 rounded bg-slate-200/70 text-slate-700 font-semibold">
                  +{{ entry.elapsed }}
                </span>
                <span>{{ formatDateTime(entry.createdAt) }}</span>
              </div>
            </div>

            <p class="text-[11px] text-slate-600">
              Oleh <strong class="text-slate-800">{{ entry.actorName }}</strong>
              <span v-if="entry.ipAddress" class="text-[10px] text-slate-500 font-mono ml-1.5">({{ entry.ipAddress }})</span>
            </p>

            <div v-if="entry.reason" class="text-rose-700 font-semibold bg-rose-50 border border-rose-200 px-2.5 py-1 rounded-lg text-[11px]">
              Alasan: {{ entry.reason }}
            </div>

            <p v-if="entry.notes" class="text-slate-700 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200/70 italic text-[11px]">
              "{{ entry.notes }}"
            </p>

            <!-- Expandable Audit Diff -->
            <div v-if="entry.diffRows && entry.diffRows.length > 0" class="pt-1">
              <button
                type="button"
                @click="toggleExpand(entry.uid)"
                class="text-[11px] font-bold text-indigo-700 hover:underline cursor-pointer"
              >
                {{ expandedIds[entry.uid] ? 'Sembunyikan Detail Perubahan' : `Lihat Perubahan (${entry.diffRows.length} field)` }}
              </button>
              <div v-if="expandedIds[entry.uid]" class="mt-2 rounded-lg bg-white border border-slate-200 divide-y divide-slate-100 font-mono text-[10px]">
                <div v-for="row in entry.diffRows" :key="row.field" class="px-2.5 py-1.5 flex flex-wrap items-center justify-between gap-2">
                  <span class="font-bold text-slate-700">{{ row.field }}</span>
                  <span class="text-slate-600 break-all">
                    <span v-if="row.before !== null" class="line-through text-rose-600 mr-1.5">{{ row.before }}</span>
                    <span class="text-emerald-700 font-semibold">{{ row.after }}</span>
                  </span>
                </div>
              </div>
            </div>
          </div>
        </li>
      </ol>
    </div>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';

const props = defineProps({
  currentState: {
    type: String,
    required: true,
  },
  histories: {
    type: Array,
    default: () => [],
  },
  auditEvents: {
    type: Array,
    default: () => [],
  },
});

const activeFilter = ref('ALL');
const selectedStep = ref(null);
const expandedIds = reactive({});

const filterTabs = [
  { key: 'ALL', label: 'Semua' },
  { key: 'WORKFLOW', label: 'Workflow' },
  { key: 'AUDIT', label: 'Dokumen & Audit' },
];

const mainSteps = [
  { key: 'SUBMITTED', label: 'Diajukan' },
  { key: 'EDP_REVIEW', label: 'Review Adm' },
  { key: 'SUPERVISOR_VERIFICATION', label: 'Verif SPV' },
  { key: 'MANAGER_VERIFICATION', label: 'Verif Manager' },
  { key: 'FINANCE_VERIFICATION', label: 'Verif Finance' },
  { key: 'MANAGEMENT_APPROVAL', label: 'Approval DBM/BM' },
  { key: 'PAYMENT_PROCESS', label: 'Pembayaran' },
  { key: 'PAID', label: 'Selesai' },
];

const stateHierarchy = {
  DRAFT: 0,
  SUBMITTED: 1,
  EDP_REVIEW: 2,
  SUPERVISOR_VERIFICATION: 3,
  MANAGER_VERIFICATION: 4,
  FINANCE_VERIFICATION: 5,
  MANAGEMENT_APPROVAL: 6,
  APPROVED: 6.5,
  PAYMENT_PROCESS: 7,
  PAID: 8,
  NEED_REVISION: 1,
  REJECTED: -1,
  CANCELLED: -1,
};

function getCurrentWeight() {
  return stateHierarchy[props.currentState] ?? 0;
}

function isStepPassed(stepKey) {
  return getCurrentWeight() > (stateHierarchy[stepKey] ?? 0);
}

function isStepActive(stepKey) {
  if (props.currentState === stepKey) return true;
  return props.currentState === 'APPROVED' && stepKey === 'MANAGEMENT_APPROVAL';
}

function getStepLabel(stepKey) {
  return mainSteps.find((s) => s.key === stepKey)?.label || stepKey;
}

function stepTimestamp(stepKey) {
  const match = (props.histories || []).find((h) => h.to_state === stepKey || h.from_state === stepKey);
  if (!match?.created_at) return '';
  return new Date(match.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
}

function toggleStepFilter(stepKey) {
  selectedStep.value = selectedStep.value === stepKey ? null : stepKey;
}

function toggleExpand(uid) {
  expandedIds[uid] = !expandedIds[uid];
}

function getStepCircleClass(stepKey) {
  if (isStepActive(stepKey)) return 'bg-indigo-600 text-white ring-2 ring-indigo-200';
  if (isStepPassed(stepKey)) return 'bg-emerald-500 text-white';
  return 'bg-slate-200 text-slate-600';
}

function getStepCardClass(stepKey) {
  if (selectedStep.value === stepKey) return 'bg-indigo-50 border-indigo-400 text-indigo-950 ring-1 ring-indigo-300';
  if (isStepActive(stepKey)) return 'bg-indigo-50/60 border-indigo-200 text-indigo-900';
  if (isStepPassed(stepKey)) return 'bg-emerald-50/40 border-emerald-200 text-slate-800';
  return 'bg-slate-50 border-slate-200/80 text-slate-600 hover:bg-slate-100';
}

function formatActionTitle(action) {
  const labels = {
    SUBMIT: 'Pengajuan Klaim',
    RESUBMIT: 'Pengajuan Ulang Revisi',
    START_REVIEW: 'Mulai Ditinjau EDP Adm',
    FORWARD: 'Diteruskan ke Supervisor',
    VERIFY: 'Verifikasi Berhasil',
    APPROVE: 'Persetujuan Manajemen',
    REQUEST_REVISION: 'Permintaan Revisi',
    REJECT: 'Klaim Ditolak',
    PROCESS_PAYMENT: 'Pembayaran Diproses',
    COMPLETE_PAYMENT: 'Pembayaran Selesai (Paid)',
    CANCEL: 'Klaim Dibatalkan',
    CLAIM_CREATED: 'Draft Klaim Dibuat',
    CLAIM_UPDATED: 'Data Klaim Diperbarui',
    DOCUMENT_UPLOADED: 'Lampiran Foto/Dokumen Diunggah',
    DOCUMENT_DELETED: 'Lampiran Dihapus',
    DUPLICATE_DOCUMENT_DETECTED: 'Peringatan Duplikat Foto Terdeteksi',
    RECEIPT_CREATED: 'Nota Transaksi Ditambahkan',
    RECEIPT_UPDATED: 'Nota Transaksi Diubah',
    RECEIPT_DELETED: 'Nota Transaksi Dihapus',
    PAYMENT_COMPLETED: 'Pencairan Dana Tercatat',
  };
  return labels[action] || action;
}

function getDotClass(code, kind) {
  if (['REJECT', 'CANCEL', 'DUPLICATE_DOCUMENT_DETECTED'].includes(code)) return 'bg-rose-500';
  if (['REQUEST_REVISION'].includes(code)) return 'bg-amber-500';
  if (['COMPLETE_PAYMENT', 'APPROVE', 'PAYMENT_COMPLETED'].includes(code)) return 'bg-emerald-500';
  if (kind === 'AUDIT') return 'bg-slate-400';
  return 'bg-indigo-600';
}

function buildDiffRows(beforeData, afterData) {
  if (!afterData || typeof afterData !== 'object') return [];
  const skip = new Set(['updated_at', 'created_at', 'deleted_at']);
  const keys = Object.keys(afterData).filter((k) => !skip.has(k));
  const rows = [];
  for (const key of keys) {
    const afterVal = afterData[key];
    const beforeVal = beforeData && typeof beforeData === 'object' ? beforeData[key] : undefined;
    if (beforeVal !== undefined && JSON.stringify(beforeVal) === JSON.stringify(afterVal)) continue;
    rows.push({
      field: key,
      before: beforeVal === undefined || beforeVal === null ? null : (typeof beforeVal === 'object' ? JSON.stringify(beforeVal) : String(beforeVal)),
      after: afterVal === null || afterVal === undefined ? '-' : (typeof afterVal === 'object' ? JSON.stringify(afterVal) : String(afterVal)),
    });
  }
  return rows.slice(0, 8);
}

function formatElapsed(prevDate, currDate) {
  const diffMin = Math.round((new Date(currDate) - new Date(prevDate)) / 60000);
  if (!Number.isFinite(diffMin) || diffMin < 1) return '';
  if (diffMin < 60) return `${diffMin} mnt`;
  const hrs = Math.floor(diffMin / 60);
  const mins = diffMin % 60;
  if (hrs < 24) return mins > 0 ? `${hrs} jam ${mins} mnt` : `${hrs} jam`;
  const days = Math.floor(hrs / 24);
  return `${days} hr ${hrs % 24} jam`;
}

const timelineEntries = computed(() => {
  const workflowRows = (props.histories || []).map((h, idx) => ({
    uid: `wf-${h.id || idx}`,
    kind: 'WORKFLOW',
    code: h.action,
    title: formatActionTitle(h.action),
    fromState: h.from_state || null,
    toState: h.to_state || null,
    actorName: h.actor?.name || 'Sistem',
    reason: h.reason || '',
    notes: h.notes || '',
    ipAddress: null,
    createdAt: h.created_at,
    dotClass: getDotClass(h.action, 'WORKFLOW'),
    diffRows: [],
  }));

  const auditRows = (props.auditEvents || [])
    .filter((ev) => !String(ev.event_type || '').startsWith('WORKFLOW_'))
    .map((ev) => ({
      uid: `aud-${ev.id}`,
      kind: 'AUDIT',
      code: ev.event_type,
      title: formatActionTitle(ev.event_type),
      fromState: null,
      toState: null,
      actorName: ev.actor?.name || 'Sistem',
      reason: '',
      notes: '',
      ipAddress: ev.ip_address || null,
      createdAt: ev.created_at,
      dotClass: getDotClass(ev.event_type, 'AUDIT'),
      diffRows: buildDiffRows(ev.before_data, ev.after_data),
    }));

  const combined = [...workflowRows, ...auditRows].sort(
    (a, b) => new Date(a.createdAt || 0) - new Date(b.createdAt || 0)
  );

  // Annotate elapsed time since previous event, then display newest-first
  for (let i = 1; i < combined.length; i++) {
    combined[i].elapsed = formatElapsed(combined[i - 1].createdAt, combined[i].createdAt);
  }

  return combined.reverse();
});

const filteredEntries = computed(() => {
  return timelineEntries.value.filter((entry) => {
    if (activeFilter.value !== 'ALL' && entry.kind !== activeFilter.value) return false;
    if (selectedStep.value) {
      return entry.toState === selectedStep.value || entry.fromState === selectedStep.value;
    }
    return true;
  });
});

function formatDateTime(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}
</script>
