<template>
  <div class="max-w-7xl mx-auto px-3 sm:px-6 py-4 sm:py-6 space-y-5 sm:space-y-6">
    
    <!-- Hero Banner Card -->
    <div class="bg-gradient-to-br from-indigo-900 via-indigo-800 to-slate-900 text-white rounded-2xl p-5 sm:p-6 shadow-lg relative overflow-hidden">
      <div class="relative z-10 space-y-1">
        <span class="text-[10px] sm:text-xs uppercase font-bold tracking-widest text-indigo-300">Transparansi Suka Duka</span>
        <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">Cek Tagihan & Status Tempek</h2>
        <p class="text-xs sm:text-sm text-indigo-200 max-w-xl">Cek tunggakan pribadi Anda di bawah, atau klik kartu acara aktif untuk melihat rincian pelunasan per tempek.</p>
      </div>
    </div>

    <!-- Banner Error API -->
    <div
      v-if="errorMsg"
      class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-2xl text-xs font-bold flex items-center justify-between gap-3"
    >
      <span>❌ {{ errorMsg }}</span>
      <button
        @click="loadData"
        type="button"
        class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold shrink-0 transition"
      >
        Coba Lagi
      </button>
    </div>

    <!-- POSISI 1: Komponen Cek Tunggakan Dipindah ke Atas -->
    <CekTunggakan
      :tempekList="tempekList"
      :anggotaList="anggotaList"
      :acaraList="acaraList"
      :pembayaranList="pembayaranList"
    />

    <!-- POSISI 2: Daftar Acara Aktif (Grid 2 Kolom dengan Container Scrollable) -->
    <div class="space-y-3">
      <div class="flex justify-between items-center">
        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
          <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
          Daftar Acara Aktif Berjalan
        </h3>
        <span v-if="activeAcaraList.length > 0" class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-full border border-indigo-100">
          {{ activeAcaraList.length }} Acara
        </span>
      </div>

      <div v-if="loading" class="bg-white p-6 rounded-2xl text-center text-slate-400 text-xs border border-slate-100">
        Memuat daftar acara aktif...
      </div>

      <div v-else-if="activeAcaraList.length === 0" class="bg-white p-6 rounded-2xl text-center text-slate-400 text-xs border border-slate-100">
        Belum ada acara aktif saat ini.
      </div>

      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        <CardAcaraAktif
          v-for="ac in activeAcaraList"
          :key="ac?.id"
          :acara="ac"
          :pembayaranList="pembayaranList"
          :totalAnggota="activeAnggotaCount"
          :isAdmin="false"
          @click-card="openDetailAcara"
        />
      </div>
    </div>

    <!-- Modal Detail Acara -->
    <ModalDetailAcara
      :show="showModalDetail"
      :acara="selectedAcaraDetail"
      :tempekList="tempekList"
      :anggotaList="anggotaList"
      :pembayaranList="pembayaranList"
      @close="showModalDetail = false"
    />

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import cpsApi from '@/api/cps';
import CardAcaraAktif from '@/components/CardAcaraAktif.vue';
import ModalDetailAcara from '@/components/ModalDetailAcara.vue';
import CekTunggakan from '@/components/CekTunggakan.vue';

const tempekList = ref([]);
const anggotaList = ref([]);
const acaraList = ref([]);
const pembayaranList = ref([]);

const loading = ref(false);
const errorMsg = ref('');

const showModalDetail = ref(false);
const selectedAcaraDetail = ref(null);

const loadData = async () => {
  loading.value = true;
  errorMsg.value = '';
  try {
    const res = await cpsApi.getInitData();
    if (res.data?.status === 'success' && res.data?.data) {
      tempekList.value = res.data.data.tempekList || [];
      anggotaList.value = res.data.data.anggotaList || [];
      acaraList.value = res.data.data.acaraList || [];
      pembayaranList.value = res.data.data.pembayaranList || [];
    } else {
      errorMsg.value = res.data?.message || 'Gagal memuat data iuran.';
    }
  } catch (err) {
    console.error('Gagal memuat data API:', err);
    errorMsg.value = 'Gagal terhubung ke server saat memuat data.';
  } finally {
    loading.value = false;
  }
};

const activeAnggotaCount = computed(() =>
  (anggotaList.value || []).filter((a) => a && (!a.status || a.status === 'aktif')).length
);

const activeAcaraList = computed(() => acaraList.value.filter(a => a && a.status === 'aktif'));

const openDetailAcara = (acara) => {
  selectedAcaraDetail.value = acara;
  showModalDetail.value = true;
};

onMounted(() => loadData());
</script>