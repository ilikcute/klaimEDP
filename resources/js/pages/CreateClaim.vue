<template>
    <div class="max-w-7xl mx-auto space-y-5">
        <!-- Header & Breadcrumbs -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <router-link
                    to="/claims"
                    class="text-xs font-bold text-slate-600 hover:text-slate-800 transition inline-flex items-center gap-1.5 mb-1 py-1"
                >
                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Daftar Klaim
                </router-link>
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                        Form Pengajuan Reimbursement
                    </h1>
                </div>
            </div>

            <!-- Desktop Info Badge -->
            <div class="hidden sm:flex items-center gap-2">
                <span
                    v-if="canEditLastOdometer"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 shadow-2xs"
                >
                    Mode Admin (KM Dapat Disesuaikan)
                </span>
                <span
                    v-else-if="form.claim_type === 'BBM'"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 shadow-2xs"
                >
                    KM Awal Terkunci Otomatis
                </span>
            </div>
        </div>

        <!-- Offline Draft Recovery & Status Banner -->
        <div
            v-if="pendingOfflineDraft"
            role="status"
            class="p-3.5 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-950 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
        >
            <div>
                <p class="font-bold">Draf klaim offline tersimpan di perangkat ini</p>
                <p class="text-[11px] text-indigo-800 mt-0.5">
                    Terakhir disimpan {{ formatSavedTime(pendingOfflineDraft.saved_at) }} ({{ pendingOfflineDraft.form?.claim_type || 'BBM' }}, {{ pendingOfflineDraft.receipts?.length || 0 }} nota).
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="restoreOfflineDraft"
                    class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs cursor-pointer"
                >
                    Pulihkan Draf
                </button>
                <button
                    type="button"
                    @click="discardOfflineDraft"
                    class="px-3 py-1.5 rounded-xl bg-white border border-indigo-200 text-indigo-800 hover:bg-indigo-100 font-bold text-xs cursor-pointer"
                >
                    Hapus
                </button>
            </div>
        </div>

        <div
            v-if="!isOnline || offlineSavedNotice"
            role="status"
            class="p-3 rounded-2xl border text-xs flex flex-wrap items-center justify-between gap-2"
            :class="!isOnline ? 'bg-amber-50 border-amber-200 text-amber-950' : 'bg-emerald-50 border-emerald-200 text-emerald-900'"
        >
            <span>
                <template v-if="!isOnline">
                    Koneksi sedang offline. Perubahan form &amp; foto nota otomatis tersimpan ke perangkat.
                </template>
                <template v-else>
                    {{ offlineSavedNotice }}
                </template>
            </span>
            <button
                v-if="!isOnline"
                type="button"
                @click="persistOfflineDraft(true)"
                class="px-3 py-1 rounded-lg bg-amber-900 text-white font-bold text-[11px] cursor-pointer"
            >
                Simpan Draf Offline
            </button>
        </div>

        <!-- Inline Error Summary Banner -->
        <div
            v-if="formErrors.length > 0"
            id="claim-form-error"
            role="alert"
            class="scroll-mt-24 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1.5"
        >
            <div class="flex items-center justify-between gap-2">
                <p class="font-bold">Periksa kembali data pengajuan berikut:</p>
                <button
                    type="button"
                    @click="clearErrors"
                    aria-label="Tutup daftar kesalahan"
                    class="text-rose-700 hover:text-rose-900 font-bold px-2 py-1"
                >
                    ✕
                </button>
            </div>
            <ul class="list-disc pl-5 space-y-0.5 text-[11px]">
                <li v-for="(err, idx) in formErrors" :key="idx">{{ err }}</li>
            </ul>
        </div>

        <!-- Main Form Grid -->
        <form @submit.prevent="submitClaim(true)" novalidate class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start pb-24 lg:pb-0">
            <!-- Left / Main Column (Input Sections) -->
            <div class="lg:col-span-8 space-y-5">
                <!-- 1. Kategori Klaim & Informasi Dasar -->
                <div class="bg-white rounded-3xl p-4 sm:p-7 border border-slate-200/80 shadow-xs space-y-4 sm:space-y-5">
                    <div>
                        <p id="claim-type-label" class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-2.5 flex items-center justify-between">
                            <span>1. Kategori Reimbursement <span class="text-rose-600">*</span></span>
                            <span class="hidden sm:inline text-[11px] font-normal text-slate-600">Pilih salah satu kategori</span>
                        </p>

                        <div role="group" aria-labelledby="claim-type-label" class="grid grid-cols-3 sm:flex sm:flex-wrap gap-2 sm:gap-3">
                            <!-- BBM -->
                            <button
                                type="button"
                                :aria-pressed="form.claim_type === 'BBM'"
                                @click="form.claim_type = 'BBM'"
                                class="min-h-[44px] px-3 sm:px-4 py-2.5 rounded-2xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer border text-center"
                                :class="
                                    form.claim_type === 'BBM'
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm ring-2 ring-indigo-200'
                                        : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'
                                "
                            >
                                <span>BBM</span>
                            </button>

                            <!-- TOL -->
                            <button
                                type="button"
                                :aria-pressed="form.claim_type === 'TOL'"
                                @click="form.claim_type = 'TOL'"
                                class="min-h-[44px] px-3 sm:px-4 py-2.5 rounded-2xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer border text-center"
                                :class="
                                    form.claim_type === 'TOL'
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm ring-2 ring-indigo-200'
                                        : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'
                                "
                            >
                                <span>Tol &amp; Parkir</span>
                            </button>

                            <!-- HEALTH -->
                            <button
                                type="button"
                                :aria-pressed="form.claim_type === 'HEALTH'"
                                @click="form.claim_type = 'HEALTH'"
                                class="min-h-[44px] px-3 sm:px-4 py-2.5 rounded-2xl text-xs font-bold transition flex items-center justify-center gap-2 cursor-pointer border text-center"
                                :class="
                                    form.claim_type === 'HEALTH'
                                        ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm ring-2 ring-indigo-200'
                                        : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'
                                "
                            >
                                <span>Kesehatan</span>
                            </button>
                        </div>
                    </div>

                    <!-- Tanggal Klaim & Deskripsi / Rute -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label for="claim-date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                Tanggal Klaim <span class="text-rose-600">*</span>
                            </label>
                            <input
                                id="claim-date"
                                v-model="form.claim_date"
                                type="date"
                                required
                                class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition font-medium"
                                :class="fieldErrors.claim_date ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200'"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="claim-description" class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center justify-between">
                                <span>Keperluan / Rute Klaim <span class="text-rose-600">*</span></span>
                                <span v-if="form.claim_type === 'BBM'" class="hidden sm:inline text-[10px] text-indigo-600 font-semibold normal-case">
                                    Rute toko asal → toko tujuan
                                </span>
                            </label>
                            <input
                                id="claim-description"
                                v-model="form.description"
                                type="text"
                                required
                                :placeholder="descriptionPlaceholder"
                                class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                                :class="fieldErrors.description ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200'"
                            />
                        </div>
                    </div>
                </div>

                <!-- 2. Data Kendaraan & Spedometer BBM (Hanya jika Kategori BBM) -->
                <div
                    v-if="form.claim_type === 'BBM'"
                    class="bg-white rounded-3xl p-4 sm:p-7 border border-indigo-100 shadow-xs space-y-4 relative overflow-hidden"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-indigo-50">
                        <div>
                            <h2 class="text-xs sm:text-sm font-black text-slate-800 uppercase tracking-wider">
                                2. Kendaraan &amp; Spedometer BBM
                            </h2>
                            <p class="text-[11px] text-slate-600">
                                Isi spedometer pada nota dan liter BBM sesuai struk SPBU.
                            </p>
                        </div>

                        <span
                            v-if="!canEditLastOdometer && form.last_odometer_km !== null"
                            class="inline-flex items-center gap-1.5 text-[11px] text-slate-700 bg-slate-100 font-bold px-2.5 py-1 rounded-full border border-slate-200 self-start sm:self-auto font-mono"
                        >
                            KM Awal: {{ formatNumber(form.last_odometer_km) }} KM
                        </span>
                    </div>

                    <!-- Error notice if vehicles failed to load -->
                    <div
                        v-if="vehiclesLoadError"
                        role="alert"
                        class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between gap-2"
                    >
                        <span>{{ vehiclesLoadError }}</span>
                        <button type="button" @click="loadInitialData" class="font-bold underline shrink-0">Muat Ulang</button>
                    </div>

                    <!-- Empty state: user has no assigned vehicle -->
                    <div
                        v-if="vehiclesLoaded && vehicles.length === 0"
                        role="alert"
                        class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs"
                    >
                        Anda belum memiliki kendaraan dinas yang ditugaskan. Hubungi Admin atau EDP Administrasi untuk penugasan kendaraan sebelum membuat klaim BBM.
                    </div>

                    <!-- Pilihan Kendaraan Dinas -->
                    <div>
                        <label for="claim-vehicle" class="text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span>Kendaraan Dinas Operasional <span class="text-rose-600">*</span></span>
                            <span
                                v-if="myAssignedVehicle"
                                class="text-[10px] text-emerald-700 font-bold bg-emerald-50 px-2 py-0.5 rounded-full"
                            >
                                ✓ Kendaraan Tugas Anda
                            </span>
                        </label>
                        <select
                            id="claim-vehicle"
                            v-model="form.vehicle_id"
                            @change="onVehicleChange"
                            class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-medium"
                            :class="fieldErrors.vehicle_id ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200'"
                        >
                            <option value="" disabled>-- Pilih Kendaraan Dinas --</option>
                            <option
                                v-for="v in vehicles"
                                :key="v.id"
                                :value="v.id"
                            >
                                {{ v.name }} ({{ v.plate_number }}){{ vehicleOwnerLabel(v) }}
                            </option>
                        </select>
                    </div>

                    <!-- Odometer & Fuel Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <!-- KM Terakhir Input (Only editable for ADMIN or if vehicle has no baseline yet) -->
                        <div v-if="showLastOdometerInput">
                            <label for="last-odometer" class="text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span>KM Terakhir (Awal)</span>
                                <span
                                    v-if="canEditLastOdometer"
                                    class="text-[10px] font-bold text-amber-800 bg-amber-50 px-1.5 py-0.5 rounded border border-amber-200"
                                >
                                    Admin Mode
                                </span>
                            </label>
                            <input
                                id="last-odometer"
                                v-model.number="form.last_odometer_km"
                                type="number"
                                inputmode="decimal"
                                step="0.1"
                                min="0"
                                placeholder="0"
                                class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border border-amber-300 px-3 py-2.5 font-mono font-bold bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500"
                            />
                        </div>

                        <!-- KM Spedometer Nota Sekarang -->
                        <div>
                            <label for="current-odometer" class="text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span>KM Nota Sekarang <span class="text-rose-600">*</span></span>
                                <span v-if="form.last_odometer_km != null" class="text-[10px] text-indigo-700 font-mono font-bold">
                                    Min: {{ form.last_odometer_km }} KM
                                </span>
                            </label>
                            <input
                                id="current-odometer"
                                v-model.number="form.current_odometer_km"
                                type="number"
                                inputmode="decimal"
                                step="0.1"
                                min="0"
                                required
                                placeholder="Contoh: 12620"
                                class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono font-bold text-slate-900 shadow-2xs"
                                :class="fieldErrors.current_odometer_km ? 'border-rose-400 ring-1 ring-rose-300' : 'border-indigo-300'"
                            />
                        </div>

                        <!-- Bensin Terisi Sesuai Nota (Liter) -->
                        <div>
                            <label for="fuel-liter" class="text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Bensin Terisi (Liter) <span class="text-rose-600">*</span></span>
                                <span class="text-[10px] text-slate-600 font-semibold">Sesuai Nota SPBU</span>
                            </label>
                            <input
                                id="fuel-liter"
                                v-model.number="form.fuel_liter"
                                type="number"
                                inputmode="decimal"
                                step="0.01"
                                min="0.01"
                                required
                                placeholder="Contoh: 3.50"
                                class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-mono font-bold text-slate-900"
                                :class="fieldErrors.fuel_liter ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200'"
                            />
                        </div>

                        <!-- Jarak Tempuh (Manual fallback only if baseline absent or Admin; otherwise derived chip) -->
                        <div v-if="showLastOdometerInput">
                            <label for="distance-km" class="text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Jarak Tempuh (KM) <span class="text-rose-600">*</span></span>
                                <span class="text-[10px] text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded">Otomatis</span>
                            </label>
                            <input
                                id="distance-km"
                                v-model.number="form.distance_km"
                                type="number"
                                inputmode="decimal"
                                step="0.1"
                                min="0.1"
                                required
                                placeholder="0"
                                class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border border-emerald-200 px-3 py-2.5 bg-emerald-50/50 text-emerald-950 font-mono font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500"
                                :class="fieldErrors.distance_km ? 'border-rose-400 ring-1 ring-rose-300' : 'border-emerald-200'"
                            />
                        </div>
                    </div>

                    <!-- Inline Compact Summary Strip: Jarak + Live Rasio (especially helpful on mobile!) -->
                    <div
                        class="p-3 rounded-2xl border flex flex-wrap items-center justify-between gap-2 text-xs"
                        :class="
                            computedKmLiter <= 0
                                ? 'bg-slate-50 border-slate-200 text-slate-700'
                                : isRatioCompliant
                                  ? 'bg-emerald-50/80 border-emerald-200 text-emerald-900'
                                  : 'bg-amber-50/90 border-amber-300 text-amber-900'
                        "
                    >
                        <div class="flex items-center gap-3 font-mono">
                            <span>Jarak: <strong>{{ form.distance_km || 0 }} KM</strong></span>
                            <span v-if="computedKmLiter > 0">
                                • Rasio: <strong>{{ computedKmLiter }} KM/L</strong>
                                <span class="text-slate-600 font-normal">(Std {{ standardKmLiter }})</span>
                            </span>
                        </div>
                        <span
                            v-if="computedKmLiter > 0"
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase"
                            :class="isRatioCompliant ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-200 text-amber-950'"
                        >
                            {{ isRatioCompliant ? '✓ Sesuai Standar' : 'Di Bawah Standar' }}
                        </span>
                    </div>

                    <!-- Warning if KM current is smaller than KM last -->
                    <div
                        v-if="form.current_odometer_km != null && form.last_odometer_km != null && form.current_odometer_km < form.last_odometer_km"
                        role="alert"
                        class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-xs"
                    >
                        KM Nota Sekarang (<strong>{{ form.current_odometer_km }}</strong>) lebih kecil dari KM Terakhir (<strong>{{ form.last_odometer_km }}</strong>). Periksa angka spedometer pada nota.
                    </div>
                </div>

                <!-- 3. Rincian Nota Transaksi & Lampiran Foto Struk Langsung -->
                <div id="receipts-section" class="scroll-mt-24 bg-white rounded-3xl p-4 sm:p-7 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-xs sm:text-sm font-black text-slate-800 uppercase tracking-wider">
                                {{ form.claim_type === 'BBM' ? '3.' : '2.' }} Bukti Nota &amp; Foto Struk
                            </h2>
                            <p class="text-[11px] text-slate-600 mt-0.5">
                                Foto nota langsung dari kamera HP, lalu lengkapi toko dan nominal.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="addEmptyReceipt"
                            class="min-h-[40px] px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer shadow-2xs shrink-0"
                        >
                            <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Nota</span>
                        </button>
                    </div>

                    <!-- Receipts List -->
                    <div class="space-y-4">
                        <div
                            v-for="(r, index) in receipts"
                            :key="index"
                            class="p-4 sm:p-5 rounded-2xl bg-slate-50/70 border border-slate-200/80 relative space-y-4 transition hover:border-slate-300"
                        >
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white font-black text-xs flex items-center justify-center">
                                        {{ index + 1 }}
                                    </span>
                                    <span class="text-xs font-black text-slate-800 uppercase tracking-wider">
                                        Nota Transaksi #{{ index + 1 }}
                                    </span>
                                </div>

                                <button
                                    v-if="receipts.length > 1"
                                    @click="removeReceipt(index)"
                                    type="button"
                                    :aria-label="'Hapus Nota ' + (index + 1)"
                                    class="min-h-[36px] px-2 text-rose-600 hover:text-rose-800 text-xs font-bold transition flex items-center gap-1 cursor-pointer"
                                >
                                    <svg aria-hidden="true" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                    Hapus
                                </button>
                            </div>

                            <!-- Camera-First: Lampirkan Foto Nota Langsung -->
                            <div>
                                <p class="text-[11px] font-bold text-slate-700 mb-2">
                                    Foto Struk / Lampiran (GPS Otomatis)
                                </p>

                                <!-- Preview muncul instan begitu file dipilih -->
                                <div
                                    v-if="r.file"
                                    class="p-3 bg-white rounded-xl border border-indigo-200 space-y-2 shadow-2xs"
                                >
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <img
                                                v-if="r.previewUrl"
                                                :src="r.previewUrl"
                                                :alt="'Preview Nota #' + (index + 1)"
                                                class="w-14 h-14 object-cover rounded-lg border border-slate-200 shadow-2xs shrink-0"
                                            />
                                            <div
                                                v-else
                                                class="w-14 h-14 rounded-lg bg-indigo-50 text-indigo-700 font-bold flex items-center justify-center text-xs shrink-0"
                                            >
                                                PDF
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-slate-800 truncate">
                                                    {{ r.file.name }}
                                                </p>
                                                <p class="text-[11px] text-emerald-700 font-semibold flex items-center gap-1 mt-0.5">
                                                    <span aria-hidden="true">✓</span> Foto nota terlampir
                                                    <span class="text-slate-600 font-normal">({{ formatFileSize(r.file.size) }})</span>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button
                                                v-if="r.previewUrl"
                                                type="button"
                                                :disabled="r.ocrLoading"
                                                @click="runReceiptOcr(index)"
                                                class="min-h-[38px] px-3 py-1.5 rounded-lg text-indigo-700 bg-indigo-50 hover:bg-indigo-100 text-xs font-bold transition cursor-pointer disabled:opacity-60"
                                            >
                                                {{ r.ocrLoading ? `OCR ${r.ocrProgress}%` : 'Pindai OCR' }}
                                            </button>
                                            <button
                                                type="button"
                                                @click="removeReceiptFile(index)"
                                                class="min-h-[38px] px-3 py-1.5 rounded-lg text-rose-700 bg-rose-50 hover:bg-rose-100 text-xs font-bold transition cursor-pointer"
                                            >
                                                Ganti
                                            </button>
                                        </div>
                                    </div>

                                    <!-- OCR Extraction Status -->
                                    <div
                                        v-if="r.ocrMessage"
                                        class="p-2 rounded-lg text-[10px] font-medium border"
                                        :class="r.ocrError ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-indigo-50 text-indigo-900 border-indigo-200'"
                                    >
                                        {{ r.ocrMessage }}
                                    </div>

                                    <!-- GPS & Time Stamp Info Bar -->
                                    <div
                                        v-if="r.gpsLoading"
                                        class="p-2 rounded-lg bg-amber-50 text-amber-800 text-[10px] font-medium flex items-center gap-1.5 motion-safe:animate-pulse"
                                    >
                                        <span>Mendeteksi koordinat GPS lokasi HP untuk stempel bukti SPBU...</span>
                                    </div>
                                    <div
                                        v-else-if="r.gpsData?.latitude"
                                        class="p-2 rounded-lg bg-emerald-50 text-emerald-900 text-[10px] flex items-center justify-between flex-wrap gap-1 font-mono border border-emerald-100"
                                    >
                                        <span class="font-bold flex items-center gap-1">
                                            <span>GPS SPBU: {{ Number(r.gpsData.latitude).toFixed(6) }}, {{ Number(r.gpsData.longitude).toFixed(6) }}</span>
                                            <span v-if="r.gpsData.accuracy" class="text-slate-600 font-normal">
                                                (±{{ Math.round(r.gpsData.accuracy) }}m)
                                            </span>
                                        </span>
                                        <span class="text-emerald-700 font-bold bg-white px-2 py-0.5 rounded shadow-2xs">
                                            ✓ Dicap ke Foto
                                        </span>
                                    </div>
                                    <div
                                        v-else-if="r.gpsData"
                                        class="p-2 rounded-lg bg-slate-100 text-slate-600 text-[10px] flex items-center gap-1 font-mono"
                                    >
                                        <span>Stempel waktu tercatat pada foto • GPS tidak aktif di peramban</span>
                                    </div>
                                </div>

                                <!-- Dual Touch Upload Controls (Kamera Langsung + Galeri/PDF) -->
                                <div v-else class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <label
                                        class="min-h-[48px] flex items-center justify-center gap-2.5 p-3 rounded-xl border-2 border-indigo-200 bg-indigo-50/70 hover:bg-indigo-100/70 focus-within:ring-2 focus-within:ring-indigo-500 cursor-pointer transition text-indigo-800"
                                    >
                                        <input
                                            type="file"
                                            accept="image/*"
                                            capture="environment"
                                            class="sr-only"
                                            @change="handleReceiptFileChange(index, $event)"
                                        />
                                        <svg aria-hidden="true" class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span class="text-xs font-bold">Ambil Foto Kamera</span>
                                    </label>

                                    <label
                                        class="min-h-[48px] flex items-center justify-center gap-2.5 p-3 rounded-xl border border-dashed border-slate-300 bg-white hover:bg-slate-50 focus-within:ring-2 focus-within:ring-indigo-500 cursor-pointer transition text-slate-700"
                                    >
                                        <input
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp,application/pdf"
                                            class="sr-only"
                                            @change="handleReceiptFileChange(index, $event)"
                                        />
                                        <svg aria-hidden="true" class="w-5 h-5 shrink-0 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span class="text-xs font-bold">Pilih Galeri / PDF</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Baris Input Toko, Nominal, Tanggal -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                <div>
                                    <label :for="'receipt-merchant-' + index" class="block text-[11px] font-bold text-slate-600 mb-1">
                                        Nama Toko / Merchant <span class="text-rose-600">*</span>
                                    </label>
                                    <input
                                        :id="'receipt-merchant-' + index"
                                        v-model="r.merchant"
                                        type="text"
                                        required
                                        placeholder="Contoh: SPBU Pertamina / Apotek"
                                        class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-medium"
                                        :class="fieldErrors[`receipt_merchant_${index}`] ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200'"
                                    />
                                </div>

                                <div>
                                    <label :for="'receipt-amount-' + index" class="block text-[11px] font-bold text-slate-600 mb-1">
                                        Nominal Nota (Rp) <span class="text-rose-600">*</span>
                                    </label>
                                    <input
                                        :id="'receipt-amount-' + index"
                                        v-model.number="r.amount"
                                        type="number"
                                        inputmode="numeric"
                                        min="1"
                                        required
                                        placeholder="Contoh: 150000"
                                        class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-white font-mono font-bold text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                        :class="fieldErrors[`receipt_amount_${index}`] ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200'"
                                    />
                                </div>

                                <div class="sm:col-span-2 lg:col-span-1">
                                    <label :for="'receipt-date-' + index" class="block text-[11px] font-bold text-slate-600 mb-1">
                                        Tanggal Transaksi <span class="text-rose-600">*</span>
                                    </label>
                                    <input
                                        :id="'receipt-date-' + index"
                                        v-model="r.transaction_date"
                                        type="date"
                                        required
                                        class="scroll-mt-24 w-full text-base sm:text-xs min-h-[44px] sm:min-h-0 rounded-xl border px-3 py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 font-medium"
                                        :class="fieldErrors[`receipt_date_${index}`] ? 'border-rose-400 ring-1 ring-rose-300' : 'border-slate-200'"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Desktop Sticky Summary & Real-Time Ratio Analysis -->
            <div class="lg:col-span-4 space-y-5">
                <div class="lg:sticky lg:top-20 space-y-5">
                    <!-- Real-Time BBM Efficiency Analysis Card -->
                    <div
                        v-if="form.claim_type === 'BBM'"
                        class="hidden lg:block rounded-3xl border transition p-5 shadow-xs space-y-4 bg-white"
                        :class="isRatioCompliant ? 'border-emerald-200' : 'border-amber-300'"
                    >
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-xs font-black uppercase tracking-wider text-slate-800">
                                    Analisa Rasio BBM
                                </h2>
                                <p class="text-[10px] text-slate-600">
                                    Kalkulasi Real-Time
                                </p>
                            </div>

                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wide"
                                :class="
                                    isRatioCompliant
                                        ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                        : 'bg-amber-50 text-amber-800 border border-amber-200'
                                "
                            >
                                <span v-if="isRatioCompliant">✓ Sesuai</span>
                                <span v-else>Di Bawah Standar</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 bg-slate-50/70 p-3.5 rounded-2xl border border-slate-200/70 text-xs">
                            <div>
                                <p class="text-[10px] text-slate-600 font-bold uppercase">Rasio Aktual</p>
                                <p
                                    class="font-black font-mono text-lg mt-0.5"
                                    :class="isRatioCompliant ? 'text-emerald-700' : 'text-amber-700'"
                                >
                                    {{ computedKmLiter }} <span class="text-xs font-normal">KM/L</span>
                                </p>
                                <p class="text-[10px] text-slate-600 font-mono mt-0.5">
                                    {{ form.distance_km || 0 }} KM ÷ {{ form.fuel_liter || 0 }} L
                                </p>
                            </div>

                            <div>
                                <p class="text-[10px] text-slate-600 font-bold uppercase">Standar Kebijakan</p>
                                <p class="font-black font-mono text-lg text-indigo-700 mt-0.5">
                                    {{ standardKmLiter }} <span class="text-xs font-normal">KM/L</span>
                                </p>
                                <p class="text-[10px] text-slate-600 mt-0.5">
                                    {{ selectedVehicle?.vehicle_type === 'CAR' ? 'Standar Mobil' : 'Standar Motor' }}
                                </p>
                            </div>
                        </div>

                        <div
                            class="text-xs p-3 rounded-xl leading-relaxed"
                            :class="
                                isRatioCompliant
                                    ? 'bg-emerald-50/80 text-emerald-900 border border-emerald-100'
                                    : 'bg-amber-50/90 text-amber-900 border border-amber-200'
                            "
                        >
                            <div class="text-[11px]">
                                <span v-if="computedKmLiter <= 0">
                                    Masukkan KM Nota dan Liter Bensin untuk melihat hasil rasio efisiensi.
                                </span>
                                <span v-else-if="isRatioCompliant">
                                    Rasio <strong>{{ computedKmLiter }} KM/L</strong> memenuhi standar operasional ({{ standardKmLiter }} KM/L).
                                </span>
                                <span v-else>
                                    Rasio <strong>{{ computedKmLiter }} KM/L</strong> lebih boros dari standar ({{ standardKmLiter }} KM/L). Akan otomatis diberi catatan review ke SPV &amp; Manager.
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Desktop Summary & Submission Card -->
                    <div class="bg-white rounded-3xl p-4 sm:p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <h2 class="text-xs font-black uppercase tracking-wider text-slate-800 pb-2 border-b border-slate-100 flex items-center justify-between">
                            <span>Ringkasan Pengajuan</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700">
                                {{ form.claim_type }}
                            </span>
                        </h2>

                        <div class="space-y-2.5 text-xs">
                            <div class="flex items-center justify-between text-slate-600">
                                <span>Tanggal Pengajuan:</span>
                                <span class="font-bold text-slate-800">{{ form.claim_date || '-' }}</span>
                            </div>

                            <div class="flex items-center justify-between text-slate-600">
                                <span>Jumlah Nota:</span>
                                <span class="font-bold text-slate-800">{{ receipts.length }} Nota Transaksi</span>
                            </div>

                            <div v-if="form.claim_type === 'BBM'" class="flex items-center justify-between text-slate-600">
                                <span>Total Jarak:</span>
                                <span class="font-bold text-slate-800 font-mono">{{ form.distance_km || 0 }} KM</span>
                            </div>

                            <div v-if="form.claim_type === 'BBM'" class="flex items-center justify-between text-slate-600">
                                <span>Total Bensin:</span>
                                <span class="font-bold text-slate-800 font-mono">{{ form.fuel_liter || 0 }} Liter</span>
                            </div>

                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                <span class="font-bold text-slate-700">Total Klaim:</span>
                                <span class="text-xl font-black font-mono tabular-nums text-indigo-700">
                                    Rp {{ formatNumber(totalReceiptsAmount) }}
                                </span>
                            </div>
                        </div>

                        <!-- Desktop & Tablet Summary Submit Buttons -->
                        <div class="hidden md:block pt-2 space-y-2.5">
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-md transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <svg
                                    v-if="submitting"
                                    aria-hidden="true"
                                    class="animate-spin h-4 w-4 text-white"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                <span>{{ hasPendingGps ? 'Menunggu GPS...' : 'Ajukan Klaim Sekarang' }}</span>
                            </button>

                            <button
                                type="button"
                                @click="submitClaim(false)"
                                :disabled="submitting"
                                class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                Simpan sebagai Draft
                            </button>
                        </div>

                        <p class="text-[10px] text-slate-600 text-center leading-tight pt-1">
                            Data spedometer dan nota diverifikasi oleh sistem serta diaudit berjenjang.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Mobile Sticky Bottom Submit Bar (md:hidden aligns with AppLayout sidebar visibility) -->
            <div class="md:hidden fixed bottom-0 left-0 right-0 z-40 bg-white/95 backdrop-blur-xs border-t border-slate-200 px-4 py-3 shadow-lg">
                <div class="max-w-7xl mx-auto flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-600">Total Klaim</p>
                        <p class="text-base font-black font-mono tabular-nums text-indigo-700 truncate">
                            Rp {{ formatNumber(totalReceiptsAmount) }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="submitClaim(false)"
                            :disabled="submitting"
                            class="min-h-[44px] px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition disabled:opacity-50"
                        >
                            Draft
                        </button>
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="min-h-[44px] px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs rounded-xl shadow-md transition flex items-center gap-1.5 disabled:opacity-50"
                        >
                            <svg
                                v-if="submitting"
                                aria-hidden="true"
                                class="animate-spin h-4 w-4 text-white"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ hasPendingGps ? 'GPS...' : 'Ajukan' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</template>

<script setup>
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "../stores/auth";
import api from "../api/client";
import { computeFileSha256, scanReceiptImage } from "../utils/receiptOcr";
import { clearOfflineDraft, loadOfflineDraft, saveOfflineDraft } from "../utils/offlineDrafts";

const router = useRouter();
const authStore = useAuthStore();

const submitting = ref(false);
const vehicles = ref([]);
const bbmStandards = ref([]);
const vehiclesLoadError = ref("");
const vehiclesLoaded = ref(false);
const formErrors = ref([]);
const fieldErrors = reactive({});
const isOnline = ref(typeof navigator !== "undefined" ? navigator.onLine : true);
const pendingOfflineDraft = ref(null);
const offlineSavedNotice = ref("");
let draftSaveTimer = null;

// Role-based privilege: KM Terakhir is strictly LOCKED unless user is ADMIN
const canEditLastOdometer = computed(() => {
    return authStore.user?.roles?.includes("ADMIN") || false;
});

// Lock baseline input for non-admins when selected vehicle already has server odometer history
const hasServerBaseline = computed(() => {
    const base = selectedVehicle.value?.last_odometer_km;
    return base !== null && base !== undefined;
});

const showLastOdometerInput = computed(() => {
    return canEditLastOdometer.value || !hasServerBaseline.value;
});

const form = reactive({
    claim_type: "BBM",
    claim_date: new Date().toISOString().split("T")[0],
    description: "",
    vehicle_id: "",
    last_odometer_km: null,
    current_odometer_km: null,
    distance_km: null,
    fuel_liter: null,
});

const receipts = ref([
    {
        merchant: "",
        amount: null,
        transaction_date: new Date().toISOString().split("T")[0],
        file: null,
        originalFile: null,
        originalChecksum: null,
        previewUrl: null,
        gpsData: null,
        gpsLoading: false,
        ocrLoading: false,
        ocrProgress: 0,
        ocrMessage: "",
        ocrError: false,
    },
]);

const hasPendingGps = computed(() => receipts.value.some((r) => r.gpsLoading));

const computedKmLiter = computed(() => {
    if (form.distance_km > 0 && form.fuel_liter > 0) {
        return Math.round((form.distance_km / form.fuel_liter) * 100) / 100;
    }
    return 0;
});

const totalReceiptsAmount = computed(() => {
    return receipts.value.reduce((sum, r) => sum + (Number(r.amount) || 0), 0);
});

const descriptionPlaceholder = computed(() => {
    if (form.claim_type === "BBM") {
        return "Contoh: Supervisi jaringan dari Toko A ke Toko B";
    }
    if (form.claim_type === "TOL") {
        return "Contoh: e-Toll perjalanan antar toko via Tol Gempol-Pasuruan";
    }
    return "Contoh: Penggantian biaya rawat jalan & obat resep dokter";
});

const selectedVehicle = computed(() => {
    return vehicles.value.find((item) => item.id === form.vehicle_id);
});

const standardKmLiter = computed(() => {
    if (!selectedVehicle.value) return 40;
    const vType = selectedVehicle.value.vehicle_type;
    const activeStd = bbmStandards.value.find(
        (s) => s.vehicle_type === vType && s.is_active
    );
    if (activeStd) return Number(activeStd.standard_km_per_liter);
    return vType === "CAR" ? 13 : 40;
});

const isRatioCompliant = computed(() => {
    if (computedKmLiter.value <= 0) return true;
    const std = standardKmLiter.value;
    if (std <= 0) return true;
    const diff = computedKmLiter.value - std;
    if (diff >= 0) return true;
    // Match ClaimBbmDetail::getComplianceStatusAttribute 10% tolerance
    return diff / std >= -0.1;
});

watch(
    [() => form.current_odometer_km, () => form.last_odometer_km],
    ([currKm, lastKm]) => {
        if (
            currKm !== null &&
            currKm !== undefined &&
            currKm !== "" &&
            lastKm !== null &&
            lastKm !== undefined &&
            lastKm !== ""
        ) {
            const diff = Number(currKm) - Number(lastKm);
            form.distance_km = diff >= 0 ? Math.round(diff * 10) / 10 : 0;
        }
    }
);

function onVehicleChange() {
    if (!form.vehicle_id) return;
    const v = vehicles.value.find((item) => item.id === form.vehicle_id);
    if (v) {
        form.last_odometer_km = v.last_odometer_km != null ? Number(v.last_odometer_km) : null;
    }
}

function addEmptyReceipt() {
    receipts.value.push({
        merchant: "",
        amount: null,
        transaction_date: form.claim_date,
        file: null,
        originalFile: null,
        originalChecksum: null,
        previewUrl: null,
        gpsData: null,
        gpsLoading: false,
        ocrLoading: false,
        ocrProgress: 0,
        ocrMessage: "",
        ocrError: false,
    });
}

function removeReceipt(index) {
    if (receipts.value[index]?.previewUrl) {
        URL.revokeObjectURL(receipts.value[index].previewUrl);
    }
    receipts.value.splice(index, 1);
}

// Downscale large mobile photos to <= 1600px and burn GPS/timestamp watermark as JPEG
async function addWatermarkToImage(file, coords, merchant) {
    if (!file.type.startsWith("image/")) return file;

    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            const img = new Image();
            img.onload = () => {
                const maxDim = 1600;
                const largest = Math.max(img.width, img.height);
                const scale = largest > maxDim ? maxDim / largest : 1;
                const canvas = document.createElement("canvas");
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                const ctx = canvas.getContext("2d");

                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

                const fontSize = Math.max(14, Math.round(canvas.width * 0.024));
                const lineHeight = fontSize * 1.35;
                const pad = fontSize * 0.9;
                const bannerHeight = lineHeight * 3 + pad * 2;

                ctx.fillStyle = "rgba(15, 23, 42, 0.85)";
                ctx.fillRect(0, canvas.height - bannerHeight, canvas.width, bannerHeight);

                ctx.fillStyle = coords.latitude ? "#10b981" : "#f59e0b";
                ctx.fillRect(0, canvas.height - bannerHeight, canvas.width, Math.max(3, Math.round(fontSize * 0.2)));

                ctx.textBaseline = "top";
                ctx.font = `bold ${Math.round(fontSize * 1.05)}px sans-serif`;
                ctx.fillStyle = "#ffffff";
                const now = new Date();
                const timeStr =
                    now.toLocaleDateString("id-ID", {
                        day: "2-digit",
                        month: "2-digit",
                        year: "numeric",
                    }) +
                    " " +
                    now.toLocaleTimeString("id-ID", { hour12: false }) +
                    " WIB";

                const headerText = coords.latitude
                    ? "📍 BUKTI LOKASI TRANSAKSI SPBU • KLAIM EDP"
                    : "⏰ BUKTI TRANSAKSI OPERASIONAL • KLAIM EDP";
                ctx.fillText(headerText, pad, canvas.height - bannerHeight + pad);

                ctx.font = `bold ${fontSize}px monospace`;
                ctx.fillStyle = coords.latitude ? "#34d399" : "#fbbf24";
                const accStr = coords.accuracy ? ` (Akurasi: ±${Math.round(coords.accuracy)}m)` : "";
                const gpsText =
                    coords.latitude && coords.longitude
                        ? `GPS: ${Number(coords.latitude).toFixed(6)}, ${Number(coords.longitude).toFixed(6)}${accStr}`
                        : "GPS: Koordinat tidak tersedia (Izin lokasi dinonaktifkan)";
                ctx.fillText(gpsText, pad, canvas.height - bannerHeight + pad + lineHeight);

                ctx.font = `normal ${Math.round(fontSize * 0.9)}px sans-serif`;
                ctx.fillStyle = "#cbd5e1";
                const merchText = merchant ? ` • ${merchant}` : "";
                ctx.fillText(`Waktu: ${timeStr}${merchText} • PT. INDOMARCO PRISMATAMA`, pad, canvas.height - bannerHeight + pad + lineHeight * 2);

                const jpegName = (file.name || "nota").replace(/\.[^.]+$/, "") + ".jpg";
                canvas.toBlob(
                    (blob) => {
                        resolve(blob ? new File([blob], jpegName, { type: "image/jpeg" }) : file);
                    },
                    "image/jpeg",
                    0.85
                );
            };
            img.onerror = () => resolve(file);
            img.src = e.target.result;
        };
        reader.onerror = () => resolve(file);
        reader.readAsDataURL(file);
    });
}

