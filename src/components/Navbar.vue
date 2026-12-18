<template>
  <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-2xs">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-2">
      
      <!-- Logo Identitas -->
      <router-link to="/" class="flex items-center gap-2 shrink-0">
        <div class="w-8 h-8 sm:w-9 sm:h-9 bg-indigo-600 text-white rounded-xl flex items-center justify-center font-black text-sm shadow-2xs">
          SD
        </div>
        <span class="font-black text-sm sm:text-base text-slate-800 tracking-tight hidden sm:inline">Suka Duka</span>
      </router-link>

      <!-- MENU ADMIN JIKA SUDAH UNLOCKED -->
      <div v-if="isAdminPage && isUnlocked" class="flex items-center gap-1.5 overflow-x-auto py-1 no-scrollbar">
        <button
          v-if="!isKasPage"
          @click="showModalLaporan = true"
          type="button"
          class="px-2.5 py-1.5 sm:px-3 sm:py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/80 rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0"
        >
          <span>📊</span>
          <span>Laporan</span>
        </button>

        <button
          v-if="!isKasPage"
          @click="showModalWa = true"
          type="button"
          class="px-2.5 py-1.5 sm:px-3 sm:py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0"
        >
          <span>📱</span>
          <span class="hidden sm:inline">Status</span> WA
        </button>

        <router-link
          v-if="!isKasPage"
          to="/kas"
          class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition inline-flex items-center gap-1.5 shrink-0"
        >
          <span>💼</span>
          <span>Kelola Kas</span>
        </router-link>
        <router-link
          v-else
          to="/admin"
          class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition inline-flex items-center gap-1.5 shrink-0"
        >
          <span>📋</span>
          <span>Dashboard Admin</span>
        </router-link>

        <button
          v-if="!isKasPage"
          @click="showModalKelola = true"
          type="button"
          class="px-2.5 py-1.5 sm:px-3 sm:py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0"
        >
          <span>⚙️</span>
          <span>Kelola</span>
        </button>

        <button
          v-if="!isKasPage"
          @click="showModalAcara = true"
          type="button"
          class="px-2.5 py-1.5 sm:px-3.5 sm:py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0"
        >
          <span>+</span>
          <span>Acara</span>
        </button>

        <button
          @click="lockAdmin"
          type="button"
          class="px-2.5 py-1.5 sm:px-3 sm:py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200/80 rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0"
          title="Kunci Admin"
        >
          <span>🔒</span>
          <span class="hidden sm:inline">Kunci</span>
        </button>

        <router-link
          to="/"
          class="px-2.5 py-1.5 sm:px-3 sm:py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition flex items-center gap-1 shrink-0"
        >
          <span>⬅️</span>
          <span class="hidden sm:inline">Anggota</span>
        </router-link>
      </div>

      <!-- JIKA DI HALAMAN ADMIN TAPI MASIH TERKUNCI -->
      <div v-else-if="isAdminPage" class="flex items-center">
        <router-link
          to="/"
          class="px-3 py-1.5 sm:px-3.5 sm:py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5"
        >
          <span>⬅️</span>
          <span>Ke Halaman Anggota</span>
        </router-link>
      </div>

      <!-- JIKA DI HALAMAN ANGGOTA (PUBLIC) -->
      <div v-else class="flex items-center">
        <router-link
          to="/admin"
          class="px-3 py-1.5 sm:px-3.5 sm:py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200/80 rounded-xl text-xs font-bold transition flex items-center gap-1.5"
        >
          <span>🔑</span>
          <span>Login Admin</span>
        </router-link>
      </div>

    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAdmin } from '@/composables/useAdmin';

const route = useRoute();
const isKasPage = computed(() => route.path.startsWith('/kas'));
const isAdminPage = computed(() => route.path.startsWith('/admin') || isKasPage.value);

const { isUnlocked, showModalWa, showModalKelola, showModalAcara, showModalLaporan, lockAdmin } = useAdmin();
</script>