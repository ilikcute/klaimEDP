<template>
  <div class="space-y-6 max-w-5xl mx-auto pb-24 sm:pb-12">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-slate-600 mb-1">
          <router-link to="/users" class="hover:text-indigo-600 transition">Pengguna</router-link>
          <span aria-hidden="true">/</span>
          <span class="text-indigo-600">Tambah Pengguna Baru</span>
        </nav>
        <h1 class="text-xl font-black text-slate-900 tracking-tight">
          Tambah Pengguna &amp; Tentukan Hak Akses
        </h1>
        <p class="text-xs text-slate-600 mt-0.5">
          Buat akun pengguna baru dan tentukan halaman serta fitur apa saja yang diizinkan untuk diakses
        </p>
      </div>

      <router-link
        to="/users"
        class="w-full sm:w-auto min-h-[44px] sm:min-h-0 inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs shadow-xs transition"
      >
        <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
        </svg>
        <span>Kembali ke Daftar Pengguna</span>
      </router-link>
    </div>

    <!-- Error Alert if any -->
    <div v-if="errorMessage" role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold flex items-center justify-between">
      <span>{{ errorMessage }}</span>
      <button type="button" @click="errorMessage = ''" aria-label="Tutup pesan error" class="text-rose-600 hover:text-rose-800 font-bold">✕</button>
    </div>

    <form @submit.prevent="submitForm" class="space-y-6">
      <!-- Section 1: Data Profil & Kredensial -->
      <div class="bg-white p-4 sm:p-6 rounded-3xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100">
          <span aria-hidden="true" class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 font-bold flex items-center justify-center text-sm">
            👤
          </span>
          <div>
            <h2 class="font-bold text-sm text-slate-900">1. Data Akun &amp; Login Pengguna</h2>
            <p class="text-[11px] text-slate-600">Informasi identitas dasar dan akun login</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
          <div>
            <label for="create-name" class="block font-bold text-xs text-slate-700 mb-1.5">Nama Lengkap Pengguna *</label>
            <input
              id="create-name"
              v-model="form.name"
              type="text"
              required
              placeholder="Contoh: Budi Santoso"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 transition"
            />
          </div>

          <div>
            <label for="create-email" class="block font-bold text-xs text-slate-700 mb-1.5">Alamat Email Resmi (Login) *</label>
            <input
              id="create-email"
              v-model="form.email"
              type="email"
              required
              placeholder="nama@indomaret.co.id"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 font-mono transition"
            />
          </div>

          <div>
            <label for="create-nik" class="block font-bold text-xs text-slate-700 mb-1.5">
              NIK (Nomor Induk Karyawan)
            </label>
            <input
              id="create-nik"
              v-model="form.nik"
              type="text"
              placeholder="Contoh: EDP-1005"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 font-mono transition"
            />
          </div>

          <div>
            <label for="create-wilayah" class="block font-bold text-xs text-slate-700 mb-1.5">
              Wilayah Penugasan / Area
            </label>
            <input
              id="create-wilayah"
              v-model="form.wilayah"
              type="text"
              placeholder="Contoh: Jakarta Barat / Cabang Surabaya"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 transition"
            />
          </div>

          <div>
            <label for="create-phone" class="block font-bold text-xs text-slate-700 mb-1.5">
              No. WhatsApp (Notifikasi)
            </label>
            <input
              id="create-phone"
              v-model="form.phone"
              type="tel"
              placeholder="Contoh: 081234567890"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 font-mono transition"
            />
          </div>

          <div>
            <label for="create-telegram" class="block font-bold text-xs text-slate-700 mb-1.5">
              Telegram Chat ID (Opsional)
            </label>
            <input
              id="create-telegram"
              v-model="form.telegram_chat_id"
              type="text"
              placeholder="Contoh: 123456789"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 font-mono transition"
            />
          </div>

          <div>
            <label for="create-role" class="block font-bold text-xs text-slate-700 mb-1.5">Role Jabatan Utama *</label>
            <select
              id="create-role"
              v-model="form.role"
              required
              @change="onRoleChange"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-white font-semibold text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-indigo-500 transition"
            >
              <option v-for="r in roles" :key="r.name" :value="r.name">
                {{ r.display_name }} ({{ r.name }})
              </option>
            </select>
          </div>

          <div>
            <label for="create-password" class="block font-bold text-xs text-slate-700 mb-1.5">Kata Sandi (Password) *</label>
            <input
              id="create-password"
              v-model="form.password"
              type="password"
              autocomplete="new-password"
              required
              minlength="8"
              placeholder="Minimal 8 karakter (huruf dan angka)"
              class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-hidden focus:ring-2 focus:ring-indigo-500 transition"
            />
          </div>
        </div>

        <div class="pt-2 flex items-center gap-2">
          <input
            v-model="form.is_active"
            type="checkbox"
            id="create_is_active"
            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4"
          />
          <label for="create_is_active" class="font-bold text-xs text-slate-700 cursor-pointer">
            Akun Aktif (Dapat langsung login dan mengakses sistem)
          </label>
        </div>
      </div>

      <!-- Section 2: Hak Akses Halaman & Fitur -->
      <div class="bg-white p-4 sm:p-6 rounded-3xl border border-slate-200/80 shadow-xs space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
          <div class="flex items-center gap-2.5">
            <span aria-hidden="true" class="w-8 h-8 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 font-bold flex items-center justify-center text-sm">
              🔑
            </span>
            <div>
              <h2 class="font-bold text-sm text-slate-900">2. Hak Akses Halaman &amp; Fitur (Page Permissions)</h2>
              <p class="text-[11px] text-slate-600">
                Pilih halaman dan fitur apa saja yang diizinkan untuk dibuka oleh pengguna ini
              </p>
            </div>
          </div>

          <!-- Quick Action Buttons -->
          <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <button
              type="button"
              @click="applyRoleDefaults"
              class="min-h-[40px] sm:min-h-0 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] transition shadow-xs cursor-pointer"
              title="Terapkan paket izin bawaan sesuai role jabatan yang dipilih"
            >
              ↻ Terapkan Default Role
            </button>
            <button
              type="button"
              @click="selectAllPages"
              class="min-h-[40px] sm:min-h-0 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition cursor-pointer"
            >
              Pilih Semua Halaman
            </button>
            <button
              type="button"
              @click="clearAllPermissions"
              class="min-h-[40px] sm:min-h-0 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] transition cursor-pointer"
            >
              Kosongkan Semua
            </button>
          </div>
        </div>

        <!-- Category A: Page Menu Access -->
        <div class="space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-bold text-slate-800 flex items-center gap-2">
              <span aria-hidden="true" class="w-2 h-2 rounded-full bg-indigo-600"></span>
              <span>Hak Akses Menu Navigasi &amp; Halaman Aplikasi (Page Routing)</span>
            </p>
            <span class="text-[10px] font-mono text-slate-600 font-bold">
              {{ form.permissions.filter(p => p.startsWith('page.')).length }} dipilih
            </span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
            <label
              v-for="p in pagePermissions"
              :key="p.name"
              class="p-3 rounded-2xl border transition flex items-start gap-2.5 cursor-pointer hover:bg-slate-50/80"
              :class="form.permissions.includes(p.name) ? 'border-indigo-500 bg-indigo-50/40 shadow-xs' : 'border-slate-200'"
            >
              <input
                type="checkbox"
                :value="p.name"
                v-model="form.permissions"
                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 mt-0.5 w-4 h-4"
              />
              <div class="min-w-0">
                <p class="font-bold text-xs text-slate-900 leading-tight">
                  {{ p.display_name.replace('Halaman: ', '') }}
                </p>
                <p class="text-[10px] text-slate-600 mt-1 leading-relaxed">
                  {{ p.description }}
                </p>
              </div>
            </label>
          </div>
        </div>

        <!-- Category B: Workflow & Action Permissions -->
        <div class="space-y-3 pt-4 border-t border-slate-100">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-bold text-slate-800 flex items-center gap-2">
              <span aria-hidden="true" class="w-2 h-2 rounded-full bg-violet-600"></span>
              <span>Otorisasi Tindakan Workflow &amp; Manajemen Klaim (Action Permissions)</span>
            </p>
            <span class="text-[10px] font-mono text-slate-600 font-bold">
              {{ form.permissions.filter(p => !p.startsWith('page.')).length }} dipilih
            </span>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
            <label
              v-for="p in actionPermissions"
              :key="p.name"
              class="p-3 rounded-2xl border transition flex items-start gap-2.5 cursor-pointer hover:bg-slate-50/80"
              :class="form.permissions.includes(p.name) ? 'border-violet-500 bg-violet-50/40 shadow-xs' : 'border-slate-200'"
            >
              <input
                type="checkbox"
                :value="p.name"
                v-model="form.permissions"
                class="rounded border-slate-300 text-violet-600 focus:ring-violet-500 mt-0.5 w-4 h-4"
              />
              <div class="min-w-0">
                <p class="font-bold text-xs text-slate-900 leading-tight">
                  {{ p.display_name }}
                </p>
                <p class="text-[10px] text-slate-600 mt-1 leading-relaxed">
                  {{ p.description }}
                </p>
              </div>
            </label>
          </div>
        </div>
      </div>

      <!-- Action Buttons Bar -->
      <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3 pt-2">
        <router-link
          to="/users"
          class="min-h-[44px] sm:min-h-0 inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold text-xs hover:bg-slate-100 transition"
        >
          Batal
        </router-link>

        <button
          type="submit"
          :disabled="isSubmitting"
          class="min-h-[44px] sm:min-h-0 px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-500/20 transition disabled:opacity-50 flex items-center justify-center gap-2 cursor-pointer"
        >
          <svg v-if="isSubmitting" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          <span>{{ isSubmitting ? 'Menyimpan Pengguna...' : 'Simpan Pengguna Baru' }}</span>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '../../api/client';

