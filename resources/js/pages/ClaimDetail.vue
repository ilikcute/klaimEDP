<template>
  <div v-if="loading" class="py-20 text-center text-slate-600">
    <div class="inline-flex items-center gap-2 font-medium text-sm">
      <svg aria-hidden="true" class="animate-spin h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
      </svg>
      Memuat detail klaim...
    </div>
  </div>

  <div v-else-if="loadError" role="alert" class="py-12 px-4 max-w-md mx-auto text-center space-y-3">
    <p class="text-sm font-bold text-rose-700">{{ loadError }}</p>
    <div class="flex items-center justify-center gap-2">
      <router-link to="/claims" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition">
        ← Daftar Klaim
      </router-link>
      <button type="button" @click="fetchClaim" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition cursor-pointer">
        Coba Lagi
      </button>
    </div>
  </div>

  <div v-else-if="!claim" class="py-20 text-center text-slate-600 text-sm">
    Klaim tidak ditemukan.
  </div>

  <div v-else class="space-y-6" :class="{ 'pb-20 sm:pb-0': allowedActions.length > 0 }">
    <div
      v-if="actionError"
      role="alert"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3"
    >
      <span>{{ actionError }}</span>
      <button type="button" @click="actionError = ''" aria-label="Tutup pesan error" class="p-1 text-rose-700 hover:text-rose-900 font-bold cursor-pointer">✕</button>
    </div>
    <!-- Top Action & Navigation Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <router-link to="/claims" class="text-xs font-bold text-slate-600 hover:text-slate-800 transition flex items-center gap-1 mb-1">
          ← Kembali ke Daftar Klaim
        </router-link>
        <div class="flex items-center gap-3 flex-wrap">
          <h1 class="text-xl md:text-2xl font-black text-slate-900 font-mono tracking-tight">
            {{ claim.claim_number }}
          </h1>
          <StatusBadge :status="claim.current_state" />
          <SlaBadge v-if="activeSla" :status="activeSla.status" />
        </div>
      </div>

      <!-- Action Panel Buttons -->
      <div class="flex items-center gap-2 flex-wrap">
        <!-- Print / Cetak Form Rekap Button -->
        <router-link
          :to="`/claims/${claim.id}/print`"
          target="_blank"
          class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold border border-slate-200 transition flex items-center gap-1.5 shadow-2xs hover:border-slate-300"
          title="Buka Lembar Rekap Biaya Operasional Kendaraan & Lampiran Struk"
        >
          <svg aria-hidden="true" class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
          </svg>
          Cetak Form Rekap & Nota
        </router-link>

        <!-- Submit Button for Requester -->
        <button
          type="button"
          v-if="allowedActions.includes('SUBMIT') || allowedActions.includes('RESUBMIT')"
          @click="openActionModal(allowedActions.includes('RESUBMIT') ? 'RESUBMIT' : 'SUBMIT')"
          class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/20 transition flex items-center gap-1.5"
        >
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
          </svg>
          {{ allowedActions.includes('RESUBMIT') ? 'Ajukan Ulang Revisi' : 'Ajukan Klaim (Submit)' }}
        </button>

        <!-- Start Review for EDP Adm -->
        <button
          type="button"
          v-if="allowedActions.includes('START_REVIEW')"
          @click="openActionModal('START_REVIEW')"
          class="px-4 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl text-xs font-bold border border-indigo-200 transition flex items-center gap-1.5 shadow-2xs"
        >
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
          </svg>
          Mulai Review Adm EDP
        </button>

        <!-- Forward for EDP Adm to SPV -->
        <button
          type="button"
          v-if="allowedActions.includes('FORWARD')"
          @click="openActionModal('FORWARD')"
          class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/20 transition flex items-center gap-1.5"
        >
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7l5 5m0 0l-5 5m5-5H6" />
          </svg>
          Teruskan ke SPV →
        </button>

        <!-- Verify for SPV, Manager, Finance -->
        <button
          type="button"
          v-if="allowedActions.includes('VERIFY')"
          @click="openActionModal('VERIFY')"
          class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md shadow-indigo-600/20 transition flex items-center gap-1.5"
        >
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
          </svg>
          Verifikasi Klaim
        </button>

        <!-- Approve for DBM / BM -->
        <button
          type="button"
          v-if="allowedActions.includes('APPROVE')"
          @click="openActionModal('APPROVE')"
          class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-lg shadow-emerald-600/20 transition flex items-center gap-1.5"
        >
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          Setujui (Approval DBM/BM)
        </button>

        <!-- Process Payment for Finance -->
        <button
          type="button"
          v-if="allowedActions.includes('PROCESS_PAYMENT') || allowedActions.includes('COMPLETE_PAYMENT')"
          @click="showPaymentModal = true"
          class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-1.5"
        >
          <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
          </svg>
          Proses Pembayaran
        </button>

        <!-- Request Revision -->
        <button
          type="button"
          v-if="allowedActions.includes('REQUEST_REVISION')"
          @click="openActionModal('REQUEST_REVISION')"
          class="px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 rounded-xl text-xs font-bold transition border border-amber-200"
        >
          Minta Revisi
        </button>

        <!-- Reject -->
        <button
          type="button"
          v-if="allowedActions.includes('REJECT')"
          @click="openActionModal('REJECT')"
          class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-xl text-xs font-bold transition border border-rose-200"
        >
          Tolak
        </button>

        <!-- Cancel -->
        <button
          type="button"
          v-if="allowedActions.includes('CANCEL')"
          @click="openActionModal('CANCEL')"
          class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition border border-slate-300"
        >
          Batalkan Klaim
        </button>
      </div>
    </div>

    <!-- Alert if need revision -->
    <div v-if="claim.current_state === 'NEED_REVISION'" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-3">
      <svg aria-hidden="true" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
      </svg>
      <div>
        <p class="font-bold">Klaim memerlukan perbaikan / revisi dari Anda.</p>
        <p class="mt-0.5 text-amber-800">
          Silakan lengkapi atau perbaiki data nota/dokumen di bawah ini, lalu klik tombol <strong>"Ajukan Ulang Revisi"</strong>.
        </p>
      </div>
    </div>

    <!-- Workflow Status & Actor Guidance Banner -->
    <div
      v-if="!['PAID', 'REJECTED', 'CANCELLED', 'DRAFT'].includes(claim.current_state)"
      class="p-4 rounded-2xl border text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs"
      :class="allowedActions.length > 0 ? 'bg-indigo-50/80 border-indigo-200 text-indigo-950' : 'bg-slate-50 border-slate-200 text-slate-700'"
    >
      <div class="flex items-start sm:items-center gap-3">
        <div
          aria-hidden="true"
          class="w-8 h-8 rounded-xl flex items-center justify-center font-bold text-xs shrink-0"
          :class="allowedActions.length > 0 ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-200 text-slate-600'"
        >
          <svg v-if="allowedActions.length > 0" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
        </div>
        <div>
          <p class="font-bold">
            <span v-if="allowedActions.length > 0">Tindakan Menunggu Keputusan Anda:</span>
            <span v-else>Status Antrean Workflow:</span>
            <span class="text-indigo-600 ml-1 font-extrabold">{{ getWorkflowStageTitle(claim.current_state) }}</span>
          </p>
          <p class="text-[11px] text-slate-500 mt-0.5">
            <span v-if="allowedActions.length > 0">
              Anda login sebagai <strong>{{ authStore.primaryRole }}</strong> dan memiliki hak akses untuk memproses klaim ini. Silakan gunakan tombol tindakan di sudut kanan atas (<strong>Teruskan ke SPV</strong>, <strong>Minta Revisi</strong>, dll).
            </span>
            <span v-else>
              Klaim ini sedang ditinjau oleh <strong>{{ getExpectedActorRole(claim.current_state) }}</strong>. Sebagai <strong>{{ authStore.primaryRole }}</strong> (Pemohon), Anda tidak dapat memverifikasi klaim Anda sendiri. Silakan masuk menggunakan akun <strong>{{ getExpectedActorRole(claim.current_state) }}</strong> untuk memproses tahap ini.
            </span>
          </p>
        </div>
      </div>

      <div v-if="allowedActions.length === 0" class="shrink-0 text-right">
        <span class="text-[11px] font-bold px-3 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 inline-block shadow-2xs">
          Menunggu: {{ getExpectedActorRole(claim.current_state) }}
        </span>
      </div>
    </div>

    <!-- Fraud Detection & GPS Cross-Check Panel -->
    <div
      v-if="fraudAnalysis && (fraudAnalysis.alerts?.length > 0 || fraudAnalysis.gps_checks?.length > 0)"
      class="bg-white rounded-2xl p-4 sm:p-5 border shadow-xs space-y-3"
      :class="fraudAnalysis.risk_level === 'HIGH' ? 'border-rose-300 bg-rose-50/30' : fraudAnalysis.risk_level === 'MEDIUM' ? 'border-amber-300 bg-amber-50/30' : 'border-emerald-200'"
    >
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
            Deteksi Fraud &amp; Validasi GPS
          </h2>
          <p class="text-[11px] text-slate-600">
            Pengecekan otomatis duplikat foto/nota, anomali odometer BBM, dan radius SPBU terdaftar.
          </p>
        </div>
        <span
          class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wide border"
          :class="{
            'bg-rose-100 text-rose-800 border-rose-300': fraudAnalysis.risk_level === 'HIGH',
            'bg-amber-100 text-amber-900 border-amber-300': fraudAnalysis.risk_level === 'MEDIUM',
            'bg-sky-50 text-sky-800 border-sky-200': fraudAnalysis.risk_level === 'LOW',
            'bg-emerald-50 text-emerald-800 border-emerald-200': fraudAnalysis.risk_level === 'NONE',
          }"
        >
          {{ fraudAnalysis.risk_level === 'NONE' ? 'Terverifikasi Aman' : `Risiko ${fraudAnalysis.risk_level} (Skor ${fraudAnalysis.score})` }}
        </span>
      </div>

      <div v-if="fraudAnalysis.alerts?.length > 0" class="space-y-2">
        <div
          v-for="(alert, idx) in fraudAnalysis.alerts"
          :key="idx"
          class="p-3 rounded-xl border text-xs flex items-start justify-between gap-3"
          :class="alert.severity === 'HIGH' ? 'bg-rose-50 border-rose-200 text-rose-900' : alert.severity === 'MEDIUM' ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-slate-50 border-slate-200 text-slate-700'"
        >
          <div>
            <p class="font-bold">{{ alert.title }}</p>
            <p class="text-[11px] mt-0.5 opacity-90">{{ alert.detail }}</p>
          </div>
          <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold shrink-0 bg-white/80 border border-current/20">
            {{ alert.severity }}
          </span>
        </div>
      </div>

      <div v-if="fraudAnalysis.gps_checks?.length > 0" class="pt-2 border-t border-slate-200/70 space-y-1.5">
        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Cross-Check GPS SPBU</p>
        <div
          v-for="gps in fraudAnalysis.gps_checks"
          :key="gps.document_id"
          class="flex flex-wrap items-center justify-between gap-2 text-[11px] p-2 rounded-lg bg-slate-50 border border-slate-200/70"
        >
          <span class="font-medium text-slate-700 truncate">
            {{ gps.filename }} —
            <span v-if="gps.spbu_available" class="font-mono">
              {{ gps.nearest_spbu }} ({{ gps.distance_meters >= 1000 ? (gps.distance_meters / 1000).toFixed(2) + ' km' : Math.round(gps.distance_meters) + ' m' }})
            </span>
            <span v-else class="text-slate-500">Belum ada SPBU terdaftar</span>
          </span>
          <span
            v-if="gps.spbu_available"
            class="px-2 py-0.5 rounded-full text-[10px] font-bold"
            :class="gps.within_radius ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
          >
            {{ gps.within_radius ? 'Dalam Radius SPBU' : 'Di Luar Radius' }}
          </span>
        </div>
      </div>
    </div>

    <!-- Main Grid: Left 2 Cols (Details, Receipts, Documents), Right 1 Col (Timeline, Payment, Details) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <!-- Left Column -->
      <div class="lg:col-span-2 space-y-6">
        <!-- Overview Card -->
        <div class="bg-white rounded-3xl p-4 sm:p-6 border border-slate-200/80 shadow-xs">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-4">Informasi Klaim</h2>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div>
              <p class="text-slate-600">Pemohon (Requester)</p>
              <p class="font-bold text-slate-800 mt-0.5">{{ claim.requester?.name }}</p>
              <p class="text-[10px] text-slate-500">{{ claim.requester?.email }}</p>
            </div>
            <div>
              <p class="text-slate-600">Kategori</p>
              <p class="font-bold text-slate-800 mt-0.5">{{ claim.claim_type }}</p>
            </div>
            <div>
              <p class="text-slate-600">Tanggal Pengajuan</p>
              <p class="font-bold text-slate-800 mt-0.5">{{ formatDate(claim.claim_date) }}</p>
            </div>
            <div>
              <p class="text-slate-600">Total Nilai Klaim</p>
              <p class="text-base font-black text-indigo-600 mt-0.5">Rp {{ formatNumber(claim.total_amount) }}</p>
            </div>
          </div>

          <div class="mt-4 pt-4 border-t border-slate-100 text-xs">
            <p class="text-slate-600 font-medium">Keperluan / Keterangan:</p>
            <p class="font-semibold text-slate-700 mt-0.5">{{ claim.description || '-' }}</p>
          </div>
        </div>

        <!-- BBM Details Card if BBM -->
        <div v-if="claim.claim_type === 'BBM' && claim.bbm_detail" class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">
              Analisa Konsumsi Bahan Bakar (BBM)
            </h2>
            <span
              class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
              :class="claim.bbm_detail.compliance_status === 'COMPLIANT' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200'"
            >
              {{ claim.bbm_detail.compliance_status === 'COMPLIANT' ? '✓ Sesuai Standar (Compliant)' : 'Di Bawah Standar (Below)' }}
            </span>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
            <div>
              <p class="text-slate-600">Kendaraan</p>
              <p class="font-bold text-slate-800 mt-0.5">{{ claim.bbm_detail.vehicle?.name }}</p>
              <p class="text-[10px] text-slate-500">{{ claim.bbm_detail.vehicle?.plate_number }}</p>
            </div>
            <div>
              <p class="text-slate-600">Jarak Tempuh (KM)</p>
              <p class="font-bold text-slate-800 mt-0.5 font-mono">{{ claim.bbm_detail.distance_km }} KM</p>
              <p v-if="claim.bbm_detail.last_odometer_km != null && claim.bbm_detail.current_odometer_km != null" class="text-[10px] text-indigo-600 font-mono mt-0.5">
                (Spedo: {{ claim.bbm_detail.last_odometer_km }} → {{ claim.bbm_detail.current_odometer_km }})
              </p>
            </div>
            <div>
              <p class="text-slate-600">Bensin Sesuai Nota</p>
              <p class="font-bold text-slate-800 mt-0.5 font-mono">{{ claim.bbm_detail.fuel_liter }} Liter</p>
            </div>
            <div>
              <p class="text-slate-600">Rasio Aktual vs Standar</p>
              <p class="font-black text-indigo-700 mt-0.5 font-mono text-sm">
                {{ claim.bbm_detail.actual_km_per_liter }} <span class="text-[10px] text-slate-500 font-normal">/ {{ claim.bbm_detail.standard_km_per_liter }} KM/L</span>
              </p>
            </div>
          </div>
        </div>

        <!-- Health Details Card if HEALTH -->
        <div v-if="claim.claim_type === 'HEALTH' && claim.health_detail" class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-4">
            Plafon Kesehatan Tahunan
          </h2>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 text-xs">
            <div>
              <p class="text-slate-600">Tahun Klaim</p>
              <p class="font-bold text-slate-800 mt-0.5">{{ claim.health_detail.claim_year }}</p>
            </div>
            <div>
              <p class="text-slate-600">Limit Plafon Snapshot</p>
              <p class="font-bold text-slate-800 mt-0.5">Rp {{ formatNumber(claim.health_detail.policy_limit_snapshot) }}</p>
            </div>
            <div>
              <p class="text-slate-600">Klaim Ini</p>
              <p class="font-bold text-indigo-600 mt-0.5">Rp {{ formatNumber(claim.total_amount) }}</p>
            </div>
          </div>
        </div>

        <!-- Receipts Section -->
        <div class="bg-white rounded-3xl p-4 sm:p-6 border border-slate-200/80 shadow-xs space-y-4">
          <div class="flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
              Daftar Nota Transaksi ({{ claim.receipts?.length || 0 }})
            </h2>
            <button
              type="button"
              v-if="isEditable"
              @click="showAddReceipt = true"
              class="text-xs font-bold text-indigo-600 hover:text-indigo-700"
            >
              + Tambah Nota
            </button>
          </div>

          <!-- Add Receipt Inline Form -->
          <div v-if="showAddReceipt" class="p-4 rounded-2xl bg-indigo-50/50 border border-indigo-100 space-y-3">
            <p class="text-xs font-bold text-indigo-900">Tambah Nota Baru</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div>
                <label for="new-receipt-merchant" class="sr-only">Nama Merchant</label>
                <input id="new-receipt-merchant" v-model="newReceipt.merchant" placeholder="Nama Merchant *" class="w-full text-xs p-2 rounded-xl border bg-white" />
              </div>
              <div>
                <label for="new-receipt-amount" class="sr-only">Nominal Rupiah</label>
                <input id="new-receipt-amount" v-model.number="newReceipt.amount" type="number" placeholder="Nominal Rp *" class="w-full text-xs p-2 rounded-xl border bg-white font-mono" />
              </div>
              <div>
                <label for="new-receipt-date" class="sr-only">Tanggal Transaksi</label>
                <input id="new-receipt-date" v-model="newReceipt.transaction_date" type="date" class="w-full text-xs p-2 rounded-xl border bg-white" />
              </div>
            </div>
            <div class="flex justify-end gap-2">
              <button type="button" @click="showAddReceipt = false" class="min-h-[44px] sm:min-h-0 px-3.5 py-2 sm:py-1 text-xs font-semibold text-slate-600 rounded-xl hover:bg-white cursor-pointer">Batal</button>
              <button type="button" @click="saveNewReceipt" class="min-h-[44px] sm:min-h-0 px-4 py-2 sm:py-1.5 bg-indigo-600 text-white rounded-xl text-xs font-bold cursor-pointer">Simpan Nota</button>
            </div>
          </div>

          <div class="divide-y divide-slate-100">
            <div
              v-for="(r, idx) in claim.receipts"
              :key="r.id"
              class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3 text-xs"
            >
              <div>
                <p class="font-bold text-slate-800">{{ r.merchant }}</p>
                <p class="text-slate-600 text-[11px]">
                  {{ formatDate(r.transaction_date) }} • No: {{ r.receipt_number || '-' }}
                </p>
                <p v-if="r.description" class="text-slate-600 text-[11px] italic mt-0.5">{{ r.description }}</p>
              </div>

              <div class="flex items-center justify-between sm:justify-end gap-3">
                <span class="font-extrabold text-slate-900 font-mono">Rp {{ formatNumber(r.amount) }}</span>
                <button
                  type="button"
                  v-if="isEditable"
                  @click="deleteReceipt(r.id)"
                  :aria-label="'Hapus nota ' + r.merchant"
                  class="min-h-[44px] min-w-[44px] sm:min-h-0 sm:min-w-0 inline-flex items-center justify-center rounded-xl text-rose-600 hover:text-rose-800 hover:bg-rose-50 p-1 text-xs font-bold cursor-pointer"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>

          <div class="pt-3 border-t border-slate-100 flex justify-between items-center text-xs font-bold">
            <span class="text-slate-600 uppercase tracking-wider">Total Terverifikasi</span>
            <span class="text-base text-indigo-700 font-extrabold">Rp {{ formatNumber(claim.total_amount) }}</span>
          </div>
        </div>

        <!-- Documents Section -->
        <div class="bg-white rounded-3xl p-4 sm:p-6 border border-slate-200/80 shadow-xs space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-900">
              Lampiran Bukti Dokumen & Nota ({{ claim.documents?.length || 0 }})
            </h2>
            <label
              v-if="isEditable"
              class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 sm:px-1 py-2 sm:py-0 rounded-xl bg-indigo-50 sm:bg-transparent text-xs font-bold text-indigo-600 hover:text-indigo-700 cursor-pointer focus-within:ring-2 focus-within:ring-indigo-500"
            >
              + Unggah Dokumen
              <input type="file" @change="uploadDocument" class="sr-only" />
            </label>
          </div>

          <div v-if="!claim.documents || claim.documents.length === 0" class="p-6 text-center text-xs text-slate-600 border border-dashed rounded-2xl">
            Belum ada berkas foto/nota yang diunggah.
          </div>

          <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div
              v-for="doc in claim.documents"
              :key="doc.id"
              class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs"
            >
              <div class="min-w-0">
                <p class="font-bold text-slate-800 truncate">{{ doc.original_filename }}</p>
                <p class="text-[10px] text-slate-600 mt-0.5">
                  {{ (doc.file_size / 1024).toFixed(0) }} KB • {{ doc.document_type }}
                </p>
                <p v-if="doc.latitude && doc.longitude" class="text-[10px] text-emerald-700 font-mono mt-1 flex flex-wrap items-center gap-1 font-bold">
                  <span>GPS: {{ Number(doc.latitude).toFixed(6) }}, {{ Number(doc.longitude).toFixed(6) }}</span>
                  <a
                    :href="'https://www.google.com/maps?q=' + doc.latitude + ',' + doc.longitude"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-indigo-600 hover:underline font-semibold ml-1"
                    title="Buka titik koordinat di Google Maps"
                  >
                    (Cek Lokasi SPBU ↗)
                  </a>
                </p>
              </div>

              <div class="flex items-center gap-2 shrink-0">
                <button
                  type="button"
                  @click="downloadDoc(doc)"
                  :aria-label="'Unduh ' + doc.original_filename"
                  class="min-h-[44px] sm:min-h-0 flex-1 sm:flex-none px-3.5 sm:px-2.5 py-2 sm:py-1 bg-white hover:bg-slate-100 rounded-xl sm:rounded-lg border text-xs sm:text-[11px] font-bold text-slate-700 transition cursor-pointer inline-flex items-center justify-center"
                >
                  Unduh
                </button>
                <button
                  type="button"
                  v-if="isEditable"
                  @click="deleteDocument(doc.id)"
                  :aria-label="'Hapus dokumen ' + doc.original_filename"
                  class="min-h-[44px] min-w-[44px] sm:min-h-0 sm:min-w-0 inline-flex items-center justify-center rounded-xl hover:bg-rose-50 text-rose-600 hover:text-rose-800 text-xs font-bold p-1 cursor-pointer"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Timeline & Payment -->
      <div class="space-y-6">
        <!-- Payment Information Card if available -->
        <div v-if="claim.payment" class="bg-white rounded-3xl p-4 sm:p-6 border border-emerald-200/80 shadow-xs">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-emerald-800">
              Bukti Pembayaran Reimbursement
            </h2>
            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
              {{ claim.payment.status }}
            </span>
          </div>

          <div class="space-y-2 text-xs">
            <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
              <span class="text-slate-600">Jumlah Dibayar:</span>
              <span class="font-black text-emerald-700 text-sm text-right">Rp {{ formatNumber(claim.payment.amount) }}</span>
            </div>
            <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
              <span class="text-slate-600">Bank Transfer:</span>
              <span class="font-bold text-slate-800 text-right">{{ claim.payment.bank_name }}</span>
            </div>
            <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
              <span class="text-slate-600">No. Rekening:</span>
              <span class="font-mono text-slate-800 text-right break-all">{{ claim.payment.bank_account_number }}</span>
            </div>
            <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
              <span class="text-slate-600">Atas Nama:</span>
              <span class="font-semibold text-slate-800 text-right">{{ claim.payment.bank_account_name }}</span>
            </div>
            <div class="flex justify-between gap-3 py-1 border-b border-slate-100">
              <span class="text-slate-600">No. Referensi:</span>
              <span class="font-mono text-slate-800 text-right break-all">{{ claim.payment.transfer_reference || '-' }}</span>
            </div>
            <div class="flex justify-between gap-3 py-1">
              <span class="text-slate-600">Diproses Oleh:</span>
              <span class="text-slate-700 text-right">{{ claim.payment.processor?.name }}</span>
            </div>
          </div>
        </div>

        <!-- Workflow Timeline Component -->
        <WorkflowTimeline
          :current-state="claim.current_state"
          :histories="claim.status_histories"
          :audit-events="claim.audit_events || []"
        />
      </div>
    </div>

    <!-- Action Confirmation Modal -->
    <ActionModal
      :show="showActionModal"
      :action-type="activeModalAction"
      :claim-number="claim.claim_number"
      @close="showActionModal = false"
      @confirm="executeWorkflowAction"
    />

    <!-- Mobile Floating Shortcut to Top Action Panel -->
    <button
      v-if="allowedActions.length > 0"
      type="button"
      @click="scrollToActions"
      class="sm:hidden fixed bottom-20 right-4 z-30 min-h-[44px] px-4 py-2.5 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-lg shadow-indigo-600/30 flex items-center gap-1.5 cursor-pointer"
    >
      <span>Aksi ({{ allowedActions.length }}) ↑</span>
    </button>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import api, { downloadAuthenticatedFile } from '../api/client';
