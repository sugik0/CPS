<template>
  <div
    v-if="show && acara"
    class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
  >
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-2xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden">

      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-slate-100 flex justify-between items-start gap-3 shrink-0">
        <div class="min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-1.5">
            <h3 class="text-base sm:text-lg font-extrabold text-slate-900 break-words leading-tight">
              {{ acara?.nama_acara }}
            </h3>
            <span
              class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide"
              :class="kategoriBadgeClass"
            >
              {{ kategoriLabel }}
            </span>
          </div>
          <p class="text-[11px] text-slate-500 font-medium">
            <span v-if="isCicilanEvent">Mode nominal khusus per anggota &amp; bisa dicicil</span>
            <span v-else>Iuran: <b>Rp {{ formatRupiah(acara?.nominal_iuran) }}</b></span>
            <span v-if="formatDate(acara?.tanggal)"> · {{ formatDate(acara?.tanggal) }}</span>
          </p>
        </div>

        <button
          @click="$emit('close')"
          type="button"
          class="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-100 font-bold shrink-0"
        >
          ✕
        </button>
      </div>

      <!-- Ringkasan Progres -->
      <div class="px-4 sm:px-5 py-3 bg-slate-50 border-b border-slate-100 space-y-2 shrink-0">
        <div class="grid grid-cols-3 gap-2 text-center">
          <div class="bg-white rounded-xl p-2 border border-slate-200/80">
            <p class="text-[10px] font-bold text-slate-400 uppercase">Total Tagihan</p>
            <p class="text-xs sm:text-sm font-black text-slate-800">
              Rp {{ formatRupiah(summary.totalTagihan) }}
            </p>
          </div>
          <div class="bg-white rounded-xl p-2 border border-emerald-200/80">
            <p class="text-[10px] font-bold text-emerald-600 uppercase">Terkumpul</p>
            <p class="text-xs sm:text-sm font-black text-emerald-700">
              Rp {{ formatRupiah(summary.totalTerkumpul) }}
            </p>
          </div>
          <div class="bg-white rounded-xl p-2 border border-rose-200/80">
            <p class="text-[10px] font-bold text-rose-500 uppercase">Sisa</p>
            <p class="text-xs sm:text-sm font-black text-rose-600">
              Rp {{ formatRupiah(summary.totalSisa) }}
            </p>
          </div>
        </div>

        <div class="space-y-1">
          <div class="flex justify-between text-[11px] font-bold text-slate-600">
            <span>
              <template v-if="isCicilanEvent">
                {{ summary.wajibCount }} anggota tertagih ({{ summary.lunasCount }} lunas, {{ summary.bebasCount }} bebas)
              </template>
              <template v-else>
                {{ summary.lunasCount }} / {{ summary.wajibCount }} anggota lunas
                <span v-if="summary.bebasCount > 0" class="text-slate-400">({{ summary.bebasCount }} bebas)</span>
              </template>
            </span>
            <span class="text-emerald-700">{{ summary.persenLunas }}%</span>
          </div>
          <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
            <div
              class="h-full bg-emerald-500 transition-all duration-300"
              :style="{ width: summary.persenLunas + '%' }"
            ></div>
          </div>
        </div>
      </div>

      <!-- Info Singkat Mode Nominal 0 -->
      <div
        v-if="isCicilanEvent && isAdmin"
        class="mx-4 sm:mx-5 mt-3 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 font-medium shrink-0"
      >
        Isi nominal hanya untuk anggota yang punya tunggakan lalu tekan <b>Simpan</b>. Biarkan kosong / <b>0</b> untuk anggota tanpa tunggakan (Bebas).
      </div>

      <!-- Filter Bar -->
      <div class="px-4 sm:px-5 pt-3 pb-2 grid grid-cols-1 sm:grid-cols-3 gap-2 shrink-0">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="🔍 Cari nama anggota..."
          class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
        />
        <select
          v-model="selectedTempekId"
          class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
        >
          <option value="">Semua Tempek</option>
          <option v-for="t in tempekList" :key="t?.id" :value="String(t?.id)">
            {{ t?.nama_tempek }}
          </option>
        </select>
        <select
          v-model="filterStatus"
          class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
        >
          <option value="semua">Semua Status</option>
          <option value="belum_bayar">Belum Lunas / Tertagih</option>
          <option value="lunas">Lunas</option>
          <option value="bebas">Bebas</option>
        </select>
      </div>

      <!-- Pilihan Metode Catat Lunas Manual (Khusus Admin & Acara Nominal Tetap) -->
      <div
        v-if="isAdmin && !isCicilanEvent"
        class="mx-4 sm:mx-5 mb-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/90 flex flex-wrap items-center justify-between gap-2 shrink-0"
      >
        <span class="text-[11px] font-bold text-slate-600">Metode saat "Tandai Lunas":</span>
        <div class="flex items-center gap-1.5">
          <button
            @click="manualMetode = 'tunai'"
            type="button"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
            :class="manualMetode === 'tunai'
              ? 'bg-emerald-600 border-emerald-600 text-white'
              : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'"
          >
            💵 Tunai
          </button>
          <button
            @click="manualMetode = 'transfer'"
            type="button"
            class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
            :class="manualMetode === 'transfer'
              ? 'bg-indigo-600 border-indigo-600 text-white'
              : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'"
          >
            🏦 Transfer Bank
          </button>
        </div>
      </div>

      <!-- Daftar Anggota -->
      <div class="flex-1 overflow-y-auto px-4 sm:px-5 pb-4 space-y-2">
        <div
          v-if="filteredRows.length === 0"
          class="p-6 text-center text-xs text-slate-400 font-medium bg-slate-50 rounded-xl border border-slate-100"
        >
          Tidak ada anggota yang sesuai filter.
        </div>

        <div
          v-for="row in filteredRows"
          :key="row.anggota.id"
          class="p-3 rounded-xl border space-y-2 transition"
          :class="rowCardClass(row.status)"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="text-xs sm:text-sm font-bold text-slate-800 truncate">
                {{ row.anggota.nama }}
                <span
                  v-if="row.anggota.status && row.anggota.status !== 'aktif'"
                  class="ml-1 px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 text-[9px] font-extrabold uppercase"
                >
                  {{ row.anggota.status === 'meninggal' ? 'Meninggal' : 'Nonaktif' }}
                </span>
              </p>
              <p class="text-[11px] text-slate-500">
                {{ row.tempekName }}
                <template v-if="row.status !== 'bebas' && (row.nominalTagihan > 0 || row.terbayar > 0)">
                  · Tagihan: <b>Rp {{ formatRupiah(row.nominalTagihan) }}</b>
                  <span v-if="row.terbayar > 0" class="text-emerald-700 font-semibold">
                    (Terbayar Rp {{ formatRupiah(row.terbayar) }})
                  </span>
                </template>
              </p>
            </div>

            <div class="shrink-0 text-right space-y-0.5">
              <span
                class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide"
                :class="statusBadgeClass(row.status)"
              >
                {{ statusBadgeLabel(row.status) }}
              </span>
              <p
                v-if="row.status === 'belum_bayar' && isCicilanEvent"
                class="text-[11px] font-black text-rose-600 whitespace-nowrap"
              >
                Sisa Rp {{ formatRupiah(row.sisa) }}
              </p>
            </div>
          </div>

          <!-- Form Input Nominal Langsung (Khusus Admin & Acara Nominal 0) -->
          <div v-if="isAdmin && isCicilanEvent" class="space-y-1">
            <div class="flex flex-col sm:flex-row gap-1.5">
              <input
                :value="getDraftValue(row)"
                @input="onDraftInput(row.anggota.id, $event.target.value)"
                @keydown.enter.prevent="simpanNominal(row)"
                :disabled="savingId === String(row.anggota.id)"
                type="text"
                inputmode="numeric"
                placeholder="Isi nominal (0 = Bebas)"
                class="flex-1 border border-slate-300 rounded-lg px-3 py-1.5 text-xs font-bold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none disabled:opacity-60"
              />
              <div class="flex gap-1.5">
                <button
                  @click="simpanNominal(row)"
                  :disabled="savingId === String(row.anggota.id)"
                  type="button"
                  class="flex-1 sm:flex-none px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-lg text-[11px] font-bold transition"
                >
                  {{ savingId === String(row.anggota.id) ? '...' : 'Simpan' }}
                </button>
                <button
                  v-if="row.status === 'belum_bayar' && row.terbayar === 0"
                  @click="setBebas(row)"
                  :disabled="savingId === String(row.anggota.id)"
                  type="button"
                  class="px-2.5 py-1.5 bg-slate-200 hover:bg-slate-300 disabled:opacity-50 text-slate-700 rounded-lg text-[11px] font-bold transition"
                >
                  Bebas
                </button>
              </div>
            </div>

            <p
              v-if="rowFeedback[String(row.anggota.id)]"
              class="text-[11px] font-bold"
              :class="rowFeedback[String(row.anggota.id)].type === 'success' ? 'text-emerald-700' : 'text-rose-600'"
            >
              {{ rowFeedback[String(row.anggota.id)].type === 'success' ? '✅' : '❌' }}
              {{ rowFeedback[String(row.anggota.id)].text }}
            </p>
          </div>

          <!-- Tombol Ubah Status Manual (Khusus Admin & Acara Nominal Tetap) -->
          <div v-else-if="isAdmin && !isCicilanEvent" class="flex gap-1.5 pt-0.5">
            <button
              v-if="row.status !== 'lunas'"
              @click="ubahStatusManual(row, 'lunas')"
              :disabled="savingId === String(row.anggota.id)"
              type="button"
              class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-[10px] font-bold"
            >
              Tandai Lunas
            </button>
            <button
              v-if="row.status !== 'belum_bayar'"
              @click="ubahStatusManual(row, 'belum_bayar')"
              :disabled="savingId === String(row.anggota.id)"
              type="button"
              class="px-2.5 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 disabled:opacity-50 text-rose-700 text-[10px] font-bold"
            >
              Belum Bayar
            </button>
            <button
              v-if="row.status !== 'bebas'"
              @click="ubahStatusManual(row, 'bebas')"
              :disabled="savingId === String(row.anggota.id)"
              type="button"
              class="px-2.5 py-1 rounded-lg bg-slate-200 hover:bg-slate-300 disabled:opacity-50 text-slate-700 text-[10px] font-bold"
            >
              Bebas
            </button>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <div class="p-3 sm:p-4 border-t border-slate-100 bg-white flex flex-col sm:flex-row gap-2 shrink-0">
        <button
          v-if="isAdmin && acara?.kategori !== 'Iuran Wajib'"
          @click="openBeritaAcara(summary.totalSisa === 0 && summary.wajibCount > 0 ? 'penutupan' : 'serah_terima')"
          type="button"
          class="flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition"
        >
          🖨️ {{ summary.totalSisa === 0 && summary.wajibCount > 0 ? 'Cetak BA Penutupan' : 'Cetak BA Serah Terima' }}
        </button>
        <button
          @click="$emit('close')"
          type="button"
          class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition"
        >
          Tutup
        </button>
      </div>
    </div>
  </div>
  <ModalBeritaAcara
    :show="showModalBa"
    :mode="modeBa"
    :acara="acara"
    :tempekList="tempekList"
    :anggotaList="anggotaList"
    :pembayaranList="pembayaranList"
    :talanganInfo="talanganInfo"
    @close="showModalBa = false"
    @refresh="handleBaRefresh"
  />
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import cpsApi from '@/api/cps';
import ModalBeritaAcara from '@/components/ModalBeritaAcara.vue';