function applyStampedFile(index, expectedTokenFile, stampedFile, coords) {
    const target = receipts.value[index];
    if (!target || target.file !== expectedTokenFile) {
        return;
    }
    if (stampedFile !== expectedTokenFile && target.previewUrl) {
        URL.revokeObjectURL(target.previewUrl);
        target.previewUrl = URL.createObjectURL(stampedFile);
    }
    target.file = stampedFile;
    target.gpsData = coords;
    target.gpsLoading = false;
}

async function handleReceiptFileChange(index, event) {
    const input = event.target;
    const file = input.files?.[0];
    input.value = "";
    if (!file) return;

    if (file.size > 10 * 1024 * 1024) {
        setErrors([`Ukuran file Nota #${index + 1} melebihi batas maksimal 10 MB.`], null);
        return;
    }

    const item = receipts.value[index];
    if (item.previewUrl) {
        URL.revokeObjectURL(item.previewUrl);
    }

    // Show preview immediately so GPS latency never leaves mobile users staring at an empty dropbox
    item.file = file;
    item.originalFile = file;
    item.originalChecksum = null;
    item.previewUrl = file.type.startsWith("image/") ? URL.createObjectURL(file) : null;
    item.gpsData = null;
    item.ocrMessage = "";
    item.ocrError = false;

    computeFileSha256(file).then((hash) => {
        if (item.originalFile === file) {
            item.originalChecksum = hash;
        }
    });

    const nowIso = new Date().toISOString();

    if (navigator.geolocation && file.type.startsWith("image/")) {
        item.gpsLoading = true;
        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                const coords = {
                    latitude: pos.coords.latitude,
                    longitude: pos.coords.longitude,
                    accuracy: pos.coords.accuracy,
                    captured_at: nowIso,
                };
                const stamped = await addWatermarkToImage(file, coords, item.merchant);
                applyStampedFile(index, file, stamped, coords);
            },
            async () => {
                const coords = { latitude: null, longitude: null, accuracy: null, captured_at: nowIso };
                const stamped = await addWatermarkToImage(file, coords, item.merchant);
                applyStampedFile(index, file, stamped, coords);
            },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
        );
    } else if (file.type.startsWith("image/")) {
        item.gpsLoading = true;
        const coords = { latitude: null, longitude: null, accuracy: null, captured_at: nowIso };
        const stamped = await addWatermarkToImage(file, coords, item.merchant);
        applyStampedFile(index, file, stamped, coords);
    } else {
        item.gpsData = { latitude: null, longitude: null, accuracy: null, captured_at: nowIso };
        item.gpsLoading = false;
    }
}

