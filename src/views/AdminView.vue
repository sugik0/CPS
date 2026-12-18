<template>
  <div class="max-w-7xl mx-auto px-3 sm:px-6 py-4 sm:py-6">

    <!-- ================= 1. FORM INPUT PIN ADMIN ================= -->
    <div v-if="!isUnlocked" class="min-h-[65vh] flex items-center justify-center p-4">
      <div class="bg-white p-6 sm:p-8 rounded-3xl shadow-xl border border-slate-100 max-w-sm w-full text-center space-y-5">

        <div class="w-16 h-16 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center mx-auto text-3xl shadow-2xs">
          🔒
        </div>

        <div>
          <h2 class="text-base font-extrabold text-slate-800">Verifikasi Pengurus</h2>
          <p class="text-xs text-slate-400 mt-0.5">Masukkan PIN untuk membuka akses admin</p>
        </div>

        <form @submit.prevent="handleVerifyPin" class="space-y-4">
          <div>
            <input
              v-model="inputPin"
              type="password"
              maxlength="6"
              placeholder="• • • •"
              class="w-full text-center text-2xl font-black tracking-widest border border-slate-200 rounded-2xl p-3 bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none transition"
              :class="{ 'border-rose-400 bg-rose-50/50': pinError }"
              autofocus
            />
            <p v-if="pinError" class="text-[11px] font-bold text-rose-500 mt-2 animate-bounce">
              ❌ PIN salah, silakan coba lagi!
            </p>
          </div>

          <button
            type="submit"
            :disabled="!inputPin || isVerifyingPin"
            class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-200 disabled:text-slate-400 text-white rounded-xl text-xs font-bold shadow-md transition active:scale-95"
          >
            {{ isVerifyingPin ? 'Memverifikasi...' : 'Masuk Admin' }}
          </button>
        </form>

      </div>
    </div>

    <!-- ================= 2. DASHBOARD ADMIN UNLOCKED ================= -->
    <div v-else class="space-y-5 sm:space-y-6 pb-28">

      <!-- Toast Notification -->
      <transition enter-active-class="animate-in fade-in slide-in-from-top-4 duration-200" leave-active-class="animate-out fade-out slide-out-to-top-4 duration-150">
        <div
          v-if="toast.show"
          class="fixed top-20 right-4 left-4 sm:left-auto sm:w-96 z-50 p-4 rounded-2xl shadow-xl text-xs font-bold flex items-center justify-between transition-all"
          :class="toast.type === 'success' ? 'bg-emerald-600 text-white shadow-emerald-500/20' : 'bg-rose-600 text-white shadow-rose-500/20'"
        >
          <div class="flex items-center gap-2.5">
            <span class="text-base">{{ toast.type === 'success' ? '✅' : '❌' }}</span>
            <span>{{ toast.message }}</span>
          </div>
          <button @click="toast.show = false" type="button" class="text-white/80 hover:text-white font-bold px-1 text-sm">✕</button>
        </div>
      </transition>

      <!-- Komponen Cek Tunggakan -->
      <CekTunggakan
        :tempekList="tempekList"
        :anggotaList="anggotaList"
        :acaraList="acaraList"
        :pembayaranList="pembayaranList"
      />

      <!-- Daftar Acara Aktif -->
      <div class="space-y-3">
        <div class="flex justify-between items-center">
          <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            Daftar Acara Berjalan
          </h3>
          <span v-if="activeAcaraList.length > 0" class="text-xs font-semibold text-indigo-600 bg-indigo-50 px-2.5 py-1 rounded-full border border-indigo-100">
            {{ activeAcaraList.length }} Acara
          </span>
        </div>

        <div v-if="activeAcaraList.length === 0" class="bg-white p-8 rounded-2xl text-center text-slate-400 text-xs border border-slate-100">
          Belum ada acara aktif. Gunakan menu "+" di Navbar atas untuk membuat acara baru.
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
          <CardAcaraAktif
            v-for="ac in activeAcaraList"
            :key="ac?.id"
            :acara="ac"
            :pembayaranList="pembayaranList"
            :totalAnggota="activeAnggotaCount"
            :isAdmin="true"
            @selesaikan="handleSelesaikanAcara"
            @click-card="openDetailAcara"
          />
        </div>
      </div>

      <!-- BAR MELAYANG DI BAWAH KHUSUS INPUT BAYAR RAPEL -->
      <div class="fixed bottom-4 left-3 right-3 sm:left-1/2 sm:-translate-x-1/2 sm:max-w-md z-40">
        <button
          @click="showModalBayar = true"
          type="button"
          class="w-full py-3.5 px-6 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-2xl shadow-xl hover:shadow-2xl text-sm font-black transition-all transform active:scale-95 flex items-center justify-center gap-2.5 border border-emerald-400/30"
        >
          <span class="text-lg">📝</span>
          <span>INPUT BAYAR RAPEL ANGGOTA</span>
        </button>
      </div>

      <!-- SEMUA MODAL ADMIN -->
      <ModalWaStatus :show="showModalWa" @close="showModalWa = false" />
      <ModalKelolaAnggota :show="showModalKelola" :tempekList="tempekList" :anggotaList="anggotaList" @close="showModalKelola = false" @refresh="loadData" />
      <ModalTambahAcara :show="showModalAcara" :anggotaList="anggotaList" :tempekList="tempekList" :submitting="isCreatingAcara" @close="showModalAcara = false" @submit="handleCreateAcara" />
      <ModalDetailAcara :show="showModalDetail" :acara="selectedAcaraDetail" :tempekList="tempekList" :anggotaList="anggotaList" :pembayaranList="pembayaranList" :isAdmin="true" @close="closeDetailAcara" @refresh="loadData" />
      <ModalLaporan :show="showModalLaporan" @close="showModalLaporan = false" />
      <ModalBayarRapel
        :show="showModalBayar"
        :loading="isProcessingBayar"
        :tempekList="tempekList"
        :anggotaList="anggotaList"
        :acaraList="acaraList"
        :pembayaranList="pembayaranList"
        @close="showModalBayar = false"
        @submit="handleBayarRapel"
        @refresh="loadData"
      />

    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import cpsApi from '@/api/cps';