const showModalBa = ref(false);
const modeBa = ref('serah_terima');
const talanganInfo = ref(null);

const loadTalanganInfo = async () => {
  if (!props.show || !props.isAdmin || !props.acara?.id || props.acara?.kategori === 'Iuran Wajib') {
    talanganInfo.value = null;
    return;
  }
  const targetAcaraId = props.acara.id;
  try {
    const res = await cpsApi.cekKreditPatus(targetAcaraId);
    if (props.acara?.id !== targetAcaraId) return;
    if (res.data?.status === 'success' && res.data?.sudah_dikredit) {
      talanganInfo.value = res.data.data || null;
    } else {
      talanganInfo.value = null;
    }
  } catch {
    if (props.acara?.id === targetAcaraId) {
      talanganInfo.value = null;
    }
  }
};

const openBeritaAcara = async (mode = 'serah_terima') => {
  modeBa.value = mode;
  await loadTalanganInfo();
  showModalBa.value = true;
};

const handleBaRefresh = () => {
  loadTalanganInfo();
  emit('refresh');
};

const props = defineProps({
  show: { type: Boolean, default: false },
  acara: { type: Object, default: null },
  tempekList: { type: Array, default: () => [] },
  anggotaList: { type: Array, default: () => [] },
  pembayaranList: { type: Array, default: () => [] },
  isAdmin: { type: Boolean, default: false }
});