const router = useRouter();
const roles = ref([]);
const allPermissions = ref([]);
const isSubmitting = ref(false);
const errorMessage = ref('');

const form = reactive({
  name: '',
  email: '',
  nik: '',
  wilayah: '',
  phone: '',
  telegram_chat_id: '',
  password: '',
  role: 'EDP_OPERASIONAL',
  is_active: true,
  permissions: [],
});

const pagePermissions = computed(() => {
  return allPermissions.value.filter(p => p.name.startsWith('page.'));
});

const actionPermissions = computed(() => {
  return allPermissions.value.filter(p => !p.name.startsWith('page.'));
});

async function loadInitialData() {
  try {
    const [resRoles, resPerms] = await Promise.all([
      api.get('/users/roles'),
      api.get('/users/permissions'),
    ]);
    roles.value = resRoles.data.data;
    allPermissions.value = resPerms.data.data;

    // Apply default role permissions initially
    applyRoleDefaults();
  } catch (e) {
    console.error('Failed to load roles and permissions:', e);
  }
}

function onRoleChange() {
  applyRoleDefaults();
}

function applyRoleDefaults() {
  const selectedRoleObj = roles.value.find(r => r.name === form.role);
  if (selectedRoleObj) {
    form.permissions = [...selectedRoleObj.permissions];
  }
}

function selectAllPages() {
  const pagePermNames = pagePermissions.value.map(p => p.name);
  const currentSet = new Set(form.permissions);
  pagePermNames.forEach(p => currentSet.add(p));
  form.permissions = Array.from(currentSet);
}

function clearAllPermissions() {
  form.permissions = [];
}

async function submitForm() {
  isSubmitting.value = true;
  errorMessage.value = '';

  try {
    await api.post('/users', {
      name: form.name,
      email: form.email,
      nik: form.nik || null,
      wilayah: form.wilayah || null,
      phone: form.phone || null,
      telegram_chat_id: form.telegram_chat_id || null,
      password: form.password,
      role: form.role,
      is_active: form.is_active,
      permissions: form.permissions,
    });

    router.push('/users');
  } catch (e) {
    errorMessage.value = e.response?.data?.message || 'Gagal menambahkan pengguna. Silakan periksa kembali data Anda.';
  } finally {
    isSubmitting.value = false;
  }
}

onMounted(() => {
  loadInitialData();
});
</script>
