<template>
  <div
    v-if="acara"
    @click="$emit('click-card', acara)"
    class="bg-white rounded-2xl shadow-sm hover:shadow-md transition-all duration-200 p-4 sm:p-5 border border-slate-100 flex flex-col justify-between relative overflow-hidden group cursor-pointer hover:border-indigo-300"
  >
    <!-- Accent Line -->
    <div class="absolute top-0 left-0 right-0 h-1.5" :class="accentClass"></div>

    <div>
      <div class="flex justify-between items-center gap-2 mb-3 pt-1">
        <span
          class="px-2.5 py-1 rounded-full text-[11px] font-bold tracking-wide uppercase shadow-sm"
          :class="badgeClass"
        >
          {{ badgeLabel }}
        </span>
        <span v-if="formattedDate" class="text-[11px] font-medium text-slate-400 flex items-center gap-1 shrink-0">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
          {{ formattedDate }}
        </span>
      </div>

      <h3 class="font-bold text-slate-900 text-base sm:text-lg mb-1 leading-snug group-hover:text-indigo-600 transition-colors flex items-start justify-between gap-2">
        <span class="min-w-0 break-words">{{ acara?.nama_acara }}</span>
        <span class="text-xs text-indigo-500 font-normal underline shrink-0 mt-1">Detail &rarr;</span>
      </h3>

      <p class="text-xs text-slate-500 mb-4">
        <span class="font-semibold text-slate-700">Tarif:</span>
        <span v-if="isCicilanEvent"> Nominal khusus per anggota (bisa cicil)</span>
        <span v-else> Rp {{ formatRupiah(acara?.nominal_iuran) }} / anggota</span>
      </p>

      <!-- Progress Box -->
      <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 space-y-2 mb-2">
        <div class="flex justify-between items-baseline gap-2 text-xs">
          <span class="text-slate-500 font-medium">Dana Terkumpul:</span>
          <span class="font-extrabold text-slate-900 text-sm whitespace-nowrap">
            Rp {{ formatRupiah(stats.totalTerkumpul) }}
          </span>
        </div>

        <div v-if="isCicilanEvent && stats.totalTagihan > 0" class="flex justify-between items-baseline gap-2 text-[11px]">
          <span class="text-slate-400 font-medium">
            Dari total tagihan Rp {{ formatRupiah(stats.totalTagihan) }}
          </span>
          <span
            class="font-bold whitespace-nowrap"
            :class="stats.totalSisa > 0 ? 'text-rose-600' : 'text-emerald-600'"
          >
            {{ stats.totalSisa > 0 ? 'Sisa Rp ' + formatRupiah(stats.totalSisa) : 'Lunas semua' }}
          </span>
        </div>

        <div class="w-full bg-slate-200 h-2.5 rounded-full overflow-hidden p-0.5">
          <div
            class="h-full rounded-full transition-all duration-500 shadow-sm"
            :class="stats.persen === 100 && stats.wajibCount > 0 ? 'bg-emerald-500' : 'bg-gradient-to-r from-indigo-500 to-indigo-600'"
            :style="{ width: stats.persen + '%' }"
          ></div>
        </div>

        <div class="flex justify-between items-center gap-2 text-[11px] text-slate-500 pt-0.5 font-medium">
          <span v-if="isCicilanEvent">
            <template v-if="stats.wajibCount === 0">Belum ada tagihan diinput</template>
            <template v-else>{{ stats.lunasCount }} dari {{ stats.wajibCount }} tertagih lunas</template>
          </span>
          <span v-else>
            {{ stats.lunasCount }} dari {{ stats.wajibCount }} Lunas
            <span v-if="stats.bebasCount > 0" class="text-slate-400">({{ stats.bebasCount }} bebas)</span>
          </span>
          <span
            class="font-bold shrink-0"
            :class="stats.persen === 100 && stats.wajibCount > 0 ? 'text-emerald-600' : 'text-indigo-600'"
          >
            {{ stats.persen }}%
          </span>
        </div>
      </div>

      <p class="text-[10px] text-center text-slate-400 italic">
        {{ isAdmin && isCicilanEvent ? 'Klik kartu untuk input / ubah nominal per anggota' : 'Klik kartu untuk melihat status anggota' }}
      </p>
    </div>

    <!-- Admin Action Button -->
    <div v-if="isAdmin" class="pt-3">
      <button
        @click.stop="$emit('selesaikan', acara?.id)"
        type="button"
        class="w-full py-2.5 sm:py-2 bg-emerald-600 hover:bg-emerald-700 active:scale-[0.99] text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center justify-center gap-1.5"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
        {{ acara?.kategori === 'Iuran Wajib' ? 'Tutup & Arsipkan Tagihan' : 'Serahkan Dana & Selesai' }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  acara: { type: Object, default: () => null },
  pembayaranList: { type: Array, default: () => [] },
  totalAnggota: { type: Number, default: 0 },
  isAdmin: { type: Boolean, default: false }
});