import CardAcaraAktif from '@/components/CardAcaraAktif.vue';
import ModalTambahAcara from '@/components/ModalTambahAcara.vue';
import ModalBayarRapel from '@/components/ModalBayarRapel.vue';
import ModalDetailAcara from '@/components/ModalDetailAcara.vue';
import ModalKelolaAnggota from '@/components/ModalKelolaAnggota.vue';
import ModalWaStatus from '@/components/ModalWaStatus.vue';
import ModalLaporan from '@/components/ModalLaporan.vue';
import CekTunggakan from '@/components/CekTunggakan.vue';
import { useAdmin } from '@/composables/useAdmin';

// Ambil state dan fungsi terpusat dari composable useAdmin
const {
  isUnlocked,
  showModalWa,
  showModalKelola,
  showModalAcara,
  showModalBayar,
  showModalLaporan,
  verifyPin
} = useAdmin();

const inputPin = ref('');
const pinError = ref(false);
const isVerifyingPin = ref(false);
const isCreatingAcara = ref(false);
const isProcessingBayar = ref(false);
const isLoadingData = ref(false);

// State Modal Detail Acara
const showModalDetail = ref(false);
const selectedAcaraId = ref(null);
const selectedAcaraDetail = computed(() =>
  (acaraList.value || []).find((a) => String(a?.id) === String(selectedAcaraId.value)) || null
);

const handleVerifyPin = async () => {
  if (isVerifyingPin.value) return;
  isVerifyingPin.value = true;
  try {
    const success = await verifyPin(inputPin.value);
    if (success) {
      pinError.value = false;
      inputPin.value = '';
    } else {
      pinError.value = true;
      inputPin.value = '';
    }
  } finally {
    isVerifyingPin.value = false;
  }
};

// Data State
const tempekList = ref([]);
const anggotaList = ref([]);
const acaraList = ref([]);
const pembayaranList = ref([]);

// System Toast Notification
const toast = ref({ show: false, type: 'success', message: '' });
let toastTimer = null;
const showToast = (message, type = 'success') => {
  if (toastTimer) clearTimeout(toastTimer);
  toast.value = { show: true, type, message };
  toastTimer = setTimeout(() => { toast.value.show = false; }, 3500);
};