async function runReceiptOcr(index) {
    const item = receipts.value[index];
    const sourceFile = item?.originalFile || item?.file;
    if (!item || !sourceFile || !sourceFile.type.startsWith("image/")) return;

    item.ocrLoading = true;
    item.ocrProgress = 0;
    item.ocrMessage = "";
    item.ocrError = false;

    try {
        const result = await scanReceiptImage(sourceFile, form.claim_type, (pct) => {
            item.ocrProgress = pct;
        });

        const filled = [];
        if (result.merchant && !item.merchant) {
            item.merchant = result.merchant;
            filled.push(`Toko: ${result.merchant}`);
        }
        if (result.amount && !item.amount) {
            item.amount = result.amount;
            filled.push(`Rp ${formatNumber(result.amount)}`);
        }
        if (result.transaction_date) {
            item.transaction_date = result.transaction_date;
            filled.push(`Tgl: ${result.transaction_date}`);
        }
        if (form.claim_type === "BBM" && result.fuel_liter && !form.fuel_liter) {
            form.fuel_liter = result.fuel_liter;
            filled.push(`${result.fuel_liter} L`);
        }

        if (filled.length > 0) {
            item.ocrMessage = `OCR selesai (akurasi ${result.confidence}%): ${filled.join(" • ")}. Periksa kembali sebelum mengajukan.`;
        } else {
            item.ocrMessage = `OCR selesai (akurasi ${result.confidence}%), tetapi field belum terdeteksi otomatis. Silakan lengkapi manual.`;
        }
    } catch {
        item.ocrError = true;
        item.ocrMessage = "Gagal memindai teks struk. Pastikan koneksi tersedia saat muat pertama atau isi manual.";
    } finally {
        item.ocrLoading = false;
    }
}