const emit = defineEmits(['close', 'refresh']);

const searchQuery = ref('');
const selectedTempekId = ref('');
const filterStatus = ref('semua');

const draftNominal = ref({});
const savedOverrides = ref({});
const rowFeedback = ref({});
const savingId = ref('');
const manualMetode = ref('tunai');

const formatRupiah = (val) => new Intl.NumberFormat('id-ID').format(Number(val) || 0);

const formatDate = (str) => {
  if (!str || str === '0000-00-00') return '';
  const datePart = String(str).split('T')[0].split(' ')[0];
  const parts = datePart.split('-');
  return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : str;
};

const isCicilanEvent = computed(
  () => Boolean(props.acara) && Number(props.acara.nominal_iuran) === 0
);

const kategoriBadgeClass = computed(() => {
  const k = props.acara?.kategori;
  if (k === 'Duka') return 'bg-slate-100 text-slate-800 ring-1 ring-slate-300';
  if (k === 'Iuran Wajib') return 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200';
  return 'bg-pink-50 text-pink-700 ring-1 ring-pink-200';
});

const kategoriLabel = computed(() => {
  const k = props.acara?.kategori;
  if (k === 'Duka') return '🖤 Duka Cita';
  if (k === 'Iuran Wajib') return '📅 Iuran Wajib';
  return '🎉 Suka Cita';
});