defineEmits(['selesaikan', 'click-card']);

const formatRupiah = (val) => new Intl.NumberFormat('id-ID').format(Number(val) || 0);

const isCicilanEvent = computed(
  () => Boolean(props.acara) && Number(props.acara.nominal_iuran) === 0
);

const formattedDate = computed(() => {
  const str = props.acara?.tanggal;
  if (!str || str === '0000-00-00') return '';
  const datePart = String(str).split('T')[0].split(' ')[0];
  const parts = datePart.split('-');
  return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : str;
});

const accentClass = computed(() => {
  const k = props.acara?.kategori;
  if (k === 'Duka') return 'bg-slate-700';
  if (k === 'Iuran Wajib') return 'bg-gradient-to-r from-indigo-500 to-blue-600';
  return 'bg-gradient-to-r from-pink-500 to-rose-500';
});

const badgeClass = computed(() => {
  const k = props.acara?.kategori;
  if (k === 'Duka') return 'bg-slate-100 text-slate-800 ring-1 ring-slate-300';
  if (k === 'Iuran Wajib') return 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200';
  return 'bg-pink-50 text-pink-700 ring-1 ring-pink-200';
});

const badgeLabel = computed(() => {
  const k = props.acara?.kategori;
  if (k === 'Duka') return '🖤 Duka Cita';
  if (k === 'Iuran Wajib') return '📅 Iuran Wajib';
  return '🎉 Suka Cita';
});

const stats = computed(() => {
  const empty = {
    lunasCount: 0,
    bebasCount: 0,
    wajibCount: 0,
    totalTagihan: 0,
    totalTerkumpul: 0,
    totalSisa: 0,
    persen: 0
  };
  if (!props.acara) return empty;

  const acaraIdStr = String(props.acara.id);
  const defaultNominal = Number(props.acara.nominal_iuran) || 0;
  const rows = (props.pembayaranList || []).filter(
    (p) => p && String(p.acara_id) === acaraIdStr
  );

  let lunasCount = 0;
  let belumCount = 0;
  let bebasCount = 0;
  let totalTagihan = 0;
  let totalTerkumpul = 0;

  rows.forEach((p) => {
    if (p.status === 'bebas') {
      bebasCount++;
      return;
    }

    const hasOverride =
      p.nominal_tagihan !== null &&
      p.nominal_tagihan !== undefined &&
      p.nominal_tagihan !== '';
    const nominalTagihan = hasOverride ? (Number(p.nominal_tagihan) || 0) : defaultNominal;

    let terbayar = Number(p.nominal_terbayar) || 0;
    if (p.status === 'lunas' && terbayar <= 0) {
      terbayar = nominalTagihan;
    }

    if (p.status === 'lunas') {
      lunasCount++;
    } else if (p.status === 'belum_bayar') {
      belumCount++;
    } else {
      return;
    }

    totalTagihan += nominalTagihan;
    totalTerkumpul += terbayar;
  });

  if (isCicilanEvent.value) {
    const wajibCount = lunasCount + belumCount;
    const totalSisa = Math.max(0, totalTagihan - totalTerkumpul);
    const persen = totalTagihan > 0
      ? Math.min(100, Math.round((totalTerkumpul / totalTagihan) * 100))
      : 0;

    return { lunasCount, bebasCount, wajibCount, totalTagihan, totalTerkumpul, totalSisa, persen };
  }

  const trackedWajib = lunasCount + belumCount;
  const wajibCount = props.totalAnggota > 0
    ? Math.max(trackedWajib, props.totalAnggota - bebasCount)
    : trackedWajib;
  const untrackedCount = Math.max(0, wajibCount - trackedWajib);
  totalTagihan += untrackedCount * defaultNominal;

  const totalSisa = Math.max(0, totalTagihan - totalTerkumpul);
  const persen = wajibCount > 0
    ? Math.min(100, Math.round((lunasCount / wajibCount) * 100))
    : 0;

  return { lunasCount, bebasCount, wajibCount, totalTagihan, totalTerkumpul, totalSisa, persen };
});
</script>