function removeReceiptFile(index) {
    const item = receipts.value[index];
    if (!item) return;
    if (item.previewUrl) {
        URL.revokeObjectURL(item.previewUrl);
    }
    item.file = null;
    item.originalFile = null;
    item.originalChecksum = null;
    item.previewUrl = null;
    item.gpsData = null;
    item.gpsLoading = false;
    item.ocrMessage = "";
    item.ocrError = false;
}

function formatFileSize(bytes) {
    if (!bytes) return "0 B";
    const k = 1024;
    const sizes = ["B", "KB", "MB"];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return (bytes / Math.pow(k, i)).toFixed(1) + " " + sizes[i];
}

function clearErrors() {
    formErrors.value = [];
    Object.keys(fieldErrors).forEach((k) => delete fieldErrors[k]);
}

function setErrors(errors, firstElementId) {
    formErrors.value = errors;
    nextTick(() => {
        const el = (firstElementId && document.getElementById(firstElementId)) || document.getElementById("claim-form-error");
        if (el) {
            el.scrollIntoView({ behavior: "smooth", block: "center" });
            if (typeof el.focus === "function" && firstElementId) {
                el.focus({ preventScroll: true });
            }
        }
    });
}

function validateForm() {
    clearErrors();
    const errors = [];
    let firstElementId = null;
    const flag = (key, msg, elId) => {
        fieldErrors[key] = true;
        errors.push(msg);
        if (!firstElementId) firstElementId = elId;
    };

    if (!form.claim_type) {
        flag("claim_type", "Pilih kategori klaim reimbursement.", "claim-type-label");
    }
    if (!form.claim_date) {
        flag("claim_date", "Tanggal klaim wajib diisi.", "claim-date");
    }
    if (!form.description || !form.description.trim()) {
        flag("description", "Keperluan / rute klaim wajib diisi.", "claim-description");
    }

    if (form.claim_type === "BBM") {
        if (!form.vehicle_id) {
            flag("vehicle_id", vehicles.value.length === 0 ? "Belum ada kendaraan dinas yang ditugaskan kepada Anda." : "Pilih kendaraan dinas operasional.", "claim-vehicle");
        }
        if (
            form.current_odometer_km !== null &&
            form.last_odometer_km !== null &&
            Number(form.current_odometer_km) < Number(form.last_odometer_km)
        ) {
            flag("current_odometer_km", "KM Nota Sekarang tidak boleh lebih kecil dari KM Terakhir.", "current-odometer");
        }
        if (!form.distance_km || form.distance_km <= 0) {
            const targetId = showLastOdometerInput.value ? "distance-km" : "current-odometer";
            flag("distance_km", "Masukkan KM Nota Sekarang yang lebih besar dari KM Terakhir.", targetId);
        }
        if (!form.fuel_liter || form.fuel_liter <= 0) {
            flag("fuel_liter", "Isi jumlah bensin terisi (liter) sesuai nota SPBU.", "fuel-liter");
        }
    }

    if (receipts.value.length === 0) {
        errors.push("Lampirkan minimal 1 nota transaksi.");
        if (!firstElementId) firstElementId = "receipts-section";
    }

    receipts.value.forEach((r, i) => {
        if (r.gpsLoading) {
            errors.push(`Nota #${i + 1} masih memproses stempel lokasi GPS, tunggu beberapa detik.`);
            if (!firstElementId) firstElementId = "receipts-section";
        }
        if (!r.merchant || !r.merchant.trim()) {
            flag(`receipt_merchant_${i}`, `Nama Toko / Merchant pada Nota #${i + 1} wajib diisi.`, `receipt-merchant-${i}`);
        }
        if (!r.amount || Number(r.amount) <= 0) {
            flag(`receipt_amount_${i}`, `Nominal Rupiah pada Nota #${i + 1} harus lebih dari 0.`, `receipt-amount-${i}`);
        }
        if (!r.transaction_date) {
            flag(`receipt_date_${i}`, `Tanggal transaksi pada Nota #${i + 1} wajib diisi.`, `receipt-date-${i}`);
        }
    });

    if (errors.length > 0) {
        setErrors(errors, firstElementId);
        return false;
    }
    return true;
}