const rowCardClass = (status) => {
  if (status === 'lunas') return 'bg-emerald-50/50 border-emerald-200';
  if (status === 'bebas') return 'bg-slate-50 border-slate-200/80';
  return 'bg-white border-rose-200/90';
};

const statusBadgeClass = (status) => {
  if (status === 'lunas') return 'bg-emerald-100 text-emerald-700';
  if (status === 'bebas') return 'bg-slate-200 text-slate-600';
  return 'bg-rose-100 text-rose-700';
};

const statusBadgeLabel = (status) => {
  if (status === 'lunas') return 'LUNAS';
  if (status === 'bebas') return 'BEBAS';
  return 'BELUM';
};

const tempekMap = computed(() => {
  const map = new Map();
  (props.tempekList || []).forEach((t) => {
    map.set(String(t?.id), t?.nama_tempek || '-');
  });
  return map;
});

const paymentMap = computed(() => {
  const map = new Map();
  if (!props.acara) return map;
  const acaraIdStr = String(props.acara.id);
  (props.pembayaranList || []).forEach((p) => {
    if (p && String(p.acara_id) === acaraIdStr) {
      map.set(String(p.anggota_id), p);
    }
  });
  return map;
});

const allRows = computed(() => {
  if (!props.acara) return [];
  const defaultNominal = Number(props.acara.nominal_iuran) || 0;

  return (props.anggotaList || [])
    .filter((anggota) => {
      if (!anggota || anggota.id === undefined) return false;
      const aid = String(anggota.id);
      const isAktif = !anggota.status || anggota.status === 'aktif';
      return isAktif || paymentMap.value.has(aid) || Boolean(savedOverrides.value[aid]);
    })
    .map((anggota) => {
      const aid = String(anggota.id);
      const basePay = paymentMap.value.get(aid);
      const override = savedOverrides.value[aid];
      const pay = override || basePay || null;

      const status = pay?.status || (isCicilanEvent.value ? 'bebas' : 'belum_bayar');

      let nominalTagihan = 0;
      if (status !== 'bebas') {
        if (pay && pay.nominal_tagihan !== null && pay.nominal_tagihan !== undefined && pay.nominal_tagihan !== '') {
          nominalTagihan = Number(pay.nominal_tagihan) || 0;
        } else {
          nominalTagihan = defaultNominal;
        }
      }

      let terbayar = Number(pay?.nominal_terbayar) || 0;
      if (status === 'lunas' && terbayar <= 0) {
        terbayar = nominalTagihan;
      }

      const sisa = status === 'belum_bayar' ? Math.max(0, nominalTagihan - terbayar) : 0;

      return {
        anggota,
        tempekName: anggota.nama_tempek || tempekMap.value.get(String(anggota.tempek_id)) || '-',
        status,
        nominalTagihan,
        terbayar,
        sisa
      };
    })
    .sort((a, b) => {
      const tDiff = String(a.tempekName).localeCompare(String(b.tempekName), 'id');
      if (tDiff !== 0) return tDiff;
      return String(a.anggota.nama || '').localeCompare(String(b.anggota.nama || ''), 'id');
    });
});

