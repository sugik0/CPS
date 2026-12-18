<template>
  <div v-if="show" class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl space-y-4">

      <!-- Header -->
      <div class="flex justify-between items-center border-b border-slate-100 pb-3">
        <div>
          <h3 class="text-base sm:text-lg font-bold text-slate-900">Pengelolaan Tempek & Anggota</h3>
          <p class="text-xs text-slate-500">Tambah, edit, atau atur status keanggotaan & tempek</p>
        </div>
        <button @click="$emit('close')" type="button" class="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-100">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- Spanduk Notifikasi (Toast Alert) -->
      <transition enter-active-class="animate-in fade-in slide-in-from-top-2 duration-200" leave-active-class="animate-out fade-out slide-out-to-top-2 duration-150">
        <div
          v-if="notification.show"
          class="sticky top-0 z-10 p-3.5 rounded-xl text-xs font-bold flex items-center justify-between shadow-sm transition-all"
          :class="notification.type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200'"
        >
          <div class="flex items-center gap-2">
            <span class="text-sm">{{ notification.type === 'success' ? '✅' : '❌' }}</span>
            <span>{{ notification.message }}</span>
          </div>
          <button @click="closeNotification" type="button" class="text-slate-400 hover:text-slate-600 font-bold px-1">✕</button>
        </div>
      </transition>

      <!-- Tab Switcher -->
      <div class="flex bg-slate-100 p-1 rounded-xl text-xs font-bold">
        <button
          @click="activeTab = 'anggota'"
          type="button"
          class="flex-1 py-2 rounded-lg transition"
          :class="activeTab === 'anggota' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
        >
          👤 Kelola Anggota ({{ activeAnggotaCount }}<template v-if="nonActiveAnggotaCount > 0">/{{ anggotaList?.length || 0 }}</template>)
        </button>
        <button
          @click="activeTab = 'tempek'"
          type="button"
          class="flex-1 py-2 rounded-lg transition"
          :class="activeTab === 'tempek' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
        >
          🏘️ Kelola Tempek ({{ tempekList?.length || 0 }})
        </button>
      </div>

      <!-- TAB 1: KELOLA ANGGOTA -->
      <div v-if="activeTab === 'anggota'" class="space-y-4">
        <!-- Form Tambah/Edit Anggota -->
        <form @submit.prevent="saveAnggota" class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100 space-y-3">
          <h4 class="text-xs font-bold text-indigo-900 uppercase tracking-wider flex items-center justify-between">
            <span>{{ editAnggotaId ? '✏️ Edit Data Anggota' : '➕ Tambah Anggota Baru' }}</span>
            <span v-if="editAnggotaId" class="text-[10px] text-amber-600 font-bold bg-amber-100 px-2 py-0.5 rounded-full">Mode Edit</span>
          </h4>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Tempek</label>
              <select v-model="formAnggota.tempek_id" required :disabled="isSubmitting" class="w-full border rounded-xl p-2.5 text-xs font-medium bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <option value="">-- Pilih Tempek --</option>
                <option v-for="t in (tempekList || [])" :key="t?.id" :value="String(t?.id)">{{ t?.nama_tempek }}</option>
              </select>
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Anggota</label>
              <input v-model="formAnggota.nama" required :disabled="isSubmitting" type="text" placeholder="mis: KD ARIANA" class="w-full border rounded-xl p-2.5 text-xs font-medium bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">No. HP / WA</label>
              <input v-model="formAnggota.no_hp" :disabled="isSubmitting" type="text" placeholder="mis: 081234567890" class="w-full border rounded-xl p-2.5 text-xs font-medium bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
            </div>
          </div>

          <div class="flex gap-2 justify-end pt-1">
            <button v-if="editAnggotaId" @click="resetFormAnggota" :disabled="isSubmitting" type="button" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg text-xs font-bold transition">Batal Edit</button>
            <button type="submit" :disabled="isSubmitting" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-lg text-xs font-bold shadow-2xs flex items-center gap-2 transition">
              <svg v-if="isSubmitting" class="animate-spin h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
              <span>{{ isSubmitting ? 'Menyimpan...' : (editAnggotaId ? 'Simpan Perubahan' : 'Tambah Anggota') }}</span>
            </button>
          </div>
        </form>

        <!-- Search & Filter Status -->
        <div class="space-y-2">
          <input v-model="searchAnggota" type="text" placeholder="🔍 Cari nama, tempek, atau no. HP..." class="w-full border border-slate-200 rounded-xl p-2.5 text-xs font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none" />

          <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
            <button
              @click="statusFilter = 'aktif'"
              type="button"
              class="px-3 py-1.5 rounded-lg border transition"
              :class="statusFilter === 'aktif' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
            >
              Aktif ({{ activeAnggotaCount }})
            </button>
            <button
              @click="statusFilter = 'nonaktif_meninggal'"
              type="button"
              class="px-3 py-1.5 rounded-lg border transition"
              :class="statusFilter === 'nonaktif_meninggal' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
            >
              Nonaktif / Meninggal ({{ nonActiveAnggotaCount }})
            </button>
            <button
              @click="statusFilter = 'semua'"
              type="button"
              class="px-3 py-1.5 rounded-lg border transition"
              :class="statusFilter === 'semua' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
            >
              Semua ({{ anggotaList?.length || 0 }})
            </button>
          </div>
        </div>

        <!-- Daftar Anggota (Tanpa Tombol Hapus) -->
        <div class="max-h-60 overflow-y-auto space-y-2 pr-1">
          <div
            v-if="filteredAnggotaList.length === 0"
            class="p-4 text-center text-xs text-slate-400 font-medium bg-slate-50 border border-dashed border-slate-200 rounded-xl"
          >
            Tidak ada anggota yang sesuai pencarian/filter.
          </div>

          <div
            v-for="a in filteredAnggotaList"
            :key="a?.id"
            class="flex justify-between items-center gap-2 p-2.5 border rounded-xl text-xs transition"
            :class="getStatusAnggota(a) === 'aktif' ? 'bg-white border-slate-200 hover:border-slate-300' : 'bg-slate-50 border-slate-200/80'"
          >
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-1.5">
                <p class="font-bold truncate" :class="getStatusAnggota(a) === 'aktif' ? 'text-slate-800' : 'text-slate-500'">
                  {{ a?.nama }}
                </p>
                <span
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                  :class="badgeStatusAnggota(getStatusAnggota(a))"
                >
                  {{ labelStatusAnggota(getStatusAnggota(a)) }}
                </span>
              </div>

              <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[10px] text-slate-500 mt-0.5">
                <span class="text-indigo-600 font-semibold">{{ getTempekName(a?.tempek_id) }}</span>
                <span>•</span>
                <span :class="a?.no_hp ? 'text-slate-600 font-medium' : 'text-amber-600 font-semibold italic'">
                  {{ a?.no_hp ? '📱 ' + a?.no_hp : '⚠️ WA Belum Diisi' }}
                </span>
              </div>

              <p
                v-if="getStatusAnggota(a) !== 'aktif' && (a?.tgl_nonaktif || a?.catatan_status)"
                class="text-[10px] text-slate-500 mt-0.5"
              >
                <span v-if="a?.tgl_nonaktif">Sejak {{ formatTanggalIndo(a.tgl_nonaktif) }}</span>
                <span v-if="a?.tgl_nonaktif && a?.catatan_status"> · </span>
                <span v-if="a?.catatan_status">{{ a.catatan_status }}</span>
              </p>
            </div>

            <div class="flex gap-1 shrink-0">
              <button
                @click="startEditAnggota(a)"
                :disabled="isSubmitting"
                type="button"
                class="px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-lg font-bold text-[10px] transition"
              >
                Edit
              </button>
              <button
                @click="bukaModalStatus(a)"
                :disabled="isSubmitting"
                type="button"
                class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg font-bold text-[10px] transition"
              >
                Status
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 2: KELOLA TEMPEK -->
      <div v-else class="space-y-4">
        <!-- Form Tambah/Edit Tempek -->
        <form @submit.prevent="saveTempek" class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100 space-y-3">
          <h4 class="text-xs font-bold text-indigo-900 uppercase tracking-wider flex items-center justify-between">
            <span>{{ editTempekId ? '✏️ Edit Nama Tempek' : '➕ Tambah Tempek Baru' }}</span>
            <span v-if="editTempekId" class="text-[10px] text-amber-600 font-bold bg-amber-100 px-2 py-0.5 rounded-full">Mode Edit</span>
          </h4>
          <div class="flex gap-2">
            <input v-model="formTempek.nama_tempek" required :disabled="isSubmitting" type="text" placeholder="mis: Tempek Biaung" class="flex-1 border rounded-xl p-2.5 text-xs font-medium bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
            <button v-if="editTempekId" @click="resetFormTempek" :disabled="isSubmitting" type="button" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition">Batal</button>
            <button type="submit" :disabled="isSubmitting" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-2xs flex items-center gap-2 transition">
              <svg v-if="isSubmitting" class="animate-spin h-3.5 w-3.5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
              <span>{{ isSubmitting ? '...' : (editTempekId ? 'Simpan' : 'Tambah') }}</span>
            </button>
          </div>
        </form>

        <!-- Daftar Tempek -->
        <div class="max-h-60 overflow-y-auto space-y-2 pr-1">
          <div v-for="t in tempekList" :key="t?.id" class="flex justify-between items-center gap-2 p-3 bg-white border border-slate-200 rounded-xl text-xs hover:border-slate-300 transition">
            <div class="min-w-0">
              <p class="font-bold text-slate-800 truncate">{{ t?.nama_tempek }}</p>
              <p class="text-[10px] text-slate-500 mt-0.5">{{ countAnggotaTempek(t?.id) }} anggota terdaftar</p>
            </div>
            <div class="flex gap-1 shrink-0">
              <button @click="startEditTempek(t)" :disabled="isSubmitting" type="button" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 rounded-lg font-bold text-[10px] transition">Edit</button>
              <button
                v-if="countAnggotaTempek(t?.id) === 0"
                @click="confirmDeleteTempek(t)"
                :disabled="isSubmitting"
                type="button"
                class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg font-bold text-[10px] transition"
              >
                Hapus
              </button>
              <span
                v-else
                class="px-2 py-1 bg-slate-100 text-slate-400 border border-slate-200 rounded-lg font-bold text-[10px] cursor-not-allowed"
                title="Tidak bisa dihapus karena masih ada anggota di tempek ini"
              >
                🔒 Terpakai
              </span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Modal Kecil Ubah Status Anggota -->
  <div
    v-if="show && statusModal.show"
    class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4"
  >
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl space-y-3 text-xs">
      <div class="flex justify-between items-center border-b border-slate-100 pb-2.5">
        <h4 class="text-sm font-extrabold text-slate-900">Ubah Status Anggota</h4>
        <button @click="statusModal.show = false" :disabled="statusModal.saving" type="button" class="text-slate-400 hover:text-slate-600 disabled:opacity-50 font-bold px-1">✕</button>
      </div>

      <p class="font-bold text-slate-800">{{ statusModal.nama }}</p>

      <div>
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Status Keanggotaan</label>
        <select
          v-model="statusModal.status"
          :disabled="statusModal.saving"
          class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
        >
          <option value="aktif">Aktif</option>
          <option value="nonaktif">Nonaktif (Pindah / Keluar / Salah Input)</option>
          <option value="meninggal">Meninggal</option>
        </select>
      </div>

      <div v-if="statusModal.status !== 'aktif'">
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Efektif</label>
        <input
          v-model="statusModal.tgl_nonaktif"
          :disabled="statusModal.saving"
          type="date"
          class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
        />
      </div>

      <div v-if="statusModal.status !== 'aktif'">
        <label class="block text-[11px] font-bold text-slate-600 mb-1">Catatan Singkat (Opsional)</label>
        <input
          v-model="statusModal.catatan_status"
          :disabled="statusModal.saving"
          type="text"
          maxlength="255"
          placeholder="mis: Wafat, pindah alamat, salah input"
          class="w-full border border-slate-300 rounded-xl p-2.5 font-medium bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
        />
      </div>

      <p
        class="p-2.5 rounded-xl text-[11px] leading-relaxed border"
        :class="statusModal.status === 'aktif' ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
      >
        {{
          statusModal.status === 'aktif'
            ? 'Anggota akan kembali aktif dan otomatis ikut pada tagihan acara baru berikutnya.'
            : 'Riwayat transaksi & Buku Kas lama tetap utuh 100%, dan anggota tidak ditagih pada acara baru. Perhatian: bila masih memiliki tunggakan aktif yang sudah tercatat, tagihan tersebut tetap ada sampai dilunasi atau dibebaskan.'
        }}
      </p>

      <div class="flex gap-2 pt-1">
        <button
          @click="statusModal.show = false"
          :disabled="statusModal.saving"
          type="button"
          class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-700 font-bold transition"
        >
          Batal
        </button>
        <button
          @click="simpanStatusAnggota"
          :disabled="statusModal.saving"
          type="button"
          class="flex-1 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white font-extrabold transition"
        >
          {{ statusModal.saving ? 'Menyimpan...' : 'Simpan Status' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import cpsApi from '@/api/cps';

const props = defineProps({
  show: Boolean,
  tempekList: Array,
  anggotaList: Array
});

const emit = defineEmits(['close', 'refresh']);

const activeTab = ref('anggota');
const searchAnggota = ref('');
const statusFilter = ref('aktif');
const isSubmitting = ref(false);

// Helper tanggal hari ini zona waktu WITA (Bali)
const getTodayWita = () => {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Makassar',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  }).formatToParts(new Date());
  const map = Object.fromEntries(parts.map(p => [p.type, p.value]));
  return `${map.year}-${map.month}-${map.day}`;
};

const formatTanggalIndo = (tgl) => {
  if (!tgl || !/^\d{4}-\d{2}-\d{2}/.test(tgl)) return tgl || '';
  const [y, m, d] = tgl.slice(0, 10).split('-');
  return `${d}/${m}/${y}`;
};

// System Notifikasi
const notification = ref({
  show: false,
  type: 'success',
  message: ''
});
let notifTimer = null;

const closeNotification = () => {
  if (notifTimer) {
    clearTimeout(notifTimer);
    notifTimer = null;
  }
  notification.value.show = false;
};

const showNotification = (message, type = 'success') => {
  if (notifTimer) clearTimeout(notifTimer);
  notification.value = { show: true, type, message };
  notifTimer = setTimeout(() => {
    notification.value.show = false;
    notifTimer = null;
  }, 4000);
};

// Helper Status Anggota
const getStatusAnggota = (a) => {
  const s = a?.status;
  return (s === 'nonaktif' || s === 'meninggal') ? s : 'aktif';
};

const badgeStatusAnggota = (status) => {
  if (status === 'meninggal') return 'bg-slate-800 text-white';
  if (status === 'nonaktif') return 'bg-amber-100 text-amber-800';
  return 'bg-emerald-100 text-emerald-700';
};

const labelStatusAnggota = (status) => {
  if (status === 'meninggal') return 'Meninggal';
  if (status === 'nonaktif') return 'Nonaktif';
  return 'Aktif';
};

// Modal State Ubah Status
const statusModal = ref({
  show: false,
  saving: false,
  id: null,
  nama: '',
  status: 'nonaktif',
  tgl_nonaktif: getTodayWita(),
  catatan_status: ''
});

const normalizeHp = (val) => {
  let digits = String(val || '').replace(/\D/g, '');
  if (!digits) return '';
  if (digits.startsWith('620')) {
    digits = '62' + digits.slice(3);
  } else if (digits.startsWith('0')) {
    digits = '62' + digits.slice(1);
  }
  return digits;
};

watch(() => props.show, (val) => {
  if (!val) {
    statusModal.value.show = false;
    resetFormAnggota();
    resetFormTempek();
    searchAnggota.value = '';
    statusFilter.value = 'aktif';
    activeTab.value = 'anggota';
    closeNotification();
  }
});

// Form State Anggota
const editAnggotaId = ref(null);
const formAnggota = ref({ tempek_id: '', nama: '', no_hp: '' });

// Form State Tempek
const editTempekId = ref(null);
const formTempek = ref({ nama_tempek: '' });

const getTempekName = (id) => props.tempekList?.find(t => String(t?.id) === String(id))?.nama_tempek || '-';

const countAnggotaTempek = (tempekId) => {
  return (props.anggotaList || []).filter(a => String(a?.tempek_id) === String(tempekId)).length;
};

const activeAnggotaCount = computed(() => {
  return (props.anggotaList || []).filter(a => getStatusAnggota(a) === 'aktif').length;
});

const nonActiveAnggotaCount = computed(() => {
  return (props.anggotaList || []).filter(a => getStatusAnggota(a) !== 'aktif').length;
});

const filteredAnggotaList = computed(() => {
  const keyword = searchAnggota.value.trim().toLowerCase();
  return (props.anggotaList || []).filter(a => {
    const status = getStatusAnggota(a);
    if (statusFilter.value === 'aktif' && status !== 'aktif') return false;
    if (statusFilter.value === 'nonaktif_meninggal' && status === 'aktif') return false;

    if (!keyword) return true;
    const nama = (a?.nama || '').toLowerCase();
    const tempek = getTempekName(a?.tempek_id).toLowerCase();
    const hp = (a?.no_hp || '').toLowerCase();
    return nama.includes(keyword) || tempek.includes(keyword) || hp.includes(keyword);
  });
});

// Logic Tambah & Edit Anggota
const startEditAnggota = (a) => {
  editAnggotaId.value = a.id;
  formAnggota.value = {
    tempek_id: a.tempek_id !== null && a.tempek_id !== undefined ? String(a.tempek_id) : '',
    nama: a.nama || '',
    no_hp: a.no_hp || ''
  };
};

const resetFormAnggota = () => {
  editAnggotaId.value = null;
  formAnggota.value = { tempek_id: '', nama: '', no_hp: '' };
};

const saveAnggota = async () => {
  if (isSubmitting.value) return;

  const tempekId = formAnggota.value.tempek_id;
  const nama = formAnggota.value.nama.trim();
  const noHp = normalizeHp(formAnggota.value.no_hp);

  if (!tempekId || !nama) {
    showNotification('Tempek dan Nama Anggota wajib diisi.', 'error');
    return;
  }

  isSubmitting.value = true;
  try {
    let res;
    if (editAnggotaId.value) {
      res = await cpsApi.editAnggota(editAnggotaId.value, tempekId, nama, noHp);
    } else {
      res = await cpsApi.addAnggota(tempekId, nama, noHp);
    }

    if (res.data && res.data.status === 'success') {
      showNotification(res.data.message || 'Data anggota berhasil disimpan!', 'success');
      resetFormAnggota();
      emit('refresh');
    } else {
      showNotification(res.data?.message || 'Gagal menyimpan data anggota.', 'error');
    }
  } catch (err) {
    showNotification('Terjadi kesalahan koneksi atau server.', 'error');
  } finally {
    isSubmitting.value = false;
  }
};

// Logic Ubah Status Anggota
const bukaModalStatus = (a) => {
  const statusSaatIni = getStatusAnggota(a);
  statusModal.value = {
    show: true,
    saving: false,
    id: a.id,
    nama: a.nama,
    status: statusSaatIni === 'aktif' ? 'nonaktif' : statusSaatIni,
    tgl_nonaktif: a.tgl_nonaktif ? String(a.tgl_nonaktif).slice(0, 10) : getTodayWita(),
    catatan_status: a.catatan_status || ''
  };
};

const simpanStatusAnggota = async () => {
  if (!statusModal.value.id || statusModal.value.saving) return;

  statusModal.value.saving = true;
  try {
    const isAktif = statusModal.value.status === 'aktif';
    const res = await cpsApi.updateStatusAnggota({
      id: statusModal.value.id,
      status: statusModal.value.status,
      tgl_nonaktif: isAktif ? null : statusModal.value.tgl_nonaktif,
      catatan_status: isAktif ? '' : statusModal.value.catatan_status.trim()
    });

    if (res.data && res.data.status === 'success') {
      statusModal.value.show = false;
      showNotification(res.data.message || 'Status anggota berhasil diperbarui.', 'success');
      emit('refresh');
    } else {
      showNotification(res.data?.message || 'Gagal memperbarui status anggota.', 'error');
    }
  } catch (err) {
    showNotification('Terjadi kesalahan koneksi atau server.', 'error');
  } finally {
    statusModal.value.saving = false;
  }
};

// Logic CRUD Tempek
const startEditTempek = (t) => {
  editTempekId.value = t.id;
  formTempek.value = { nama_tempek: t.nama_tempek || '' };
};

const resetFormTempek = () => {
  editTempekId.value = null;
  formTempek.value = { nama_tempek: '' };
};

const saveTempek = async () => {
  if (isSubmitting.value) return;

  const namaTempek = formTempek.value.nama_tempek.trim();
  if (!namaTempek) {
    showNotification('Nama Tempek wajib diisi.', 'error');
    return;
  }

  isSubmitting.value = true;
  try {
    let res;
    if (editTempekId.value) {
      res = await cpsApi.editTempek(editTempekId.value, namaTempek);
    } else {
      res = await cpsApi.addTempek(namaTempek);
    }

    if (res.data && res.data.status === 'success') {
      showNotification(res.data.message || 'Data tempek berhasil disimpan!', 'success');
      resetFormTempek();
      emit('refresh');
    } else {
      showNotification(res.data?.message || 'Gagal menyimpan data tempek.', 'error');
    }
  } catch (err) {
    showNotification('Terjadi kesalahan koneksi atau server.', 'error');
  } finally {
    isSubmitting.value = false;
  }
};

const confirmDeleteTempek = async (t) => {
  if (countAnggotaTempek(t.id) > 0) {
    showNotification(`Tempek "${t.nama_tempek}" masih memiliki anggota dan tidak bisa dihapus.`, 'error');
    return;
  }

  if (confirm(`Yakin ingin menghapus Tempek "${t.nama_tempek}"?`)) {
    isSubmitting.value = true;
    try {
      const res = await cpsApi.deleteTempek(t.id);
      if (res.data && res.data.status === 'success') {
        showNotification(res.data.message || 'Tempek berhasil dihapus!', 'success');
        emit('refresh');
      } else {
        showNotification(res.data?.message || 'Gagal menghapus tempek.', 'error');
      }
    } catch (err) {
      showNotification('Terjadi kesalahan saat menghapus tempek.', 'error');
    } finally {
      isSubmitting.value = false;
    }
  }
};

onUnmounted(() => {
  closeNotification();
});
</script>