async function submitClaim(directSubmit = true) {
    if (!isOnline.value) {
        await persistOfflineDraft(true);
        setErrors(["Sedang offline. Draf klaim dan lampiran telah diamankan di perangkat. Kirim kembali saat koneksi pulih."], null);
        return;
    }
    if (!validateForm()) return;

    submitting.value = true;
    let createdClaimId = null;
    let finalized = false;

    const claimPayload = {
        claim_type: form.claim_type,
        claim_date: form.claim_date,
        description: form.description,
    };
    if (form.claim_type === "BBM") {
        Object.assign(claimPayload, {
            vehicle_id: form.vehicle_id,
            last_odometer_km: form.last_odometer_km,
            current_odometer_km: form.current_odometer_km,
            distance_km: form.distance_km,
            fuel_liter: form.fuel_liter,
        });
    }

    try {
        // 1. Create claim
        const claimRes = await api.post("/claims", claimPayload);
        const createdClaim = claimRes.data.data;
        createdClaimId = createdClaim?.id || null;

        // 2. Add receipts & upload linked photos
        for (const r of receipts.value) {
            const recRes = await api.post(`/claims/${createdClaim.id}/receipts`, {
                merchant: r.merchant,
                amount: r.amount,
                transaction_date: r.transaction_date,
            });
            const createdReceipt = recRes.data.data;

            if (r.file) {
                const formData = new FormData();
                formData.append("file", r.file);
                formData.append("document_type", "RECEIPT");
                formData.append("claim_receipt_id", createdReceipt.id);
                if (r.originalChecksum) {
                    formData.append("original_checksum_sha256", r.originalChecksum);
                }
                if (r.gpsData?.latitude && r.gpsData?.longitude) {
                    formData.append("latitude", r.gpsData.latitude);
                    formData.append("longitude", r.gpsData.longitude);
                    if (r.gpsData.accuracy) {
                        formData.append("gps_accuracy_meters", r.gpsData.accuracy);
                    }
                    if (r.gpsData.captured_at) {
                        formData.append("captured_at", r.gpsData.captured_at);
                    }
                }
                await api.post(`/claims/${createdClaim.id}/documents`, formData, {
                    headers: { "Content-Type": "multipart/form-data" },
                });
            }
        }

        // 3. Submit to workflow if chosen
        if (directSubmit) {
            await api.post(`/claims/${createdClaim.id}/submit`, {
                notes: "Pengajuan klaim diajukan oleh requester.",
            });
        }

        finalized = true;
        await clearOfflineDraft().catch(() => {});
        router.push(`/claims/${createdClaim.id}`);
    } catch (err) {
        if (createdClaimId && !finalized) {
            await api.delete(`/claims/${createdClaimId}`).catch(() => {});
        }
        const serverErrors = Object.values(err.response?.data?.errors || {}).flat();
        const messages = serverErrors.length > 0
            ? serverErrors
            : [err.response?.data?.message || "Gagal menyimpan klaim."];
        setErrors(messages, null);
    } finally {
        submitting.value = false;
    }
}

