<template>
  <div class="bg-white p-4 sm:p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">

    <!-- Header Section -->
    <div class="flex items-center gap-3 border-b border-slate-100 pb-3">
      <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-base shadow-2xs">
        🔍
      </div>
      <div>
        <h2 class="text-sm sm:text-base font-extrabold text-slate-800">Cek Tunggakan Saya</h2>
        <p class="text-[11px] text-slate-400 font-medium">Pilih Tempek lalu pilih Nama Anda</p>
      </div>
    </div>

    <!-- Dropdown Selector (2 Kolom Layout) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">1. Pilih Tempek</label>
        <select
          v-model="selectedTempekId"
          @change="selectedAnggotaId = null"
          class="w-full border border-slate-200 rounded-xl p-2.5 sm:p-3 text-xs sm:text-sm font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none transition"
        >
          <option :value="null">-- Pilih Tempek --</option>
          <option v-for="t in (tempekList || [])" :key="t?.id" :value="t?.id">{{ t?.nama_tempek }}</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-bold text-slate-700 mb-1.5">2. Pilih Nama Anda</label>
        <select
          v-model="selectedAnggotaId"
          :disabled="!selectedTempekId"
          class="w-full border border-slate-200 rounded-xl p-2.5 sm:p-3 text-xs sm:text-sm font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none disabled:bg-slate-100 disabled:text-slate-400 transition"
        >
          <option :value="null">-- Pilih Nama --</option>
          <option v-for="a in filteredAnggota" :key="a?.id" :value="a?.id">
            {{ a?.nama }}{{ getAnggotaStatusLabel(a) }}
          </option>
        </select>
      </div>
    </div>

    <!-- Result Card -->
    <div v-if="selectedAnggotaId" class="pt-2 space-y-2.5">
      <div
        v-if="selectedAnggota && selectedAnggota.status && selectedAnggota.status !== 'aktif'"
        class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold"
      >
        ℹ️ Status Anggota: {{ selectedAnggota.status === 'meninggal' ? 'Meninggal' : 'Nonaktif' }} (menampilkan sisa tagihan yang tercatat saja).
      </div>
      <!-- Jika Tidak Ada Tunggakan -->
      <div
        v-if="listTunggakan.length === 0"
        class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-2.5 shadow-2xs"
      >
        <span class="text-xl">✅</span>
        <div>
          <p class="font-extrabold">Status Lunas!</p>
          <p class="text-[11px] font-normal text-emerald-700">Anda telah melunasi seluruh iuran wajib dan patus acara aktif saat ini.</p>
        </div>
      </div>

      <!-- Jika Ada Tunggakan -->
      <div v-else class="bg-slate-50/80 p-4 rounded-2xl border border-slate-200/80 space-y-3">
        <!-- Rincian Total -->
        <div class="flex justify-between items-center border-b border-slate-200 pb-2.5">
          <span class="text-xs font-bold text-slate-600">
            Total Tunggakan ({{ listTunggakan.length }} tagihan):
          </span>
          <span class="text-base sm:text-lg font-black text-rose-600">
            Rp {{ formatRupiah(totalNominalTunggakan) }}
          </span>
        </div>

        <!-- Daftar Card Tagihan Belum Lunas -->
        <div class="space-y-2.5">
          <div
            v-for="item in listTunggakan"
            :key="item.id"
            class="p-3.5 rounded-xl border flex justify-between items-center gap-3 shadow-2xs transition"
            :class="item.isCicilan
              ? 'bg-rose-50/40 border-rose-200 hover:border-rose-300'
              : 'bg-white border-slate-200/90 hover:border-slate-300'"
          >
            <!-- Kolom Kiri: Judul, Badge, Detail Tanggal / Cicilan -->
            <div class="min-w-0 flex-1 space-y-1">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-bold text-slate-800 text-xs sm:text-sm break-words leading-tight">
                  {{ item.nama_acara }}
                </span>
                <!-- Badge Kategori -->
                <span
                  class="shrink-0 px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase tracking-wider"
                  :class="getKategoriBadgeClass(item.kategori)"
                >
                  {{ getKategoriLabel(item.kategori) }}
                </span>
              </div>

              <p v-if="item.terbayar > 0" class="text-[10px] sm:text-[11px] text-slate-500 font-medium">
                Total Rp {{ formatRupiah(item.total_awal) }} · Terbayar
                <span class="font-bold text-emerald-700">Rp {{ formatRupiah(item.terbayar) }}</span>
              </p>
              <p v-else-if="item.isCicilan" class="text-[10px] sm:text-[11px] text-rose-600/90 font-medium">
                Bisa dicicil<span v-if="formatDate(item.tanggal)"> · {{ formatDate(item.tanggal) }}</span>
              </p>
              <p v-else-if="formatDate(item.tanggal)" class="text-[10px] sm:text-[11px] text-slate-400 font-medium">
                {{ formatDate(item.tanggal) }}
              </p>
            </div>

            <!-- Kolom Kanan: Sisa / Nominal (Terkunci di Kanan) -->
            <div class="shrink-0 text-right">
              <p v-if="item.terbayar > 0" class="text-[9px] font-bold uppercase tracking-wide text-slate-400 leading-none mb-0.5">
                Sisa
              </p>
              <span class="font-extrabold text-rose-600 text-xs sm:text-sm whitespace-nowrap">
                Rp {{ formatRupiah(item.sisa) }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
  tempekList: { type: Array, default: () => [] },
  anggotaList: { type: Array, default: () => [] },
  acaraList: { type: Array, default: () => [] },
  pembayaranList: { type: Array, default: () => [] }
});