const loadData = async () => {
  if (!isUnlocked.value || isLoadingData.value) return;
  isLoadingData.value = true;
  try {
    const res = await cpsApi.getAdminInitData();
    if (res.data?.status === 'success' && res.data?.data) {
      tempekList.value = res.data.data.tempekList || [];
      anggotaList.value = res.data.data.anggotaList || [];
      acaraList.value = res.data.data.acaraList || [];
      pembayaranList.value = res.data.data.pembayaranList || [];
    } else if (isUnlocked.value) {
      showToast(res.data?.message || 'Gagal memuat data dashboard admin.', 'error');
    }
  } catch (err) {
    console.error('Gagal ambil data API:', err);
    if (isUnlocked.value) {
      showToast('Gagal terhubung ke server saat memuat data.', 'error');
    }
  } finally {
    isLoadingData.value = false;
  }
};

watch(isUnlocked, (newVal) => {
  if (newVal) loadData();
}, { immediate: true });

const activeAnggotaCount = computed(() =>
  (anggotaList.value || []).filter((a) => a && (!a.status || a.status === 'aktif')).length
);

const activeAcaraList = computed(() =>
  (acaraList.value || []).filter(a => a && a.status === 'aktif')
);

const openDetailAcara = (acara) => {
  selectedAcaraId.value = acara?.id ?? null;
  showModalDetail.value = true;
};

const closeDetailAcara = () => {
  showModalDetail.value = false;
  selectedAcaraId.value = null;
};

const handleCreateAcara = async (payload) => {
  if (isCreatingAcara.value) return;
  isCreatingAcara.value = true;
  try {
    const res = await cpsApi.createAcara(payload);
    if (res.data && res.data.status === 'success') {
      showToast(res.data.message || 'Acara baru berhasil dibuat!', 'success');
      showModalAcara.value = false;
      loadData();
    } else {
      showToast(res.data?.message || 'Gagal membuat acara baru.', 'error');
    }
  } catch (err) {
    showToast('Terjadi kesalahan koneksi saat membuat acara.', 'error');
  } finally {
    isCreatingAcara.value = false;
  }
};

const handleBayarRapel = async (payload) => {
  if (isProcessingBayar.value) return;
  isProcessingBayar.value = true;
  try {
    const res = await cpsApi.bayarRapel(
      payload.anggota_id,
      payload.acara_ids || [],
      payload.cicilan || [],
      payload.metode || 'tunai',
      payload.tgl_bayar || null
    );
    if (res.data && res.data.status === 'success') {
      showToast(res.data.message || 'Pembayaran berhasil dicatat & struk WA terproses!', 'success');
      showModalBayar.value = false;
      loadData();
    } else {
      showToast(res.data?.message || 'Gagal menyimpan pembayaran.', 'error');
    }
  } catch (err) {
    showToast('Terjadi kesalahan koneksi saat menyimpan pembayaran.', 'error');
  } finally {
    isProcessingBayar.value = false;
  }
};

const handleSelesaikanAcara = async (acaraId) => {
  const targetAcara = (acaraList.value || []).find((a) => String(a?.id) === String(acaraId));
  const pesanConfirm = targetAcara?.kategori === 'Iuran Wajib'
    ? 'Yakin ingin menutup dan mengarsipkan tagihan Iuran Wajib ini? Acara akan dipindahkan dari daftar aktif.'
    : 'Yakin ingin menyelesaikan acara ini dan menyerahkan dana? Acara akan diarsip dari daftar aktif.';

  if (confirm(pesanConfirm)) {
    try {
      const res = await cpsApi.selesaikanAcara(acaraId);
      if (res.data && res.data.status === 'success') {
        showToast('Acara berhasil diselesaikan & diarsip!', 'success');
        loadData();
      } else {
        showToast(res.data?.message || 'Gagal menyelesaikan acara.', 'error');
      }
    } catch (err) {
      showToast('Terjadi kesalahan saat menyelesaikan acara.', 'error');
    }
  }
};

onUnmounted(() => {
  if (toastTimer) {
    clearTimeout(toastTimer);
    toastTimer = null;
  }
});
</script>