function formatNumber(num) {
    return new Intl.NumberFormat("id-ID").format(num || 0);
}

const myAssignedVehicle = computed(() => {
    return vehicles.value.find(
        (v) => v.id === form.vehicle_id && v.assigned_user_id === authStore.user?.id
    );
});

// Only ADMIN receives vehicles of other owners, so only ADMIN needs the owner label
function vehicleOwnerLabel(v) {
    if (!canEditLastOdometer.value) return "";
    if (v.assigned_user_id === authStore.user?.id) return " — ★ [Kendaraan Anda]";
    return v.assigned_user ? ` — [PJ: ${v.assigned_user.name}]` : " — [Pool Umum]";
}

// Keep the selected vehicle inside the list the API returned (stale offline drafts may point to someone else's vehicle)
function ensureOwnedVehicleSelected() {
    if (!vehiclesLoaded.value || vehicles.value.some((v) => v.id === form.vehicle_id)) return;
    const preferred = vehicles.value.find((v) => v.assigned_user_id === authStore.user?.id) || vehicles.value[0];
    form.vehicle_id = preferred ? preferred.id : "";
    if (preferred) {
        onVehicleChange();
    } else {
        form.last_odometer_km = null;
    }
}

async function loadInitialData() {
    vehiclesLoadError.value = "";
    const [vehRes, stdRes] = await Promise.allSettled([
        api.get("/vehicles"),
        api.get("/bbm/standards"),
    ]);

    if (vehRes.status === "fulfilled") {
        vehicles.value = vehRes.value.data.data || [];
        vehiclesLoaded.value = true;
        ensureOwnedVehicleSelected();
    } else {
        vehiclesLoadError.value = "Daftar kendaraan gagal dimuat. Periksa koneksi lalu coba lagi.";
    }

    if (stdRes.status === "fulfilled") {
        bbmStandards.value = stdRes.value.data.data || [];
    }
}