import StatusBadge from '../components/Common/StatusBadge.vue';
import SlaBadge from '../components/Common/SlaBadge.vue';
import WorkflowTimeline from '../components/Workflow/WorkflowTimeline.vue';
import ActionModal from '../components/Workflow/ActionModal.vue';
import PaymentModal from '../components/Payment/PaymentModal.vue';

const route = useRoute();
const authStore = useAuthStore();

const claim = ref(null);
const loading = ref(true);
const loadError = ref('');
const actionError = ref('');
const allowedActions = ref([]);
const fraudAnalysis = ref(null);
const activeSla = ref(null);

const showActionModal = ref(false);
const activeModalAction = ref('');

const showPaymentModal = ref(false);
const showAddReceipt = ref(false);

const newReceipt = reactive({
  merchant: '',
  amount: null,
  transaction_date: new Date().toISOString().split('T')[0],
});

const isEditable = computed(() => {
  if (!claim.value) return false;
  const editableState = claim.value.current_state === 'DRAFT' || claim.value.current_state === 'NEED_REVISION';
  if (!editableState) return false;
  return claim.value.requester_id === authStore.user?.id || authStore.hasRole(['ADMIN', 'EDP_ADM']);
});

async function fetchClaim() {
  loading.value = true;
  loadError.value = '';
  try {
    const res = await api.get(`/claims/${route.params.id}`);
    claim.value = res.data.data;
    allowedActions.value = res.data.data.allowed_actions || [];
    fraudAnalysis.value = res.data.data.fraud_analysis || null;
    activeSla.value = res.data.data.sla_instances?.find((s) => !s.completed_at) || null;
  } catch (err) {
    loadError.value = err.response?.data?.message || 'Gagal memuat detail klaim. Periksa koneksi lalu coba lagi.';
  } finally {
    loading.value = false;
  }
}