const summary = computed(() => {
  let totalTagihan = 0;
  let totalTerkumpul = 0;
  let totalSisa = 0;
  let wajibCount = 0;
  let lunasCount = 0;
  let bebasCount = 0;

  allRows.value.forEach((row) => {
    if (row.status === 'bebas') {
      bebasCount++;
      return;
    }
    wajibCount++;
    totalTagihan += row.nominalTagihan;
    totalTerkumpul += row.terbayar;
    totalSisa += row.sisa;
    if (row.status === 'lunas') lunasCount++;
  });

  const persenLunas = isCicilanEvent.value
    ? (totalTagihan > 0 ? Math.min(100, Math.round((totalTerkumpul / totalTagihan) * 100)) : 0)
    : (wajibCount > 0 ? Math.min(100, Math.round((lunasCount / wajibCount) * 100)) : 0);

  return { totalTagihan, totalTerkumpul, totalSisa, wajibCount, lunasCount, bebasCount, persenLunas };
});

const filteredRows = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  return allRows.value.filter((row) => {
    if (selectedTempekId.value && String(row.anggota.tempek_id) !== String(selectedTempekId.value)) {
      return false;
    }
    if (filterStatus.value !== 'semua' && row.status !== filterStatus.value) {
      return false;
    }
    if (q && !String(row.anggota.nama || '').toLowerCase().includes(q)) {
      return false;
    }
    return true;
  });
});

// Helper input draft per anggota (aman saat baris lain disimpan & refresh)
const getDraftValue = (row) => {
  const aid = String(row.anggota.id);
  if (Object.prototype.hasOwnProperty.call(draftNominal.value, aid)) {
    return draftNominal.value[aid];
  }
  return row.status !== 'bebas' && row.nominalTagihan > 0 ? String(row.nominalTagihan) : '';
};

const onDraftInput = (anggotaId, val) => {
  const aid = String(anggotaId);
  draftNominal.value = { ...draftNominal.value, [aid]: val };
};

const parseNominalInput = (raw) => {
  const trimmed = String(raw ?? '').trim();
  if (trimmed === '') return { valid: true, value: 0 };
  if (trimmed.startsWith('-')) return { valid: false, value: 0 };
  const digits = trimmed.replace(/[^0-9]/g, '');
  if (!digits) return { valid: false, value: 0 };
  return { valid: true, value: Number(digits) };
};