const selectedTempekId = ref(null);
const selectedAnggotaId = ref(null);

const formatRupiah = (val) => new Intl.NumberFormat('id-ID').format(Number(val) || 0);

const formatDate = (str) => {
  if (!str || str === '0000-00-00') return '';
  const datePart = String(str).split('T')[0].split(' ')[0];
  const parts = datePart.split('-');
  if (parts.length === 3) {
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
  }
  return str;
};

const getKategoriBadgeClass = (kategori) => {
  if (kategori === 'Duka') return 'bg-slate-100 text-slate-800 ring-1 ring-slate-300';
  if (kategori === 'Iuran Wajib') return 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200';
  return 'bg-pink-50 text-pink-700 ring-1 ring-pink-200';
};

const getKategoriLabel = (kategori) => {
  if (kategori === 'Duka') return '🖤 Duka Cita';
  if (kategori === 'Iuran Wajib') return '📅 Iuran Wajib';
  return '🎉 Suka Cita';
};

const resolveTotalAwal = (acara, payRow) => {
  const override = payRow?.nominal_tagihan;
  if (override !== null && override !== undefined && override !== '') {
    return Number(override) || 0;
  }
  return Number(acara?.nominal_iuran) || 0;
};

const getSortPriority = (item) => {
  if (item.isCicilan) return 1;
  if (item.kategori === 'Iuran Wajib') return 2;
  return 3;
};

const activeAcaraList = computed(() =>
  (props.acaraList || []).filter((a) => a && a.status === 'aktif')
);

const isAnggotaAktif = (a) => Boolean(a) && (!a.status || a.status === 'aktif');

const getAnggotaStatusLabel = (a) => {
  if (a?.status === 'meninggal') return ' [Meninggal]';
  if (a?.status === 'nonaktif') return ' [Nonaktif]';
  return '';
};

const getTunggakanForAnggota = (anggota) => {
  if (!anggota) return [];
  const aid = String(anggota.id);
  const nonAktif = !isAnggotaAktif(anggota);

  const payMap = new Map();
  (props.pembayaranList || []).forEach((p) => {
    if (p && String(p.anggota_id) === aid) {
      payMap.set(String(p.acara_id), p);
    }
  });

  return activeAcaraList.value
    .map((ac) => {
      const pay = payMap.get(String(ac.id));

      // Jika sudah lunas atau bebas iuran -> lewati
      if (pay && pay.status !== 'belum_bayar') return null;

      // Anggota nonaktif/meninggal tidak dibuatkan tagihan fiktif bila belum punya baris pembayaran
      if (nonAktif && !pay) return null;

      const isCicilan = Number(ac?.nominal_iuran) === 0;
      // Acara nominal 0 tanpa baris pembayaran dianggap bebas (tidak ditagih)
      if (!pay && isCicilan) return null;

      const totalAwal = resolveTotalAwal(ac, pay);
      const terbayar = Number(pay?.nominal_terbayar) || 0;
      const sisa = Math.max(0, totalAwal - terbayar);

      if (sisa <= 0) return null;

      return {
        id: ac.id,
        nama_acara: ac.nama_acara,
        kategori: ac.kategori,
        tanggal: ac.tanggal,
        isCicilan,
        total_awal: totalAwal,
        terbayar,
        sisa
      };
    })
    .filter(Boolean)
    .sort((a, b) => {
      const pDiff = getSortPriority(a) - getSortPriority(b);
      if (pDiff !== 0) return pDiff;
      const tDiff = String(a.tanggal || '').localeCompare(String(b.tanggal || ''));
      if (tDiff !== 0) return tDiff;
      return Number(a.id || 0) - Number(b.id || 0);
    });
};

const filteredAnggota = computed(() => {
  if (!selectedTempekId.value) return [];
  return (props.anggotaList || [])
    .filter((a) => {
      if (!a || String(a.tempek_id) !== String(selectedTempekId.value)) return false;
      if (isAnggotaAktif(a)) return true;
      // Sembunyikan anggota nonaktif/meninggal jika sudah tidak punya tunggakan aktif
      return getTunggakanForAnggota(a).length > 0;
    })
    .sort((a, b) => String(a?.nama || '').localeCompare(String(b?.nama || ''), 'id'));
});

const selectedAnggota = computed(() => {
  if (!selectedAnggotaId.value) return null;
  return (
    (props.anggotaList || []).find((a) => a && String(a.id) === String(selectedAnggotaId.value)) ||
    null
  );
});

const listTunggakan = computed(() => getTunggakanForAnggota(selectedAnggota.value));

const totalNominalTunggakan = computed(() =>
  listTunggakan.value.reduce((sum, item) => sum + item.sisa, 0)
);
</script>