function showActionError(msg) {
  actionError.value = msg;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function openActionModal(action) {
  actionError.value = '';
  activeModalAction.value = action;
  showActionModal.value = true;
}

async function executeWorkflowAction(payload) {
  actionError.value = '';
  try {
    const action = payload.action;
    let endpoint = `/claims/${claim.value.id}/`;

    if (action === 'SUBMIT' || action === 'RESUBMIT') {
      endpoint += 'submit';
    } else if (['START_REVIEW', 'FORWARD'].includes(action)) {
      endpoint += 'review';
      payload.decision = action;
    } else if (action === 'VERIFY') {
      if (claim.value.current_state === 'SUPERVISOR_VERIFICATION') {
        endpoint += 'supervisor-verification';
      } else if (claim.value.current_state === 'MANAGER_VERIFICATION') {
        endpoint += 'manager-verification';
      } else if (claim.value.current_state === 'FINANCE_VERIFICATION') {
        endpoint += 'finance-verification';
      }
      payload.decision = 'VERIFY';
    } else if (action === 'APPROVE') {
      endpoint += 'management-approval';
      payload.decision = 'APPROVE';
    } else if (action === 'REQUEST_REVISION') {
      endpoint += 'request-revision';
    } else if (action === 'REJECT') {
      endpoint += 'reject';
    } else if (action === 'CANCEL') {
      endpoint += 'cancel';
    }

    await api.post(endpoint, payload);
    showActionModal.value = false;
    await fetchClaim();
  } catch (err) {
    showActionModal.value = false;
    showActionError(err.response?.data?.message || 'Gagal memproses aksi workflow.');
  }
}

async function executePayment(paymentData) {
  actionError.value = '';
  try {
    await api.post(`/claims/${claim.value.id}/payment`, paymentData);
    showPaymentModal.value = false;
    await fetchClaim();
  } catch (err) {
    showPaymentModal.value = false;
    showActionError(err.response?.data?.message || 'Gagal memproses pembayaran.');
  }
}

async function saveNewReceipt() {
  actionError.value = '';
  if (!newReceipt.merchant || !newReceipt.amount || !newReceipt.transaction_date) {
    showActionError('Mohon lengkapi merchant, nominal, dan tanggal.');
    return;
  }
  try {
    await api.post(`/claims/${claim.value.id}/receipts`, newReceipt);
    showAddReceipt.value = false;
    newReceipt.merchant = '';
    newReceipt.amount = null;
    await fetchClaim();
  } catch (err) {
    showActionError(err.response?.data?.message || 'Gagal menambah nota.');
  }
}

async function deleteReceipt(receiptId) {
  if (!confirm('Hapus nota ini?')) return;
  actionError.value = '';
  try {
    await api.delete(`/claims/${claim.value.id}/receipts/${receiptId}`);
    await fetchClaim();
  } catch (err) {
    showActionError(err.response?.data?.message || 'Gagal menghapus nota.');
  }
}

async function uploadDocument(e) {
  const file = e.target.files[0];
  if (!file) return;
  actionError.value = '';

  const formData = new FormData();
  formData.append('file', file);
  formData.append('document_type', 'SUPPORTING_DOC');

  try {
    await api.post(`/claims/${claim.value.id}/documents`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
    await fetchClaim();
  } catch (err) {
    showActionError(err.response?.data?.message || 'Gagal mengunggah dokumen.');
  }
}

async function deleteDocument(docId) {
  if (!confirm('Hapus dokumen ini?')) return;
  actionError.value = '';
  try {
    await api.delete(`/documents/${docId}`);
    await fetchClaim();
  } catch (err) {
    showActionError(err.response?.data?.message || 'Gagal menghapus dokumen.');
  }
}

async function downloadDoc(doc) {
  actionError.value = '';
  try {
    await downloadAuthenticatedFile(`/documents/${doc.id}/download`, doc.original_filename || `dokumen-${doc.id}`);
  } catch (err) {
    showActionError(err.response?.data?.message || 'Gagal mengunduh dokumen.');
  }
}

function formatNumber(num) {
  return new Intl.NumberFormat('id-ID').format(num || 0);
}

function formatDate(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  });
}

