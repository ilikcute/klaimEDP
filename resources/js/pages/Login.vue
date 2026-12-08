<template>
  <div class="min-h-screen flex items-center justify-center p-4 bg-slate-900">
    <div class="max-w-md w-full">
      <!-- Brand Card -->
      <div class="text-center mb-8">
        <div class="inline-flex w-12 h-12 rounded-xl bg-indigo-600 items-center justify-center text-white text-xl font-bold shadow-xs mb-3" aria-hidden="true">
          K
        </div>
        <h1 class="text-2xl font-bold text-white tracking-tight">
          KlaimEDP
        </h1>
        <p class="text-xs text-slate-300 mt-1 font-medium">
          Sistem Rekap, Tracking & Analisa Klaim / Reimbursement EDP
        </p>
        <p class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider mt-0.5">
          PT. INDOMARCO PRISMATAMA
        </p>
      </div>

      <!-- Login Form Card -->
      <div class="bg-white rounded-2xl p-5 sm:p-8 shadow-lg border border-slate-200/80 space-y-6">
        <div>
          <h2 class="text-lg font-bold text-slate-800 tracking-tight">
            Masuk ke Sistem
          </h2>
          <p class="text-xs text-slate-600 mt-1">
            Gunakan email dan kata sandi akun resmi Anda.
          </p>
        </div>

        <form @submit.prevent="handleLogin" class="space-y-4">
          <div>
            <label for="login-email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
              Email
            </label>
            <input
              id="login-email"
              v-model="email"
              type="email"
              autocomplete="username"
              required
              class="w-full text-sm rounded-xl border border-slate-200 p-3 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
              placeholder="nama@indomaret.co.id"
            />
          </div>

          <div>
            <label for="login-password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5 flex items-center justify-between">
              <span>Password</span>
            </label>
            <input
              id="login-password"
              v-model="password"
              type="password"
              autocomplete="current-password"
              required
              class="w-full text-sm rounded-xl border border-slate-200 p-3 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
              placeholder="••••••••"
            />
          </div>

          <div v-if="errorMessage" role="alert" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-700 font-medium">
            {{ errorMessage }}
          </div>

          <button
            type="submit"
            :disabled="loading"
            class="w-full min-h-[48px] py-3 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm rounded-xl shadow-xs transition flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
          >
            <svg v-if="loading" aria-hidden="true" class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            Masuk Sekarang
          </button>
        </form>

        <div class="pt-4 border-t border-slate-100 text-center">
          <p class="text-[11px] text-slate-600">
            Akses sistem hanya diperuntukkan bagi personel yang memiliki hak otorisasi resmi.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

const router = useRouter();
const authStore = useAuthStore();

const email = ref('');
const password = ref('');
const loading = ref(false);
const errorMessage = ref('');

async function handleLogin() {
  if (!email.value || !password.value) return;

  loading.value = true;
  errorMessage.value = '';
  try {
    await authStore.login(email.value, password.value);
    router.push('/');
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Login gagal. Periksa kembali email dan password Anda.';
  } finally {
    loading.value = false;
  }
}
</script>