function formatSavedTime(iso) {
    if (!iso) return "";
    return new Date(iso).toLocaleString("id-ID", {
        day: "2-digit",
        month: "short",
        hour: "2-digit",
        minute: "2-digit",
    });
}

async function persistOfflineDraft(showNotice = false) {
    const hasContent = Boolean(form.description?.trim() || form.fuel_liter || form.current_odometer_km || receipts.value.some((r) => r.merchant || r.amount || r.file));
    if (!hasContent) return;
    try {
        await saveOfflineDraft({
            form: { ...form },
            receipts: receipts.value.map((r) => ({
                merchant: r.merchant,
                amount: r.amount,
                transaction_date: r.transaction_date,
                file: r.file || null,
                fileName: r.file?.name || null,
                fileType: r.file?.type || null,
                originalChecksum: r.originalChecksum || null,
                gpsData: r.gpsData ? { ...r.gpsData } : null,
            })),
        });
        if (showNotice) {
            offlineSavedNotice.value = "Draf klaim & foto tersimpan lokal di perangkat.";
        }
    } catch {
        // IndexedDB blocked or full
    }
}

function scheduleOfflineSave() {
    if (draftSaveTimer) window.clearTimeout(draftSaveTimer);
    draftSaveTimer = window.setTimeout(() => persistOfflineDraft(false), 900);
}