function getWorkflowStageTitle(state) {
  switch (state) {
    case 'SUBMITTED': return '1. Menunggu Review Adm EDP';
    case 'EDP_REVIEW': return '2. Sedang Direview Adm EDP';
    case 'SUPERVISOR_VERIFICATION': return '3. Verifikasi Supervisor EDP';
    case 'MANAGER_VERIFICATION': return '4. Verifikasi Manager EDP';
    case 'FINANCE_VERIFICATION': return '5. Verifikasi GA / Finance';
    case 'MANAGEMENT_APPROVAL': return '6. Persetujuan Manajemen (DBM/BM)';
    case 'APPROVED': return '7. Disetujui (Menunggu Pembayaran)';
    case 'PAYMENT_PROCESS': return '8. Proses Transfer Pembayaran';
    case 'NEED_REVISION': return 'Perlu Revisi dari Pemohon';
    default: return state;
  }
}

function getExpectedActorRole(state) {
  switch (state) {
    case 'SUBMITTED':
    case 'EDP_REVIEW':
      return 'Admin EDP (Siti Admin EDP)';
    case 'SUPERVISOR_VERIFICATION':
      return 'Supervisor EDP (Ahmad Supervisor)';
    case 'MANAGER_VERIFICATION':
      return 'Manager EDP (Rendra Manager)';
    case 'FINANCE_VERIFICATION':
    case 'APPROVED':
    case 'PAYMENT_PROCESS':
      return 'Finance (Dewi Finance)';
    case 'MANAGEMENT_APPROVAL':
      return 'Branch Manager / DBM';
    case 'NEED_REVISION':
      return 'Pemohon Klaim (Requester)';
    default:
      return 'Tim Terkait';
  }
}

function scrollToActions() {
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

onMounted(() => {
  fetchClaim();
});
</script>