const clearFeedbackLater = (aid) => {
  setTimeout(() => {
    if (rowFeedback.value[aid]) {
      const next = { ...rowFeedback.value };
      delete next[aid];
      rowFeedback.value = next;
    }
  }, 3000);
};

const saveNominalValue = async (row, nominal) => {
  if (!props.acara) return;
  const aid = String(row.anggota.id);
  savingId.value = aid;

  try {
    const res = await cpsApi.setNominalTagihan(props.acara.id, row.anggota.id, nominal);
    if (res.data?.status === 'success' && res.data?.data) {
      savedOverrides.value = {
        ...savedOverrides.value,
        [aid]: {
          status: res.data.data.status,
          nominal_tagihan: res.data.data.nominal_tagihan,
          nominal_terbayar: res.data.data.nominal_terbayar
        }
      };

      const nextDraft = { ...draftNominal.value };
      delete nextDraft[aid];
      draftNominal.value = nextDraft;

      rowFeedback.value = {
        ...rowFeedback.value,
        [aid]: { type: 'success', text: res.data.message || 'Tersimpan.' }
      };
      clearFeedbackLater(aid);
      emit('refresh');
    } else {
      rowFeedback.value = {
        ...rowFeedback.value,
        [aid]: { type: 'error', text: res.data?.message || 'Gagal menyimpan nominal.' }
      };
    }
  } catch (err) {
    rowFeedback.value = {
      ...rowFeedback.value,
      [aid]: { type: 'error', text: 'Gagal terhubung ke server.' }
    };
  } finally {
    savingId.value = '';
  }
};

const simpanNominal = async (row) => {
  const aid = String(row.anggota.id);
  const raw = getDraftValue(row);
  const parsed = parseNominalInput(raw);

  if (!parsed.valid) {
    rowFeedback.value = {
      ...rowFeedback.value,
      [aid]: { type: 'error', text: 'Masukkan angka nominal yang valid (contoh: 70000).' }
    };
    return;
  }

  await saveNominalValue(row, parsed.value);
};

const setBebas = async (row) => {
  await saveNominalValue(row, 0);
};

const ubahStatusManual = async (row, newStatus) => {
  if (!props.acara) return;
  if (row.status === 'lunas' && newStatus !== 'lunas') {
    const labelBaru = newStatus === 'bebas' ? 'Bebas' : 'Belum Bayar';
    if (
      !confirm(
        `Ubah status "${row.anggota.nama}" dari LUNAS menjadi ${labelBaru}?\n\nLog kas masuk yang sudah tercatat untuk tagihan ini akan otomatis dibalik.`
      )
    ) {
      return;
    }
  }

  const aid = String(row.anggota.id);
  savingId.value = aid;
  try {
    const res = await cpsApi.updateStatusPembayaran({
      acara_id: props.acara.id,
      anggota_id: row.anggota.id,
      status: newStatus,
      metode: manualMetode.value === 'transfer' ? 'transfer' : 'tunai'
    });
    if (res.data?.status === 'success') {
      emit('refresh');
    } else {
      alert(res.data?.message || 'Gagal memperbarui status.');
    }
  } catch (err) {
    alert('Gagal terhubung ke server.');
  } finally {
    savingId.value = '';
  }
};

const resetState = () => {
  searchQuery.value = '';
  selectedTempekId.value = '';
  filterStatus.value = 'semua';
  draftNominal.value = {};
  savedOverrides.value = {};
  rowFeedback.value = {};
  savingId.value = '';
  manualMetode.value = 'tunai';
};

watch(() => props.pembayaranList, () => {
  savedOverrides.value = {};
});

watch(() => props.show, (isOpen) => {
  if (isOpen) {
    resetState();
    loadTalanganInfo();
  } else {
    talanganInfo.value = null;
  }
});

watch(() => props.acara?.id, () => {
  resetState();
  loadTalanganInfo();
});
</script>