watch([form, receipts], scheduleOfflineSave, { deep: true });

function restoreOfflineDraft() {
    const draft = pendingOfflineDraft.value;
    if (!draft) return;
    if (draft.form) {
        Object.assign(form, draft.form);
    }
    if (Array.isArray(draft.receipts) && draft.receipts.length > 0) {
        receipts.value.forEach((r) => {
            if (r.previewUrl) URL.revokeObjectURL(r.previewUrl);
        });
        receipts.value = draft.receipts.map((r) => {
            const restoredFile = r.file instanceof Blob
                ? new File([r.file], r.fileName || "nota.jpg", { type: r.fileType || r.file.type || "image/jpeg" })
                : null;
            return {
                merchant: r.merchant || "",
                amount: r.amount ?? null,
                transaction_date: r.transaction_date || form.claim_date,
                file: restoredFile,
                originalFile: restoredFile,
                originalChecksum: r.originalChecksum || null,
                previewUrl: restoredFile && restoredFile.type.startsWith("image/") ? URL.createObjectURL(restoredFile) : null,
                gpsData: r.gpsData || null,
                gpsLoading: false,
                ocrLoading: false,
                ocrProgress: 0,
                ocrMessage: "",
                ocrError: false,
            };
        });
    }
    pendingOfflineDraft.value = null;
    const restoredVehicleId = form.vehicle_id;
    ensureOwnedVehicleSelected();
    offlineSavedNotice.value = restoredVehicleId && restoredVehicleId !== form.vehicle_id
        ? "Draf offline dipulihkan, tetapi kendaraan pada draf bukan kendaraan Anda sehingga diganti otomatis. Periksa kembali pilihan kendaraan."
        : "Draf offline berhasil dipulihkan.";
}

async function discardOfflineDraft() {
    await clearOfflineDraft().catch(() => {});
    pendingOfflineDraft.value = null;
}

function handleConnectivityChange() {
    isOnline.value = navigator.onLine;
    if (isOnline.value && !vehiclesLoaded.value) {
        loadInitialData();
    }
}

onMounted(async () => {
    window.addEventListener("online", handleConnectivityChange);
    window.addEventListener("offline", handleConnectivityChange);
    try {
        const draft = await loadOfflineDraft();
        if (draft) {
            pendingOfflineDraft.value = draft;
        }
    } catch {
        // ignore
    }
    if (isOnline.value) {
        loadInitialData();
    }
});

onUnmounted(() => {
    window.removeEventListener("online", handleConnectivityChange);
    window.removeEventListener("offline", handleConnectivityChange);
    if (draftSaveTimer) window.clearTimeout(draftSaveTimer);
    receipts.value.forEach((r) => {
        if (r.previewUrl) URL.revokeObjectURL(r.previewUrl);
    });
});
</script>
