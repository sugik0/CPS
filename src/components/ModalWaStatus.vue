<template>
  <div v-if="show" class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl space-y-4 text-center">
      
      <div class="flex justify-between items-center border-b pb-3">
        <h3 class="text-sm font-bold text-slate-800">Status Gateway WhatsApp</h3>
        <button @click="$emit('close')" type="button" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="py-6 text-xs text-slate-400 font-medium">
        Memeriksa koneksi server...
      </div>

      <!-- Terhubung State -->
      <div v-else-if="waState.isConnected" class="space-y-4 py-3">
        <div class="w-14 h-14 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-2xl">
          📱
        </div>
        <div>
          <h4 class="font-extrabold text-slate-800 text-sm">WhatsApp Terhubung!</h4>
          <p class="text-[11px] text-slate-500 mt-0.5">Sistem siap mengirim struk kuitansi otomatis ke anggota.</p>
        </div>
        <button
          @click="handleLogout"
          :disabled="isProcessing"
          type="button"
          class="w-full py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold transition"
        >
          {{ isProcessing ? 'Memutuskan...' : 'Putuskan Koneksi WA' }}
        </button>
      </div>

      <!-- Terputus State (Menampilkan QR Code) -->
      <div v-else class="space-y-3 py-2">
        <div class="w-10 h-10 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto text-lg">
          ⚠️
        </div>
        <div>
          <h4 class="font-bold text-slate-800 text-xs">WhatsApp Belum Terhubung</h4>
          <p class="text-[10px] text-slate-400">Scan QR Code di bawah pakai WhatsApp HP Pengurus</p>
        </div>

        <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 inline-block mx-auto min-h-[180px] flex items-center justify-center">
          <img v-if="waState.qrCode" :src="waState.qrCode" alt="QR Code WA" class="w-44 h-44 rounded-lg shadow-2xs" />
          <span v-else class="text-[10px] text-slate-400 animate-pulse">Menyiapkan QR Code...</span>
        </div>

        <button
          @click="checkStatus"
          :disabled="loading"
          type="button"
          class="w-full py-2 bg-indigo-50 hover:bg-indigo-100 disabled:opacity-50 text-indigo-700 rounded-xl text-xs font-bold transition"
        >
          🔄 Muat Ulang QR
        </button>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, watch, onUnmounted } from 'vue';
import cpsApi from '@/api/cps';

const props = defineProps({ show: Boolean });
const emit = defineEmits(['close']);

const loading = ref(false);
const isProcessing = ref(false);
const waState = ref({ isConnected: false, qrCode: '' });
let intervalId = null;
let isChecking = false;

const stopPolling = () => {
  if (intervalId) {
    clearInterval(intervalId);
    intervalId = null;
  }
};

const checkStatus = async () => {
  if (isChecking) return;
  isChecking = true;
  try {
    const res = await cpsApi.getWaStatus();
    let data = res.data;

    // Antisipasi jika data dari PHP masih berbentuk string JSON
    if (typeof data === 'string') {
      try { data = JSON.parse(data); } catch (e) {}
    }

    if (data) {
      waState.value.isConnected = Boolean(data.isConnected);
      waState.value.qrCode = data.qrCode || '';
      if (waState.value.isConnected) {
        stopPolling();
      }
    }
  } catch (err) {
    console.error('Gagal mengambil status WA:', err);
    waState.value.isConnected = false;
    waState.value.qrCode = '';
  } finally {
    isChecking = false;
    loading.value = false;
  }
};

const handleLogout = async () => {
  if (isProcessing.value) return;
  if (confirm('Yakin ingin memutuskan koneksi WA dari sistem?')) {
    isProcessing.value = true;
    try {
      await cpsApi.logoutWa();
      await checkStatus();
    } catch (err) {
      console.error('Gagal memutuskan koneksi WA:', err);
      alert('Gagal terhubung ke server saat memutuskan koneksi WA.');
    } finally {
      isProcessing.value = false;
    }
  }
};

watch(() => props.show, (newVal) => {
  if (newVal) {
    stopPolling();
    loading.value = true;
    checkStatus();
    // Auto refresh status setiap 3 detik saat modal terbuka untuk mengecek hasil scan QR
    intervalId = setInterval(checkStatus, 3000);
  } else {
    stopPolling();
  }
});

onUnmounted(() => {
  stopPolling();
});
</script>