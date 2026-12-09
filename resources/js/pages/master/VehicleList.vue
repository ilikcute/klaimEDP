<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 text-xs font-semibold text-indigo-600 mb-1">
          <span>Master Data</span>
          <span aria-hidden="true">/</span>
          <span>Armada Operasional</span>
        </div>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Master Data Kendaraan Dinas
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Kelola armada kendaraan dinas EDP, nomor polisi, dan penugasan langsung ke petugas EDP lapangan
        </p>
      </div>

      <button
        type="button"
        @click="openCreateModal"
        class="w-full sm:w-auto min-h-[44px] sm:min-h-0 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition cursor-pointer"
      >
        <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        <span>Tambah Kendaraan</span>
      </button>
    </div>

    <div
      v-if="pageError"
      role="alert"
      class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3"
    >
      <span>{{ pageError }}</span>
      <button type="button" @click="pageError = ''" aria-label="Tutup pesan error" class="p-1 text-rose-700 hover:text-rose-900 font-bold cursor-pointer">✕</button>
    </div>

    <!-- Filter & Search Controls -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row gap-3 items-center justify-between">
      <div class="relative w-full sm:w-80">
        <input
          v-model="searchQuery"
          type="text"
          aria-label="Cari kode, nama kendaraan, atau nomor polisi"
          placeholder="Cari kode, nama, atau nopol..."
          class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 transition"
        />
        <svg aria-hidden="true" class="w-4 h-4 text-slate-500 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
      </div>

      <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto">
        <select
          v-model="typeFilter"
          aria-label="Filter jenis kendaraan"
          class="flex-1 sm:flex-none min-w-[140px] sm:w-auto px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-700 focus:ring-2 focus:ring-indigo-500 focus:outline-hidden"
        >
          <option value="">Semua Jenis</option>
          <option value="MOTOR">Sepeda Motor</option>
          <option value="CAR">Mobil Operasional</option>
        </select>

        <select
          v-model="statusFilter"
          aria-label="Filter status kendaraan"
          class="flex-1 sm:flex-none min-w-[140px] sm:w-auto px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-700 focus:ring-2 focus:ring-indigo-500 focus:outline-hidden"
        >
          <option value="">Semua Status</option>
          <option value="1">Aktif</option>
          <option value="0">Nonaktif</option>
        </select>

        <button
          type="button"
          @click="fetchData"
          :disabled="isLoading"
          aria-label="Segarkan data kendaraan"
          class="min-h-[44px] min-w-[44px] sm:min-h-0 sm:min-w-0 inline-flex items-center justify-center p-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 transition disabled:opacity-50 shrink-0 cursor-pointer"
          title="Segarkan data"
        >
          <svg aria-hidden="true" class="w-4 h-4" :class="{ 'animate-spin': isLoading }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Desktop Table -->
    <div class="hidden lg:block bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead>
            <tr class="border-b border-slate-100 bg-slate-50/50 text-slate-600 font-bold uppercase text-[10px]">
              <th class="p-4">Kode</th>
              <th class="p-4">Nama Kendaraan &amp; Tipe</th>
              <th class="p-4">Nomor Polisi</th>
              <th class="p-4">EDP Lapangan Terhubung</th>
              <th class="p-4 text-right">KM Awal</th>
              <th class="p-4 text-center">Standar Rasio</th>
              <th class="p-4 text-center">Status</th>
              <th class="p-4 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="isLoading">
              <td colspan="8" class="p-8 text-center text-slate-600">Memuat data armada kendaraan...</td>
            </tr>
            <tr v-else-if="filteredVehicles.length === 0">
              <td colspan="8" class="p-8 text-center text-slate-600">Belum ada data kendaraan dinas terdaftar.</td>
            </tr>
            <tr v-for="v in filteredVehicles" :key="v.id" class="hover:bg-slate-50 transition">
              <td class="p-4 font-mono font-bold text-slate-900">
                <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200">
                  {{ v.code }}
                </span>
              </td>
              <td class="p-4">
                <p class="font-bold text-slate-900">{{ v.name }}</p>
                <p class="text-[10px] text-slate-600 font-medium">
                  {{ v.vehicle_type === 'MOTOR' ? 'Sepeda Motor' : 'Mobil Operasional' }}
                </p>
              </td>
              <td class="p-4 font-mono font-bold text-slate-800 tracking-wider">
                {{ v.plate_number }}
              </td>
              <td class="p-4">
                <div v-if="v.assigned_user" class="flex items-center gap-2">
                  <div class="w-6 h-6 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-[10px] flex items-center justify-center">
                    {{ v.assigned_user.name.charAt(0) }}
                  </div>
                  <div>
                    <p class="font-bold text-slate-900 leading-tight">{{ v.assigned_user.name }}</p>
                    <p class="text-[10px] text-slate-600 font-mono">{{ v.assigned_user.email }}</p>
                  </div>
                </div>
                <span v-else class="text-slate-600 italic text-[11px] bg-slate-100 px-2 py-0.5 rounded-full">
                  Pool Umum (Bebas Dipakai)
                </span>
              </td>
              <td class="p-4 text-right font-mono font-bold text-slate-800 whitespace-nowrap">
                {{ v.initial_odometer_km != null ? `${formatNumber(v.initial_odometer_km)} KM` : '-' }}
              </td>
              <td class="p-4 text-center font-mono font-bold text-indigo-700">
                {{ v.vehicle_type === 'MOTOR' ? '40 KM/L' : '13 KM/L' }}
              </td>
              <td class="p-4 text-center">
                <span
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                  :class="v.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200'"
                >
                  {{ v.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="p-4 text-center">
                <div class="inline-flex items-center gap-1">
                  <button
                    type="button"
                    @click="openEditModal(v)"
                    :aria-label="'Ubah kendaraan ' + v.name"
                    class="p-1.5 rounded-lg hover:bg-slate-100 text-indigo-600 transition"
                    title="Ubah Kendaraan"
                  >
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>
                  <button
                    type="button"
                    @click="confirmDelete(v)"
                    :aria-label="'Hapus kendaraan ' + v.name"
                    class="p-1.5 rounded-lg hover:bg-rose-50 text-rose-600 transition"
                    title="Hapus Kendaraan"
                  >
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Mobile & Tablet Card List -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:hidden gap-3">
      <div v-if="isLoading" class="md:col-span-2 p-8 text-center text-xs text-slate-600 bg-white rounded-2xl border border-slate-200">
        Memuat data armada kendaraan...
      </div>
      <div v-else-if="filteredVehicles.length === 0" class="md:col-span-2 p-8 text-center text-xs text-slate-600 bg-white rounded-2xl border border-slate-200">
        Belum ada data kendaraan dinas terdaftar.
      </div>
      <div
        v-for="v in filteredVehicles"
        :key="`mv-${v.id}`"
        class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs space-y-3"
      >
        <div class="flex items-start justify-between gap-2">
          <div class="min-w-0">
            <div class="flex items-center gap-1.5 flex-wrap">
              <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 font-mono font-bold text-[10px] text-slate-800">{{ v.code }}</span>
              <span class="font-mono font-bold text-xs text-indigo-700">{{ v.plate_number }}</span>
            </div>
            <p class="font-bold text-sm text-slate-900 mt-0.5 truncate">{{ v.name }}</p>
          </div>
          <span
            class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0"
            :class="v.is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200'"
          >
            {{ v.is_active ? 'Aktif' : 'Nonaktif' }}
          </span>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 text-xs bg-slate-50 rounded-xl p-2.5">
          <div class="min-w-0">
            <p class="text-[10px] text-slate-600">EDP Terhubung</p>
            <p v-if="v.assigned_user" class="font-bold text-slate-900 truncate">{{ v.assigned_user.name }}</p>
            <p v-else class="text-slate-600 italic">Pool Umum</p>
          </div>
          <div class="text-right shrink-0">
            <p class="text-[10px] text-slate-600">KM Awal / Rasio</p>
            <p class="font-mono font-bold text-slate-900">
              {{ v.initial_odometer_km != null ? `${formatNumber(v.initial_odometer_km)} KM` : '-' }}
              <span class="text-indigo-700">• {{ v.vehicle_type === 'MOTOR' ? '40' : '13' }} KM/L</span>
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
          <button
            type="button"
            @click="openEditModal(v)"
            class="min-h-[44px] flex-1 px-3 py-2 rounded-xl border border-indigo-200 bg-indigo-50/70 text-indigo-700 font-bold text-xs hover:bg-indigo-100 transition cursor-pointer"
          >
            Ubah Kendaraan
          </button>
          <button
            type="button"
            @click="confirmDelete(v)"
            :aria-label="'Hapus kendaraan ' + v.name"
            class="min-h-[44px] min-w-[44px] px-3 py-2 rounded-xl border border-rose-200 bg-rose-50/70 text-rose-600 font-bold text-xs hover:bg-rose-100 transition cursor-pointer"
          >
            Hapus
          </button>
        </div>
      </div>
    </div>

    <!-- Create / Edit Modal -->
    <div
      v-if="showModal"
      role="dialog"
      aria-modal="true"
      aria-labelledby="vehicle-modal-title"
      @keydown.escape="closeModal"
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/40 backdrop-blur-xs"
    >
      <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-md w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
          <h2 id="vehicle-modal-title" class="font-black text-slate-900 text-sm">
            {{ isEditing ? 'Ubah Data Kendaraan' : 'Tambah Kendaraan Dinas Baru' }}
          </h2>
          <button type="button" @click="closeModal" aria-label="Tutup modal" class="min-h-[44px] min-w-[44px] sm:min-h-0 sm:min-w-0 inline-flex items-center justify-center rounded-xl hover:bg-slate-100 text-slate-600 hover:text-slate-900 p-1 cursor-pointer">
            ✕
          </button>
        </div>

        <form @submit.prevent="saveVehicle" class="space-y-3 text-xs">
          <div v-if="modalError" role="alert" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-semibold">
            {{ modalError }}
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="veh-code" class="block font-bold text-slate-700 mb-1">Kode Kendaraan *</label>
              <input
                id="veh-code"
                ref="codeInputRef"
                v-model="modalForm.code"
                type="text"
                required
                placeholder="Contoh: MTR-03"
                class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 uppercase font-mono"
              />
            </div>

            <div>
              <label for="veh-type" class="block font-bold text-slate-700 mb-1">Jenis Kendaraan *</label>
              <select
                id="veh-type"
                v-model="modalForm.vehicle_type"
                required
                class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 bg-white"
              >
                <option value="MOTOR">Sepeda Motor (40 KM/L)</option>
                <option value="CAR">Mobil Operasional (13 KM/L)</option>
              </select>
            </div>
          </div>

          <div>
            <label for="veh-name" class="block font-bold text-slate-700 mb-1">Nama / Merk Kendaraan *</label>
            <input
              id="veh-name"
              v-model="modalForm.name"
              type="text"
              required
              placeholder="Contoh: Honda Vario 160 EDP 03"
              class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="veh-plate" class="block font-bold text-slate-700 mb-1">Nomor Polisi (Plat) *</label>
              <input
                id="veh-plate"
                v-model="modalForm.plate_number"
                type="text"
                required
                placeholder="Contoh: B 5678 EDP"
                class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 uppercase font-mono tracking-wider"
              />
            </div>

            <div>
              <label for="veh-initial-odo" class="block font-bold text-slate-700 mb-1">KM Awal (Odometer)</label>
              <input
                id="veh-initial-odo"
                v-model.number="modalForm.initial_odometer_km"
                type="number"
                step="0.1"
                min="0"
                placeholder="Contoh: 27527"
                class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 font-mono"
              />
            </div>
          </div>

          <div>
            <label for="veh-user" class="block font-bold text-slate-700 mb-1">Tugaskan ke EDP Lapangan</label>
            <select
              id="veh-user"
              v-model="modalForm.assigned_user_id"
              class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 bg-white"
            >
              <option :value="null">-- Tidak Ada (Pool Umum) --</option>
              <option
                v-for="u in edpUsers"
                :key="u.id"
                :value="u.id"
              >
                {{ u.name }} ({{ u.email }})
              </option>
            </select>
            <p class="text-[10px] text-slate-600 mt-1">
              Petugas ini akan otomatis mendapatkan opsi kendaraan ini saat mengajukan klaim BBM.
            </p>
          </div>

          <div class="flex items-center gap-2 pt-2">
            <input
              v-model="modalForm.is_active"
              type="checkbox"
              id="is_active_veh"
              class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
            />
            <label for="is_active_veh" class="font-medium text-slate-700">Kendaraan Aktif Siap Pakai</label>
          </div>

          <div class="pt-4 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 border-t border-slate-100">
            <button
              type="button"
              @click="closeModal"
              class="min-h-[44px] sm:min-h-0 px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 transition cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="isSaving"
              class="min-h-[44px] sm:min-h-0 px-5 py-2 rounded-xl bg-indigo-600 text-white font-bold hover:bg-indigo-700 transition disabled:opacity-50 cursor-pointer"
            >
              {{ isSaving ? 'Menyimpan...' : 'Simpan Kendaraan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref } from 'vue';
import api from '../../api/client';

const isLoading = ref(true);
const isSaving = ref(false);
const pageError = ref('');
const modalError = ref('');
const vehicles = ref([]);
const edpUsers = ref([]);
const searchQuery = ref('');
const typeFilter = ref('');
const statusFilter = ref('');

const showModal = ref(false);
const isEditing = ref(false);
const editingVehicleId = ref(null);
const codeInputRef = ref(null);
let lastFocusedElement = null;

function closeModal() {
  showModal.value = false;
  if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
    nextTick(() => lastFocusedElement.focus());
  }
}

const modalForm = reactive({
  code: '',
  name: '',
  vehicle_type: 'MOTOR',
  plate_number: '',
  assigned_user_id: null,
  initial_odometer_km: null,
  is_active: true,
});

function formatNumber(num) {
  return new Intl.NumberFormat('id-ID').format(num || 0);
}

const filteredVehicles = computed(() => {
  return vehicles.value.filter(v => {
    const q = searchQuery.value.toLowerCase();
    const matchesSearch = !searchQuery.value ||
      v.code.toLowerCase().includes(q) ||
      v.name.toLowerCase().includes(q) ||
      v.plate_number.toLowerCase().includes(q) ||
      (v.assigned_user?.name && v.assigned_user.name.toLowerCase().includes(q));

    const matchesType = !typeFilter.value || v.vehicle_type === typeFilter.value;
    const matchesStatus = statusFilter.value === '' ||
      (statusFilter.value === '1' ? v.is_active : !v.is_active);

    return matchesSearch && matchesType && matchesStatus;
  });
});

async function fetchData() {
  isLoading.value = true;
  pageError.value = '';
  try {
    const [vehRes, userRes] = await Promise.all([
      api.get('/master/vehicles'),
      api.get('/master/edp-operasional'),
    ]);
    vehicles.value = vehRes.data.data || [];
    edpUsers.value = userRes.data.data || [];
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data kendaraan.';
  } finally {
    isLoading.value = false;
  }
}

function openCreateModal() {
  lastFocusedElement = document.activeElement;
  modalError.value = '';
  isEditing.value = false;
  editingVehicleId.value = null;
  modalForm.code = '';
  modalForm.name = '';
  modalForm.vehicle_type = 'MOTOR';
  modalForm.plate_number = '';
  modalForm.assigned_user_id = null;
  modalForm.initial_odometer_km = null;
  modalForm.is_active = true;
  showModal.value = true;
  nextTick(() => codeInputRef.value?.focus());
}

function openEditModal(v) {
  lastFocusedElement = document.activeElement;
  modalError.value = '';
  isEditing.value = true;
  editingVehicleId.value = v.id;
  modalForm.code = v.code;
  modalForm.name = v.name;
  modalForm.vehicle_type = v.vehicle_type;
  modalForm.plate_number = v.plate_number;
  modalForm.assigned_user_id = v.assigned_user_id;
  modalForm.initial_odometer_km = v.initial_odometer_km != null ? Number(v.initial_odometer_km) : null;
  modalForm.is_active = Boolean(v.is_active);
  showModal.value = true;
  nextTick(() => codeInputRef.value?.focus());
}

async function saveVehicle() {
  isSaving.value = true;
  modalError.value = '';
  const payload = {
    ...modalForm,
    initial_odometer_km: modalForm.initial_odometer_km === '' ? null : modalForm.initial_odometer_km,
  };
  try {
    if (isEditing.value) {
      await api.put(`/master/vehicles/${editingVehicleId.value}`, payload);
    } else {
      await api.post('/master/vehicles', payload);
    }
    closeModal();
    await fetchData();
  } catch (err) {
    modalError.value = err.response?.data?.message || 'Gagal menyimpan kendaraan.';
  } finally {
    isSaving.value = false;
  }
}

async function confirmDelete(v) {
  if (!confirm(`Yakin ingin menghapus kendaraan ${v.name} (${v.plate_number})?`)) return;
  pageError.value = '';
  try {
    await api.delete(`/master/vehicles/${v.id}`);
    await fetchData();
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal menghapus kendaraan.';
  }
}

onMounted(() => {
  fetchData();
});
</script>
