<template>
  <div v-if="show" class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-md w-full max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-2xl space-y-4">

      <!-- Header -->
      <div class="flex justify-between items-center border-b border-slate-100 pb-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">Buat Acara Baru</h3>
        <button @click="$emit('close')" :disabled="submitting" type="button" class="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-100 disabled:opacity-50">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>

      <form @submit.prevent="submitForm" class="space-y-3">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Nama Acara</label>
          <input
            v-model="form.nama_acara"
            required
            :disabled="submitting"
            type="text"
            :placeholder="form.kategori === 'Iuran Wajib' ? 'mis: Iuran Wajib Jan 2027 / Iuran Wajib Lama' : 'mis: Pernikahan WYN ADI'"
            class="w-full border rounded-xl p-2.5 text-xs font-medium focus:ring-2 focus:ring-indigo-500 focus:outline-none"
          />
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Kategori</label>
          <select v-model="form.kategori" :disabled="submitting" class="w-full border rounded-xl p-2.5 text-xs font-medium focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            <option value="Suka">🎉 Suka Cita</option>
            <option value="Duka">🖤 Duka Cita</option>
            <option value="Iuran Wajib">📅 Iuran Wajib</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Nominal Iuran (Rp)</label>
          <input
            v-model.number="form.nominal_iuran"
            required
            min="0"
            step="1"
            :disabled="submitting"
            type="number"
            class="w-full border rounded-xl p-2.5 text-xs font-medium focus:ring-2 focus:ring-indigo-500 focus:outline-none"
          />

          <!-- Tombol cepat saat kategori Iuran Wajib -->
          <div v-if="form.kategori === 'Iuran Wajib'" class="flex gap-1.5 mt-1.5">
            <button
              type="button"
              :disabled="submitting"
              @click="form.nominal_iuran = 0"
              class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition disabled:opacity-50"
              :class="isNominalZero ? 'bg-amber-100 border-amber-400 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
            >
              Rp 0 (Cicilan / Beda Nominal)
            </button>
            <button
              type="button"
              :disabled="submitting"
              @click="form.nominal_iuran = 10000"
              class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition disabled:opacity-50"
              :class="Number(form.nominal_iuran) === 10000 && !isEmptyNominal ? 'bg-indigo-100 border-indigo-400 text-indigo-800' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
            >
              Rp 10.000 (Bulanan)
            </button>
          </div>

          <p class="text-[11px] text-slate-500 mt-1">
            Isi <b>0</b> jika nominal beda per anggota &amp; bisa dicicil (misal: Iuran Wajib Lama).
          </p>
        </div>

        <!-- Info otomatis saat nominal = 0 -->
        <div v-if="isNominalZero" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 font-medium leading-relaxed">
          ℹ️ Karena nominal diisi <b>Rp 0</b>, seluruh anggota otomatis berstatus <b>Bebas</b> dulu. Setelah acara dibuat, kamu tinggal mengisi nominal tagihan hanya untuk anggota yang memiliki tunggakan.
        </div>

        <!-- Pilihan Tuan Rumah / Keluarga Inti (Bebas Iuran) -->
        <div v-else class="pt-1">
          <label class="block text-xs font-bold text-slate-700 mb-1">
            {{ form.kategori === 'Iuran Wajib' ? 'Anggota Bebas Iuran' : 'Anggota Tuan Rumah / Keluarga Inti' }}
            <span class="text-slate-400 font-normal">({{ form.kategori === 'Iuran Wajib' ? 'Opsional' : 'Bebas Iuran' }})</span>
          </label>
          <input v-model="searchBebas" type="text" placeholder="🔍 Filter nama anggota..." class="w-full border rounded-lg p-2 text-[11px] mb-1.5 focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
          <div class="max-h-36 overflow-y-auto border rounded-xl p-2 space-y-1 bg-slate-50">
            <label v-for="a in filteredAnggotaList" :key="a?.id" class="flex items-center space-x-2 text-xs p-1 hover:bg-white rounded cursor-pointer">
              <input type="checkbox" :value="a?.id" v-model="form.anggota_bebas_ids" :disabled="submitting" class="rounded text-indigo-600 focus:ring-indigo-500" />
              <span class="font-medium text-slate-700">{{ a?.nama }} <span class="text-[10px] text-slate-400">({{ getTempekName(a?.tempek_id) }})</span></span>
            </label>
          </div>
        </div>

        <!-- Pesan validasi -->
        <p v-if="formError" class="text-[11px] font-bold text-rose-600">
          ❌ {{ formError }}
        </p>

        <div class="pt-3 flex gap-2">
          <button type="button" @click="$emit('close')" :disabled="submitting" class="w-1/2 py-2.5 border rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50">Batal</button>
          <button type="submit" :disabled="submitting" class="w-1/2 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-md flex items-center justify-center gap-2">
            <svg v-if="submitting" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            <span>{{ submitting ? 'Memproses...' : 'Buat Acara' }}</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  show: Boolean,
  submitting: { type: Boolean, default: false },
  anggotaList: { type: Array, default: () => [] },
  tempekList: { type: Array, default: () => [] }
});

const emit = defineEmits(['close', 'submit']);

const searchBebas = ref('');
const formError = ref('');

const createDefaultForm = () => ({
  nama_acara: '',
  kategori: 'Suka',
  nominal_iuran: 30000,
  anggota_bebas_ids: []
});

const form = ref(createDefaultForm());

const isEmptyNominal = computed(
  () => form.value.nominal_iuran === '' || form.value.nominal_iuran === null
);

const isNominalZero = computed(
  () => !isEmptyNominal.value && Number(form.value.nominal_iuran) === 0
);

watch(() => props.show, (newVal) => {
  if (!newVal) {
    searchBebas.value = '';
    formError.value = '';
    form.value = createDefaultForm();
  }
});

const getTempekName = (id) => props.tempekList?.find(t => String(t?.id) === String(id))?.nama_tempek || '';

const filteredAnggotaList = computed(() => {
  const q = searchBebas.value.trim().toLowerCase();
  const activeList = (props.anggotaList || []).filter(
    (a) => a && (!a.status || a.status === 'aktif')
  );
  if (!q) return activeList;
  return activeList.filter((a) => a?.nama?.toLowerCase().includes(q));
});

const submitForm = () => {
  if (props.submitting) return;
  formError.value = '';

  const namaBersih = String(form.value.nama_acara || '').trim();
  if (!namaBersih) {
    formError.value = 'Nama acara wajib diisi.';
    return;
  }

  if (isEmptyNominal.value || Number.isNaN(Number(form.value.nominal_iuran))) {
    formError.value = 'Nominal iuran wajib diisi (isi 0 jika nominal berbeda per anggota).';
    return;
  }

  const nominalBersih = Math.floor(Number(form.value.nominal_iuran));
  if (nominalBersih < 0) {
    formError.value = 'Nominal iuran tidak boleh negatif.';
    return;
  }

  emit('submit', {
    ...form.value,
    nama_acara: namaBersih,
    nominal_iuran: nominalBersih,
    anggota_bebas_ids: nominalBersih === 0 ? [] : [...form.value.anggota_bebas_ids]
  });
};
</script>