<template>
  <div
    v-if="show"
    class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
  >
    <div
      class="bg-white rounded-t-3xl sm:rounded-2xl max-w-xl w-full max-h-[92vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4"
    >
      <!-- Header -->
      <div class="flex justify-between items-center border-b border-slate-100 pb-3">
        <div>
          <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
            📝 Input Bayar Rapel Anggota
          </h3>
          <p class="text-xs text-slate-500">
            Pilih tempek &amp; anggota, cek No. WA, lalu isi cicilan atau centang tagihan
          </p>
        </div>
        <button
          @click="$emit('close')"
          :disabled="loading"
          type="button"
          class="p-2 text-slate-400 hover:text-slate-600 disabled:opacity-50 rounded-full hover:bg-slate-100 font-bold"
        >
          ✕
        </button>
      </div>

      <!-- STEP 1: FORM PILIH & INPUT PEMBAYARAN -->
      <div v-if="!showConfirm" class="space-y-4">
        <!-- Pilih Tempek -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">
            1. Pilih Tempek
          </label>
          <select
            v-model="selectedTempekId"
            class="w-full border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
          >
            <option value="">-- Pilih Tempek --</option>
            <option
              v-for="t in tempekList"
              :key="t?.id"
              :value="String(t?.id)"
            >
              {{ t?.nama_tempek }}
            </option>
          </select>
        </div>

        <!-- Pilih Anggota -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1.5">
            2. Pilih Nama Anggota
          </label>
          <select
            v-model="selectedAnggotaId"
            :disabled="!selectedTempekId"
            class="w-full border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none disabled:opacity-60 disabled:cursor-not-allowed"
          >
            <option value="">
              {{ selectedTempekId ? '-- Pilih Anggota --' : '-- Pilih Tempek Dulu --' }}
            </option>
            <option
              v-for="a in filteredAnggota"
              :key="a?.id"
              :value="String(a?.id)"
            >
              {{ a?.nama }}{{ getAnggotaStatusTag(a) }}
            </option>
          </select>

          <p
            v-if="selectedAnggota && selectedAnggota.status && selectedAnggota.status !== 'aktif'"
            class="mt-1.5 text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5"
          >
            ⚠️ Status anggota ini: {{ selectedAnggota.status === 'meninggal' ? 'Meninggal' : 'Nonaktif' }} (hanya menampilkan tunggakan yang tercatat).
          </p>

          <!-- INFO & EDIT NO. HP / WHATSAPP LANGSUNG DI FORM -->
          <div
            v-if="selectedAnggota"
            class="mt-2.5 p-3 rounded-xl border text-xs space-y-2 transition"
            :class="currentNoHp ? 'bg-emerald-50/70 border-emerald-200' : 'bg-amber-50 border-amber-200'"
          >
            <!-- Mode Tampil -->
            <div v-if="!editHp" class="flex items-center justify-between gap-2">
              <div class="min-w-0">
                <p
                  class="text-[11px] font-bold uppercase tracking-wide"
                  :class="currentNoHp ? 'text-emerald-700' : 'text-amber-700'"
                >
                  No. WhatsApp Terdaftar
                </p>
                <p
                  v-if="currentNoHp"
                  class="text-xs sm:text-sm font-black text-slate-800 tracking-wide truncate"
                >
                  📱 {{ currentNoHp }}
                </p>
                <p v-else class="text-xs font-bold text-amber-800">
                  ⚠️ Belum terdaftar (struk WA tidak akan terkirim)
                </p>
              </div>
              <button
                @click="mulaiEditHp"
                type="button"
                class="px-3 py-1.5 rounded-lg text-[11px] font-bold shrink-0 transition"
                :class="currentNoHp
                  ? 'bg-white hover:bg-emerald-100 text-emerald-700 border border-emerald-300'
                  : 'bg-amber-600 hover:bg-amber-700 text-white'"
              >
                {{ currentNoHp ? '✏️ Edit No. HP' : '+ Isi No. HP' }}
              </button>
            </div>

            <!-- Mode Edit Inline -->
            <div v-else class="space-y-2">
              <label class="block text-[11px] font-bold text-slate-700">
                No. WhatsApp Baru untuk {{ selectedAnggota?.nama }}
              </label>
              <div class="flex flex-col sm:flex-row gap-2">
                <input
                  v-model="hpInput"
                  @keydown.enter.prevent="simpanHp"
                  type="tel"
                  inputmode="numeric"
                  placeholder="Contoh: 081234567890"
                  class="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-xs font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                />
                <div class="flex gap-1.5">
                  <button
                    @click="simpanHp"
                    :disabled="savingHp"
                    type="button"
                    class="flex-1 sm:flex-none px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-lg text-xs font-bold transition"
                  >
                    {{ savingHp ? 'Menyimpan...' : 'Simpan' }}
                  </button>
                  <button
                    @click="batalEditHp"
                    :disabled="savingHp"
                    type="button"
                    class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg text-xs font-bold transition"
                  >
                    Batal
                  </button>
                </div>
              </div>
              <p class="text-[10px] text-slate-500">
                Format 08xx atau 628xx otomatis dirapikan. Kosongkan lalu Simpan untuk menghapus nomor.
              </p>
            </div>

            <!-- Feedback Simpan No. HP -->
            <p
              v-if="hpFeedback.text"
              class="text-[11px] font-bold"
              :class="hpFeedback.type === 'success' ? 'text-emerald-700' : 'text-rose-600'"
            >
              {{ hpFeedback.type === 'success' ? '✅' : '❌' }} {{ hpFeedback.text }}
            </p>
          </div>
        </div>

        <!-- 3. DAFTAR TAGIHAN: 1. CICILAN (NOMINAL 0), 2. IURAN WAJIB BARU, 3. PATUS -->
        <div v-if="selectedAnggota" class="space-y-3">
          <label class="block text-xs font-bold text-slate-700">
            3. Rincian Tagihan Belum Lunas
          </label>

          <div
            v-if="!hasAnyUnpaid"
            class="p-4 bg-emerald-50 border border-emerald-200 rounded-xl text-center text-xs font-bold text-emerald-700"
          >
            🎉 Anggota ini sudah lunas untuk semua tagihan aktif!
          </div>

          <!-- Kelompok 1: Iuran Wajib Lama / Nominal Khusus (Bisa Bayar Sebagian) -->
          <div
            v-for="(ac, idx) in unpaidCicilanList"
            :key="'cicil-' + ac.id"
            class="rounded-xl border border-rose-200 bg-rose-50/60 p-3 space-y-2"
          >
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-extrabold text-slate-800">
                {{ unpaidCicilanList.length > 1 ? `1.${idx + 1}` : '1.' }} {{ ac.nama_acara }}
              </p>
              <span class="text-xs font-black text-rose-700 whitespace-nowrap">
                Sisa: Rp {{ formatRupiah(ac.sisa) }}
              </span>
            </div>

            <p class="text-[11px] text-slate-600">
              Total awal: <b>Rp {{ formatRupiah(ac.total_awal) }}</b>
              · Terbayar: <b>Rp {{ formatRupiah(ac.terbayar) }}</b>
            </p>

            <div class="flex flex-col sm:flex-row gap-2">
              <input
                v-model="cicilanInputs[String(ac.id)]"
                type="text"
                inputmode="numeric"
                placeholder="Isi nominal bayar (kosongkan jika tidak bayar)"
                class="flex-1 border border-slate-300 rounded-lg px-3 py-2 text-xs font-bold bg-white focus:ring-2 focus:ring-rose-400 focus:outline-none"
              />
              <div class="flex gap-1.5 flex-wrap">
                <button
                  v-for="preset in getQuickPresets(ac.sisa)"
                  :key="preset"
                  @click="setCicilanValue(ac.id, preset)"
                  type="button"
                  class="px-2.5 py-1.5 rounded-lg bg-white border border-rose-300 hover:bg-rose-100 text-[11px] font-bold text-rose-700"
                >
                  {{ preset / 1000 }}rb
                </button>
                <button
                  @click="setCicilanValue(ac.id, ac.sisa)"
                  type="button"
                  class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-[11px] font-bold text-white"
                >
                  Lunas
                </button>
                <button
                  v-if="getCicilanNumeric(ac.id) > 0"
                  @click="setCicilanValue(ac.id, '')"
                  type="button"
                  class="px-2 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-[11px] font-bold text-slate-700"
                >
                  0
                </button>
              </div>
            </div>

            <p v-if="isCicilanNegative(ac.id)" class="text-[11px] font-bold text-rose-600">
              ❌ Nominal cicilan tidak boleh negatif.
            </p>
            <p v-else-if="getCicilanNumeric(ac.id) > ac.sisa" class="text-[11px] font-bold text-rose-600">
              ❌ Nominal melebihi sisa tagihan (maks. Rp {{ formatRupiah(ac.sisa) }}).
            </p>
            <p v-else-if="getCicilanNumeric(ac.id) > 0" class="text-[11px] font-bold text-slate-700">
              Sisa setelah bayar:
              <span :class="ac.sisa - getCicilanNumeric(ac.id) === 0 ? 'text-emerald-700' : 'text-rose-700'">
                {{ ac.sisa - getCicilanNumeric(ac.id) === 0 ? 'LUNAS (Rp 0)' : 'Rp ' + formatRupiah(ac.sisa - getCicilanNumeric(ac.id)) }}
              </span>
            </p>
          </div>

          <!-- Kelompok 2: Iuran Wajib Baru (Nominal Tetap) -->
          <div
            v-if="unpaidIuranBaruList.length > 0"
            class="rounded-xl border border-slate-200 bg-white p-3 space-y-2"
          >
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-extrabold text-slate-800">
                2. Iuran Wajib Baru ({{ unpaidIuranBaruList.length }} tagihan)
              </p>
              <button
                v-if="unpaidIuranBaruList.length > 1"
                @click="toggleGroup(unpaidIuranBaruList)"
                type="button"
                class="text-[11px] font-bold text-indigo-600 hover:underline"
              >
                {{ isGroupAllSelected(unpaidIuranBaruList) ? 'Batal Semua' : 'Pilih Semua' }}
              </button>
            </div>
            <div class="max-h-40 overflow-y-auto space-y-1.5 pr-1">
              <label
                v-for="ac in unpaidIuranBaruList"
                :key="ac.id"
                class="flex items-center justify-between gap-2 p-2.5 rounded-lg border cursor-pointer transition"
                :class="selectedAcaraIds.includes(String(ac.id))
                  ? 'bg-indigo-50 border-indigo-400'
                  : 'bg-slate-50/70 border-slate-200 hover:bg-slate-100'"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <input
                    v-model="selectedAcaraIds"
                    :value="String(ac.id)"
                    type="checkbox"
                    class="w-4 h-4 accent-indigo-600 rounded shrink-0"
                  />
                  <div class="min-w-0">
                    <span class="text-xs font-bold text-slate-800 truncate block">
                      {{ ac.nama_acara }}
                    </span>
                    <span v-if="ac.terbayar > 0" class="text-[10px] text-emerald-700 font-semibold block">
                      Terbayar Rp {{ formatRupiah(ac.terbayar) }} · Sisa
                    </span>
                  </div>
                </div>
                <span class="text-xs font-black text-slate-800 whitespace-nowrap shrink-0">
                  Rp {{ formatRupiah(ac.nominal) }}
                </span>
              </label>
            </div>
          </div>

          <!-- Kelompok 3: Patus Tertunggak (Suka / Duka) -->
          <div
            v-if="unpaidPatusList.length > 0"
            class="rounded-xl border border-slate-200 bg-white p-3 space-y-2"
          >
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-extrabold text-slate-800">
                3. Patus Tertunggak ({{ unpaidPatusList.length }} acara)
              </p>
              <button
                v-if="unpaidPatusList.length > 1"
                @click="toggleGroup(unpaidPatusList)"
                type="button"
                class="text-[11px] font-bold text-indigo-600 hover:underline"
              >
                {{ isGroupAllSelected(unpaidPatusList) ? 'Batal Semua' : 'Pilih Semua' }}
              </button>
            </div>
            <div class="max-h-44 overflow-y-auto space-y-1.5 pr-1">
              <label
                v-for="ac in unpaidPatusList"
                :key="ac.id"
                class="flex items-center justify-between gap-2 p-2.5 rounded-lg border cursor-pointer transition"
                :class="selectedAcaraIds.includes(String(ac.id))
                  ? 'bg-indigo-50 border-indigo-400'
                  : 'bg-slate-50/70 border-slate-200 hover:bg-slate-100'"
              >
                <div class="flex items-center gap-2 min-w-0">
                  <input
                    v-model="selectedAcaraIds"
                    :value="String(ac.id)"
                    type="checkbox"
                    class="w-4 h-4 accent-indigo-600 rounded shrink-0"
                  />
                  <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate">
                      {{ ac.nama_acara }}
                    </p>
                    <p class="text-[10px] text-slate-500">
                      {{ formatDate(ac.tanggal) }}
                      <span v-if="ac.terbayar > 0" class="text-emerald-700 font-semibold">
                        · Terbayar Rp {{ formatRupiah(ac.terbayar) }}
                      </span>
                    </p>
                  </div>
                </div>
                <span class="text-xs font-black text-slate-800 whitespace-nowrap shrink-0">
                  Rp {{ formatRupiah(ac.nominal) }}
                </span>
              </label>
            </div>
          </div>
        </div>

        <!-- 4. Metode Pembayaran & Tanggal -->
        <div
          v-if="selectedAnggota && hasAnyUnpaid"
          class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2.5"
        >
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label class="block text-[11px] font-bold text-slate-700 mb-1">
                4. Metode Pembayaran
              </label>
              <div class="grid grid-cols-2 gap-1.5">
                <button
                  @click="metodeBayar = 'tunai'"
                  type="button"
                  class="py-2 px-2.5 rounded-lg border text-xs font-bold transition"
                  :class="metodeBayar === 'tunai'
                    ? 'bg-emerald-600 border-emerald-600 text-white shadow-2xs'
                    : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'"
                >
                  💵 Tunai
                </button>
                <button
                  @click="metodeBayar = 'transfer'"
                  type="button"
                  class="py-2 px-2.5 rounded-lg border text-xs font-bold transition"
                  :class="metodeBayar === 'transfer'
                    ? 'bg-indigo-600 border-indigo-600 text-white shadow-2xs'
                    : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'"
                >
                  🏦 Transfer
                </button>
              </div>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-700 mb-1">
                Tanggal Bayar (Opsional)
              </label>
              <input
                v-model="tglBayar"
                type="date"
                class="w-full border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
              <p class="text-[10px] text-slate-400 mt-0.5">Kosongkan = waktu WITA saat ini</p>
            </div>
          </div>
        </div>

        <!-- Ringkasan Total & Tombol Lanjut -->
        <div
          v-if="selectedAnggota && hasAnyUnpaid"
          class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 flex items-center justify-between gap-2"
        >
          <div>
            <p class="text-[11px] font-bold text-slate-500 uppercase">
              Total Dibayar ({{ selectedItemCount }} item)
            </p>
            <p class="text-lg font-black text-emerald-700">
              Rp {{ formatRupiah(totalNominal) }}
            </p>
          </div>
          <button
            @click="showConfirm = true"
            :disabled="totalNominal <= 0 || hasInvalidCicilan || savingHp"
            type="button"
            class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-200 disabled:text-slate-400 text-white rounded-xl text-xs font-extrabold transition"
          >
            Lanjut Konfirmasi →
          </button>
        </div>
      </div>

      <!-- STEP 2: KONFIRMASI PEMBAYARAN -->
      <div v-else class="space-y-4">
        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 space-y-2.5 text-xs">
          <p class="font-extrabold text-amber-800 text-sm">
            ⚠️ Konfirmasi Pembayaran
          </p>
          <div class="grid grid-cols-2 gap-y-1.5 text-slate-700">
            <span class="font-semibold text-slate-500">Nama Anggota</span>
            <span class="font-bold text-right">{{ selectedAnggota?.nama }}{{ getAnggotaStatusTag(selectedAnggota) }}</span>
            <span class="font-semibold text-slate-500">Tempek</span>
            <span class="font-bold text-right">{{ selectedTempekName }}</span>
            <span class="font-semibold text-slate-500">No. WhatsApp</span>
            <span class="font-bold text-right">
              {{ currentNoHp || 'Tidak terdaftar' }}
            </span>
            <span class="font-semibold text-slate-500">Metode Bayar</span>
            <span class="font-bold text-right">
              {{ metodeBayar === 'transfer' ? '🏦 Transfer Bank' : '💵 Tunai' }}
            </span>
            <template v-if="tglBayar">
              <span class="font-semibold text-slate-500">Tanggal Bayar</span>
              <span class="font-bold text-right">{{ formatDate(tglBayar) }}</span>
            </template>
          </div>

          <div class="border-t border-amber-200/80 pt-2.5 space-y-1.5">
            <p class="font-bold text-slate-600">Rincian yang dibayar:</p>

            <!-- Rincian Cicilan -->
            <div
              v-for="c in selectedCicilanDetails"
              :key="'cfm-c-' + c.acara_id"
              class="space-y-0.5 text-[11px]"
            >
              <div class="flex justify-between gap-2">
                <span>• {{ c.nama_acara }} ({{ c.sisa_sesudah === 0 ? 'Lunas' : 'Cicilan' }})</span>
                <span class="font-bold whitespace-nowrap">
                  Rp {{ formatRupiah(c.nominal) }}
                </span>
              </div>
              <p
                class="text-[10px] font-bold pl-3"
                :class="c.sisa_sesudah === 0 ? 'text-emerald-700' : 'text-rose-700'"
              >
                Sisa setelah bayar: {{ c.sisa_sesudah === 0 ? 'LUNAS (Rp 0)' : 'Rp ' + formatRupiah(c.sisa_sesudah) }}
              </p>
            </div>

            <!-- Rincian Iuran Wajib Baru & Patus -->
            <div
              v-for="ac in selectedAcaraObjects"
              :key="'cfm-a-' + ac.id"
              class="flex justify-between gap-2 text-[11px]"
            >
              <span>• {{ ac.nama_acara }}</span>
              <span class="font-bold whitespace-nowrap">
                Rp {{ formatRupiah(ac.nominal) }}
              </span>
            </div>
          </div>

          <div class="border-t border-amber-200/80 pt-2.5 flex justify-between items-center text-sm">
            <span class="font-bold text-slate-700">Total Diterima</span>
            <span class="font-black text-emerald-700">
              Rp {{ formatRupiah(totalNominal) }}
            </span>
          </div>
        </div>

        <div class="flex gap-2">
          <button
            @click="showConfirm = false"
            :disabled="loading"
            type="button"
            class="flex-1 py-3 bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-700 rounded-xl text-xs font-bold transition"
          >
            ← Kembali
          </button>
          <button
            @click="handleSubmitBayar"
            :disabled="loading"
            type="button"
            class="flex-[2] py-3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-xs font-extrabold shadow-md transition active:scale-95"
          >
            {{ loading ? 'Menyimpan...' : (hasPartialCicilan ? '✅ Simpan Pembayaran' : '✅ Simpan & Konfirmasi Lunas') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import cpsApi from '@/api/cps';

const props = defineProps({
  show: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  tempekList: { type: Array, default: () => [] },
  anggotaList: { type: Array, default: () => [] },
  acaraList: { type: Array, default: () => [] },
  pembayaranList: { type: Array, default: () => [] }
});

const emit = defineEmits(['close', 'submit', 'refresh']);

// State Form Pembayaran
const selectedTempekId = ref('');
const selectedAnggotaId = ref('');
const selectedAcaraIds = ref([]);
const cicilanInputs = ref({});
const metodeBayar = ref('tunai');
const tglBayar = ref('');
const showConfirm = ref(false);

// State Tampil & Edit No. HP
const editHp = ref(false);
const hpInput = ref('');
const savingHp = ref(false);
const hpFeedback = ref({ type: '', text: '' });
const hpOverrides = ref({});

const formatRupiah = (val) => new Intl.NumberFormat('id-ID').format(Number(val) || 0);

const formatDate = (str) => {
  if (!str || str === '0000-00-00') return '-';
  const datePart = String(str).split('T')[0].split(' ')[0];
  const parts = datePart.split('-');
  if (parts.length === 3) {
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
  }
  return str;
};

const normalizeHp = (raw) => {
  let digits = String(raw || '').replace(/[^0-9]/g, '');
  if (!digits) return '';
  if (digits.startsWith('620')) {
    digits = '62' + digits.slice(2).replace(/^0+/, '');
  } else if (digits.startsWith('0')) {
    digits = '62' + digits.slice(1).replace(/^0+/, '');
  } else if (digits.startsWith('8')) {
    digits = '62' + digits;
  }
  return digits;
};

const getAnggotaStatusTag = (a) => {
  if (a?.status === 'meninggal') return ' [Meninggal]';
  if (a?.status === 'nonaktif') return ' [Nonaktif]';
  return '';
};

const resolveItemNominal = (acara, payRow) => {
  const override = payRow?.nominal_tagihan;
  if (override !== null && override !== undefined && override !== '') {
    return Number(override) || 0;
  }
  return Number(acara?.nominal_iuran) || 0;
};

const sortByTanggal = (a, b) => {
  const cmp = String(a?.tanggal || '').localeCompare(String(b?.tanggal || ''));
  if (cmp !== 0) return cmp;
  return Number(a?.id || 0) - Number(b?.id || 0);
};

// Filter anggota berdasarkan tempek
const filteredAnggota = computed(() => {
  if (!selectedTempekId.value) return [];
  return (props.anggotaList || [])
    .filter((a) => String(a?.tempek_id) === String(selectedTempekId.value))
    .sort((a, b) => String(a?.nama || '').localeCompare(String(b?.nama || ''), 'id'));
});

const selectedTempekName = computed(() => {
  const t = (props.tempekList || []).find(
    (item) => String(item?.id) === String(selectedTempekId.value)
  );
  return t?.nama_tempek || '-';
});

const selectedAnggota = computed(() => {
  if (!selectedAnggotaId.value) return null;
  return (
    (props.anggotaList || []).find(
      (a) => String(a?.id) === String(selectedAnggotaId.value)
    ) || null
  );
});

const currentNoHp = computed(() => {
  if (!selectedAnggota.value) return '';
  const key = String(selectedAnggota.value.id);
  return Object.prototype.hasOwnProperty.call(hpOverrides.value, key)
    ? hpOverrides.value[key]
    : (selectedAnggota.value.no_hp || '');
});

// Map pembayaran belum_bayar milik anggota terpilih
const unpaidPaymentMap = computed(() => {
  const map = new Map();
  if (!selectedAnggota.value) return map;
  const aid = String(selectedAnggota.value.id);
  (props.pembayaranList || []).forEach((p) => {
    if (String(p?.anggota_id) === aid && p?.status === 'belum_bayar') {
      map.set(String(p?.acara_id), p);
    }
  });
  return map;
});

// 1. Tagihan nominal_iuran = 0 (misal Iuran Wajib Lama -> bisa cicil)
const unpaidCicilanList = computed(() =>
  (props.acaraList || [])
    .filter(
      (ac) =>
        ac?.status === 'aktif' &&
        Number(ac?.nominal_iuran) === 0 &&
        unpaidPaymentMap.value.has(String(ac?.id))
    )
    .map((ac) => {
      const p = unpaidPaymentMap.value.get(String(ac.id));
      const totalAwal = Number(p?.nominal_tagihan) || 0;
      const terbayar = Number(p?.nominal_terbayar) || 0;
      const sisa = Math.max(0, totalAwal - terbayar);
      return { ...ac, total_awal: totalAwal, terbayar, sisa };
    })
    .filter((ac) => ac.sisa > 0)
    .sort(sortByTanggal)
);

// 2. Iuran Wajib Baru (kategori 'Iuran Wajib' dan nominal_iuran > 0)
const unpaidIuranBaruList = computed(() =>
  (props.acaraList || [])
    .filter(
      (ac) =>
        ac?.status === 'aktif' &&
        ac?.kategori === 'Iuran Wajib' &&
        Number(ac?.nominal_iuran) > 0 &&
        unpaidPaymentMap.value.has(String(ac?.id))
    )
    .map((ac) => {
      const p = unpaidPaymentMap.value.get(String(ac.id));
      const totalAwal = resolveItemNominal(ac, p);
      const terbayar = Number(p?.nominal_terbayar) || 0;
      const sisa = Math.max(0, totalAwal - terbayar);
      return { ...ac, nominal: sisa, terbayar };
    })
    .filter((ac) => ac.nominal > 0)
    .sort(sortByTanggal)
);

// 3. Patus Tertunggak (Suka / Duka dan nominal_iuran > 0)
const unpaidPatusList = computed(() =>
  (props.acaraList || [])
    .filter(
      (ac) =>
        ac?.status === 'aktif' &&
        ac?.kategori !== 'Iuran Wajib' &&
        Number(ac?.nominal_iuran) > 0 &&
        unpaidPaymentMap.value.has(String(ac?.id))
    )
    .map((ac) => {
      const p = unpaidPaymentMap.value.get(String(ac.id));
      const totalAwal = resolveItemNominal(ac, p);
      const terbayar = Number(p?.nominal_terbayar) || 0;
      const sisa = Math.max(0, totalAwal - terbayar);
      return { ...ac, nominal: sisa, terbayar };
    })
    .filter((ac) => ac.nominal > 0)
    .sort(sortByTanggal)
);

const hasAnyUnpaid = computed(
  () =>
    unpaidCicilanList.value.length > 0 ||
    unpaidIuranBaruList.value.length > 0 ||
    unpaidPatusList.value.length > 0
);

// Helper input cicilan
const isCicilanNegative = (acaraId) =>
  String(cicilanInputs.value[String(acaraId)] ?? '').trim().startsWith('-');

const getCicilanNumeric = (acaraId) => {
  if (isCicilanNegative(acaraId)) return 0;
  const digits = String(cicilanInputs.value[String(acaraId)] ?? '').replace(/[^0-9]/g, '');
  return digits ? Number(digits) : 0;
};

const setCicilanValue = (acaraId, val) => {
  cicilanInputs.value = {
    ...cicilanInputs.value,
    [String(acaraId)]: val === '' ? '' : String(val)
  };
};

const getQuickPresets = (sisa) => [10000, 20000, 50000].filter((n) => n < sisa);

const hasInvalidCicilan = computed(() =>
  unpaidCicilanList.value.some(
    (ac) => isCicilanNegative(ac.id) || getCicilanNumeric(ac.id) > ac.sisa
  )
);

const selectedCicilanDetails = computed(() =>
  unpaidCicilanList.value
    .map((ac) => {
      const nominal = getCicilanNumeric(ac.id);
      return {
        acara_id: ac.id,
        nama_acara: ac.nama_acara,
        nominal,
        sisa_awal: ac.sisa,
        sisa_sesudah: Math.max(0, ac.sisa - nominal)
      };
    })
    .filter((c) => c.nominal > 0 && c.nominal <= c.sisa_awal)
);

const hasPartialCicilan = computed(() =>
  selectedCicilanDetails.value.some((c) => c.sisa_sesudah > 0)
);

const selectedAcaraObjects = computed(() =>
  [...unpaidIuranBaruList.value, ...unpaidPatusList.value].filter((ac) =>
    selectedAcaraIds.value.includes(String(ac?.id))
  )
);

const selectedItemCount = computed(
  () => selectedCicilanDetails.value.length + selectedAcaraObjects.value.length
);

const totalNominal = computed(() => {
  const fromCicilan = selectedCicilanDetails.value.reduce((sum, c) => sum + c.nominal, 0);
  const fromCheckbox = selectedAcaraObjects.value.reduce((sum, ac) => sum + (Number(ac?.nominal) || 0), 0);
  return fromCicilan + fromCheckbox;
});

const isGroupAllSelected = (group) =>
  group.length > 0 && group.every((ac) => selectedAcaraIds.value.includes(String(ac?.id)));

const toggleGroup = (group) => {
  const groupIds = group.map((ac) => String(ac.id));
  if (isGroupAllSelected(group)) {
    selectedAcaraIds.value = selectedAcaraIds.value.filter((id) => !groupIds.includes(id));
  } else {
    selectedAcaraIds.value = Array.from(new Set([...selectedAcaraIds.value, ...groupIds]));
  }
};

// Helper & Simpan No. HP (pakai endpoint lama editAnggota)
const resetHpState = () => {
  editHp.value = false;
  hpInput.value = '';
  hpFeedback.value = { type: '', text: '' };
};

const mulaiEditHp = () => {
  hpInput.value = currentNoHp.value || '';
  hpFeedback.value = { type: '', text: '' };
  editHp.value = true;
};

const batalEditHp = () => {
  editHp.value = false;
  hpInput.value = '';
};

const simpanHp = async () => {
  if (!selectedAnggota.value) return;

  const hpBersih = normalizeHp(hpInput.value);
  if (hpBersih !== '' && (hpBersih.length < 9 || hpBersih.length > 16)) {
    hpFeedback.value = {
      type: 'error',
      text: 'Format No. HP tidak valid (minimal 9 digit, contoh: 081234567890).'
    };
    return;
  }

  savingHp.value = true;
  hpFeedback.value = { type: '', text: '' };

  try {
    const res = await cpsApi.editAnggota(
      selectedAnggota.value.id,
      selectedAnggota.value.tempek_id,
      selectedAnggota.value.nama,
      hpBersih
    );

    if (res.data && res.data.status === 'success') {
      hpOverrides.value = {
        ...hpOverrides.value,
        [String(selectedAnggota.value.id)]: hpBersih
      };
      editHp.value = false;
      hpFeedback.value = {
        type: 'success',
        text: hpBersih
          ? 'No. HP berhasil diperbarui.'
          : 'No. HP berhasil dikosongkan.'
      };
      emit('refresh');
    } else {
      hpFeedback.value = {
        type: 'error',
        text: res.data?.message || 'Gagal menyimpan No. HP.'
      };
    }
  } catch (err) {
    hpFeedback.value = {
      type: 'error',
      text: 'Gagal terhubung ke server saat menyimpan No. HP.'
    };
  } finally {
    savingHp.value = false;
  }
};

const handleSubmitBayar = () => {
  if (props.loading || !selectedAnggota.value || hasInvalidCicilan.value || totalNominal.value <= 0) return;

  emit('submit', {
    anggota_id: selectedAnggota.value.id,
    acara_ids: selectedAcaraObjects.value.map((ac) => ac.id),
    cicilan: selectedCicilanDetails.value.map((c) => ({
      acara_id: c.acara_id,
      nominal: c.nominal
    })),
    metode: metodeBayar.value === 'transfer' ? 'transfer' : 'tunai',
    tgl_bayar: tglBayar.value || null
  });
};

// Watcher state
watch(() => props.anggotaList, () => {
  hpOverrides.value = {};
});

watch(selectedTempekId, () => {
  selectedAnggotaId.value = '';
  selectedAcaraIds.value = [];
  cicilanInputs.value = {};
  showConfirm.value = false;
  resetHpState();
});

watch(selectedAnggotaId, () => {
  selectedAcaraIds.value = [];
  cicilanInputs.value = {};
  showConfirm.value = false;
  resetHpState();
});

watch(() => props.show, (isOpen) => {
  if (isOpen) {
    selectedTempekId.value = '';
    selectedAnggotaId.value = '';
    selectedAcaraIds.value = [];
    cicilanInputs.value = {};
    metodeBayar.value = 'tunai';
    tglBayar.value = '';
    showConfirm.value = false;
    hpOverrides.value = {};
    resetHpState();
  }
});
</script>