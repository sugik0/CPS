<template>
  <div v-if="show" class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-4xl w-full max-h-[92vh] overflow-y-auto p-4 sm:p-6 shadow-2xl space-y-4">

      <!-- Header Modal -->
      <div class="flex justify-between items-center border-b border-slate-100 pb-3">
        <div>
          <h3 class="text-base sm:text-lg font-extrabold text-slate-900">📊 Laporan &amp; Rekapitulasi Suka Duka</h3>
          <p class="text-xs text-slate-500">Penerimaan iuran per periode &amp; rekap rincian tunggakan anggota</p>
        </div>
        <button @click="$emit('close')" type="button" class="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-100 font-bold">✕</button>
      </div>

      <!-- Tab Switcher -->
      <div class="flex bg-slate-100 p-1 rounded-xl text-xs font-bold">
        <button
          @click="activeTab = 'penerimaan'"
          type="button"
          class="flex-1 py-2.5 rounded-lg transition"
          :class="activeTab === 'penerimaan' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
        >
          💰 1. Penerimaan Uang per Periode
        </button>
        <button
          @click="activeTab = 'tunggakan'"
          type="button"
          class="flex-1 py-2.5 rounded-lg transition"
          :class="activeTab === 'tunggakan' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
        >
          ⚠️ 2. Rekap Tunggakan Anggota
        </button>
      </div>

      <!-- ================= TAB 1: PENERIMAAN UANG PER PERIODE ================= -->
      <div v-if="activeTab === 'penerimaan'" class="space-y-4">
        <!-- Filter Tanggal, Kategori & Tombol Export -->
        <div class="bg-indigo-50/50 p-3.5 rounded-xl border border-indigo-100 flex flex-wrap items-end justify-between gap-3">
          <div class="flex flex-wrap items-end gap-2.5 flex-1">
            <div class="min-w-[125px] flex-1">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Dari Tanggal</label>
              <input v-model="filterTgl.mulai" type="date" class="w-full border border-slate-200 rounded-xl p-2 text-xs font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
            </div>
            <div class="min-w-[125px] flex-1">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Sampai Tanggal</label>
              <input v-model="filterTgl.selesai" type="date" class="w-full border border-slate-200 rounded-xl p-2 text-xs font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
            </div>
            <div v-if="hasKategoriPenerimaan" class="min-w-[130px] flex-1">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Kategori</label>
              <select v-model="filterKategori" class="w-full border border-slate-200 rounded-xl p-2 text-xs font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <option value="semua">Semua Kategori</option>
                <option value="Iuran Wajib">Iuran Wajib</option>
                <option value="Suka">Suka Cita</option>
                <option value="Duka">Duka Cita</option>
              </select>
            </div>
            <button @click="loadPenerimaan" :disabled="loadingPenerimaan" type="button" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5">
              <span>🔍</span>
              <span>{{ loadingPenerimaan ? 'Memuat...' : 'Tampilkan' }}</span>
            </button>
          </div>

          <!-- Tombol Export PDF -->
          <button
            @click="exportPdfPenerimaan"
            :disabled="isExporting || filteredPenerimaan.length === 0"
            type="button"
            class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-2xs transition flex items-center gap-1.5 shrink-0"
          >
            <span>🖨️</span>
            <span>{{ isExporting ? 'Mencetak...' : 'Export PDF' }}</span>
          </button>
        </div>

        <div
          v-if="errorPenerimaan"
          class="px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold"
        >
          ❌ {{ errorPenerimaan }}
        </div>

        <!-- AREA CETAK LAPORAN PENERIMAAN (Inline Hex Anti-oklch) -->
        <div id="print-area-penerimaan" style="background-color: #ffffff; color: #0f172a;" class="p-4 space-y-4">
          <!-- Kop Cetak -->
          <div style="border-bottom: 2px solid #0f172a; padding-bottom: 12px; text-align: center;">
            <h2 style="font-size: 16px; font-weight: 900; color: #0f172a; text-transform: uppercase;">LAPORAN PENERIMAAN KEUANGAN SUKA DUKA</h2>
            <p style="font-size: 12px; font-weight: 600; color: #475569; margin-top: 2px;">
              Periode Tanggal: {{ formatDateSimple(filterTgl.mulai) || '-' }} s/d {{ formatDateSimple(filterTgl.selesai) || '-' }}
              <span v-if="filterKategori !== 'semua'"> · Kategori: {{ filterKategori }}</span>
            </p>
          </div>

          <!-- Ringkasan Total -->
          <div style="background-color: #ecfdf5; border: 1px solid #a7f3d0; padding: 14px 16px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div>
              <p style="font-size: 11px; font-weight: 700; color: #065f46; text-transform: uppercase;">Total Uang Diterima</p>
              <p style="font-size: 12px; color: #047857; margin-top: 2px;">
                Jumlah Transaksi: {{ filteredPenerimaan.length }} transaksi
                <span v-if="jumlahTransaksiCicilan > 0"> ({{ jumlahTransaksiCicilan }} cicilan)</span>
              </p>
            </div>
            <p style="font-size: 20px; font-weight: 900; color: #047857; white-space: nowrap;">
              Rp {{ formatRupiah(displayTotalPenerimaan) }}
            </p>
          </div>

          <!-- Tabel Penerimaan -->
          <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 11px;">
              <thead>
                <tr style="background-color: #f1f5f9; color: #334155; border-bottom: 1px solid #cbd5e1; font-weight: 700;">
                  <th style="padding: 9px 8px;">No</th>
                  <th style="padding: 9px 8px;">Tgl Bayar</th>
                  <th style="padding: 9px 8px;">Nama Anggota</th>
                  <th style="padding: 9px 8px;">Tempek</th>
                  <th style="padding: 9px 8px;">Acara / Tagihan Dibayar</th>
                  <th style="padding: 9px 8px; text-align: right;">Nominal Masuk</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="filteredPenerimaan.length === 0">
                  <td colspan="6" style="padding: 24px; text-align: center; color: #94a3b8;">
                    {{ errorPenerimaan ? 'Gagal memuat data penerimaan.' : 'Tidak ada data penerimaan pada filter ini.' }}
                  </td>
                </tr>
                <tr
                  v-for="(row, idx) in filteredPenerimaan"
                  :key="row.id || idx"
                  style="border-bottom: 1px solid #f1f5f9; page-break-inside: avoid; break-inside: avoid;"
                >
                  <td style="padding: 9px 8px; color: #94a3b8; font-weight: 600; vertical-align: top;">{{ idx + 1 }}</td>
                  <td style="padding: 9px 8px; font-weight: 600; color: #334155; white-space: nowrap; vertical-align: top;">
                    {{ formatDateFull(row.tgl_bayar) || '-' }}
                  </td>
                  <td style="padding: 9px 8px; font-weight: 700; color: #0f172a; vertical-align: top;">
                    {{ row.nama_anggota || '-' }}
                  </td>
                  <td style="padding: 9px 8px; color: #64748b; white-space: nowrap; vertical-align: top;">
                    {{ row.nama_tempek || '-' }}
                  </td>
                  <td style="padding: 9px 8px; color: #334155; vertical-align: top;">
                    <div style="font-weight: 600; color: #0f172a;">{{ row.nama_acara || '-' }}</div>
                    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 4px; margin-top: 3px;">
                      <span
                        v-if="row.kategori"
                        :style="getKategoriBadgeStyle(row.kategori)"
                      >
                        {{ getKategoriLabel(row.kategori) }}
                      </span>
                      <span
                        v-if="row.jenis === 'keluar' || row.nominal_masuk < 0"
                        style="display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; background-color: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;"
                      >
                        Koreksi/Batal
                      </span>
                      <span
                        v-else-if="row.jenis_bayar === 'cicilan'"
                        style="display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;"
                      >
                        Cicilan
                      </span>
                      <span
                        v-else-if="row.jenis_bayar === 'pelunasan'"
                        style="display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;"
                      >
                        Pelunasan
                      </span>
                      <span
                        :style="row.metode === 'transfer'
                          ? 'display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe;'
                          : 'display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;'"
                      >
                        {{ row.metode === 'transfer' ? 'Transfer' : 'Tunai' }}
                      </span>
                      <span
                        v-if="row.sisa_val > 0"
                        style="font-size: 10px; font-weight: 700; color: #b91c1c;"
                      >
                        Sisa: Rp {{ formatRupiah(row.sisa_val) }}
                      </span>
                    </div>
                  </td>
                  <td
                    :style="{
                      padding: '9px 8px',
                      fontWeight: '700',
                      color: row.nominal_masuk < 0 ? '#b91c1c' : '#047857',
                      textAlign: 'right',
                      whiteSpace: 'nowrap',
                      verticalAlign: 'top'
                    }"
                  >
                    Rp {{ formatRupiah(row.nominal_masuk) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Tanda Tangan Pengurus -->
          <div style="padding-top: 24px; display: flex; justify-content: space-between; text-align: center; font-size: 12px; color: #334155; font-weight: 600; page-break-inside: avoid; break-inside: avoid;">
            <div style="flex: 1;">
              <p>Mengetahui,</p>
              <p style="font-weight: 700; margin-top: 4px;">Ketua Suka Duka</p>
              <div style="height: 60px;"></div>
              <p style="font-weight: 700; border-bottom: 1px solid #94a3b8; display: inline-block; padding: 0 32px;">( .................................... )</p>
            </div>
            <div style="flex: 1;">
              <p>Denpasar, {{ formatDateSimple(printedAt) }}</p>
              <p style="font-weight: 700; margin-top: 4px;">Bendahara / Pengurus</p>
              <div style="height: 60px;"></div>
              <p style="font-weight: 700; border-bottom: 1px solid #94a3b8; display: inline-block; padding: 0 32px;">( .................................... )</p>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB 2: REKAP TUNGGAKAN ANGGOTA ================= -->
      <div v-else class="space-y-4">
        <!-- Search, Filter Tempek & Export PDF Button -->
        <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-2.5">
          <input
            v-model="searchAnggota"
            type="text"
            placeholder="🔍 Cari nama anggota / tempek..."
            class="flex-1 border border-slate-200 rounded-xl p-2.5 text-xs font-medium bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
          />

          <select
            v-if="tempekOptions.length > 0"
            v-model="filterTempekTunggakan"
            class="border border-slate-200 rounded-xl p-2.5 text-xs font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none sm:w-44"
          >
            <option value="">Semua Tempek</option>
            <option v-for="tName in tempekOptions" :key="tName" :value="tName">
              {{ tName }}
            </option>
          </select>

          <div class="flex items-center gap-2">
            <button @click="loadTunggakan" :disabled="loadingTunggakan" type="button" class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
              <span>🔄</span>
              <span>{{ loadingTunggakan ? 'Memuat...' : 'Refresh' }}</span>
            </button>
            <button
              @click="exportPdfTunggakan"
              :disabled="isExporting || filteredTunggakan.length === 0"
              type="button"
              class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-2xs transition flex items-center justify-center gap-1.5"
            >
              <span>🖨️</span>
              <span>{{ isExporting ? 'Mencetak...' : 'Export PDF' }}</span>
            </button>
          </div>
        </div>

        <div
          v-if="errorTunggakan"
          class="px-3.5 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold"
        >
          ❌ {{ errorTunggakan }}
        </div>

        <!-- AREA CETAK REKAP TUNGGAKAN (Inline Hex Anti-oklch) -->
        <div id="print-area-tunggakan" style="background-color: #ffffff; color: #0f172a;" class="p-4 space-y-4">
          <!-- Kop Cetak -->
          <div style="border-bottom: 2px solid #0f172a; padding-bottom: 12px; text-align: center;">
            <h2 style="font-size: 16px; font-weight: 900; color: #0f172a; text-transform: uppercase;">REKAPITULASI TUNGGAKAN IURAN SUKA DUKA</h2>
            <p style="font-size: 12px; font-weight: 600; color: #475569; margin-top: 2px;">
              Dicetak Pada: {{ formatDateSimple(printedAt) }}
              <span v-if="filterTempekTunggakan"> · Tempek: {{ filterTempekTunggakan }}</span>
            </p>
          </div>

          <!-- Ringkasan Total Tunggakan -->
          <div style="background-color: #fff1f2; border: 1px solid #fecdd3; padding: 14px 16px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div>
              <p style="font-size: 11px; font-weight: 700; color: #991b1b; text-transform: uppercase;">Total Sisa Tunggakan Belum Lunas</p>
              <p style="font-size: 12px; color: #b91c1c; margin-top: 2px;">
                Jumlah Anggota Menunggak: {{ filteredTunggakan.length }} orang
              </p>
            </div>
            <p style="font-size: 20px; font-weight: 900; color: #b91c1c; white-space: nowrap;">
              Rp {{ formatRupiah(displayTotalTunggakan) }}
            </p>
          </div>

          <!-- Tabel Rekap Tunggakan -->
          <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 11px;">
              <thead>
                <tr style="background-color: #f1f5f9; color: #334155; border-bottom: 1px solid #cbd5e1; font-weight: 700;">
                  <th style="padding: 9px 8px;">No</th>
                  <th style="padding: 9px 8px;">Nama Anggota</th>
                  <th style="padding: 9px 8px; white-space: nowrap;">Tempek</th>
                  <th style="padding: 9px 8px; text-align: center; white-space: nowrap;">Qty</th>
                  <th style="padding: 9px 8px;">Rincian Tagihan Belum Lunas</th>
                  <th style="padding: 9px 8px; text-align: right; white-space: nowrap;">Total Sisa</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="filteredTunggakan.length === 0">
                  <td
                    colspan="6"
                    :style="{ padding: '24px', textAlign: 'center', color: errorTunggakan ? '#b91c1c' : '#94a3b8', fontWeight: errorTunggakan ? '700' : '400' }"
                  >
                    {{ errorTunggakan ? `❌ ${errorTunggakan}` : '🎉 Tidak ada tunggakan pada filter ini!' }}
                  </td>
                </tr>
                <tr
                  v-for="(row, idx) in filteredTunggakan"
                  :key="row.anggota_id || idx"
                  style="border-bottom: 1px solid #f1f5f9; page-break-inside: avoid; break-inside: avoid;"
                >
                  <td style="padding: 9px 8px; color: #94a3b8; font-weight: 600; vertical-align: top;">{{ idx + 1 }}</td>
                  <td style="padding: 9px 8px; font-weight: 700; color: #0f172a; vertical-align: top;">
                    <span>{{ row.nama_anggota || '-' }}</span>
                    <span
                      v-if="row.status_anggota === 'meninggal'"
                      style="display: inline-block; margin-left: 4px; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; background-color: #1e293b; color: #ffffff;"
                    >
                      Meninggal
                    </span>
                    <span
                      v-else-if="row.status_anggota === 'nonaktif'"
                      style="display: inline-block; margin-left: 4px; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a;"
                    >
                      Nonaktif
                    </span>
                  </td>
                  <td style="padding: 9px 8px; color: #64748b; white-space: nowrap; vertical-align: top;">{{ row.nama_tempek || '-' }}</td>
                  <td style="padding: 9px 8px; text-align: center; vertical-align: top;">
                    <span style="background-color: #ffe4e6; color: #991b1b; padding: 2px 8px; border-radius: 9999px; font-weight: 700; font-size: 10px;">
                      {{ row.qty }}
                    </span>
                  </td>
                  <td style="padding: 9px 8px; vertical-align: top;">
                    <div style="display: flex; flex-direction: column; gap: 5px;">
                      <div v-for="(ac, aIdx) in row.detail_acara" :key="aIdx" style="font-size: 11px; color: #334155; line-height: 1.35;">
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 4px;">
                          <span style="color: #ef4444; font-weight: 900;">•</span>
                          <span style="font-weight: 600; color: #0f172a;">{{ ac.nama_acara }}</span>
                          <span
                            v-if="ac.kategori"
                            :style="getKategoriBadgeStyle(ac.kategori)"
                          >
                            {{ getKategoriLabel(ac.kategori) }}
                          </span>
                          <span v-if="formatDateSimple(ac.tanggal)" style="color: #94a3b8; font-size: 10px;">
                            ({{ formatDateSimple(ac.tanggal) }})
                          </span>
                          <span style="font-weight: 700; color: #b91c1c;">
                            {{ ac.terbayar > 0 ? 'Sisa ' : '' }}Rp {{ formatRupiah(ac.sisa) }}
                          </span>
                        </div>
                        <div
                          v-if="ac.terbayar > 0"
                          style="padding-left: 10px; font-size: 10px; color: #64748b; margin-top: 1px;"
                        >
                          Total awal Rp {{ formatRupiah(ac.total_awal) }} · Terbayar
                          <span style="font-weight: 700; color: #047857;">Rp {{ formatRupiah(ac.terbayar) }}</span>
                        </div>
                      </div>
                    </div>
                  </td>
                  <td style="padding: 9px 8px; font-weight: 900; color: #b91c1c; text-align: right; white-space: nowrap; vertical-align: top;">
                    Rp {{ formatRupiah(row.total_tunggakan) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Tanda Tangan Pengurus -->
          <div style="padding-top: 24px; display: flex; justify-content: space-between; text-align: center; font-size: 12px; color: #334155; font-weight: 600; page-break-inside: avoid; break-inside: avoid;">
            <div style="flex: 1;">
              <p>Mengetahui,</p>
              <p style="font-weight: 700; margin-top: 4px;">Ketua Suka Duka</p>
              <div style="height: 60px;"></div>
              <p style="font-weight: 700; border-bottom: 1px solid #94a3b8; display: inline-block; padding: 0 32px;">( .................................... )</p>
            </div>
            <div style="flex: 1;">
              <p>Denpasar, {{ formatDateSimple(printedAt) }}</p>
              <p style="font-weight: 700; margin-top: 4px;">Bendahara / Pengurus</p>
              <div style="height: 60px;"></div>
              <p style="font-weight: 700; border-bottom: 1px solid #94a3b8; display: inline-block; padding: 0 32px;">( .................................... )</p>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import cpsApi from '@/api/cps';
import html2pdf from 'html2pdf.js';

const props = defineProps({ show: Boolean });
defineEmits(['close']);

const activeTab = ref('penerimaan');
const filterKategori = ref('semua');
const searchAnggota = ref('');
const filterTempekTunggakan = ref('');
const isExporting = ref(false);

const getWitaDateParts = (d = new Date()) => {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Makassar',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hour12: false
  }).formatToParts(d);
  const map = Object.fromEntries(parts.map((p) => [p.type, p.value]));
  return {
    y: map.year,
    m: map.month,
    d: map.day,
    hh: map.hour === '24' ? '00' : map.hour,
    mm: map.minute
  };
};

const toLocalYmd = (d = new Date()) => {
  const p = getWitaDateParts(d);
  return `${p.y}-${p.m}-${p.d}`;
};

const printedAt = ref(new Date());
const initRange = () => {
  const p = getWitaDateParts(new Date());
  const y = Number(p.y);
  const m = Number(p.m);
  const lastDay = String(new Date(y, m, 0).getDate()).padStart(2, '0');
  return {
    mulai: `${p.y}-${p.m}-01`,
    selesai: `${p.y}-${p.m}-${lastDay}`
  };
};

const filterTgl = ref(initRange());

// State Data
const loadingPenerimaan = ref(false);
const errorPenerimaan = ref('');
const rawPenerimaan = ref([]);
const totalPenerimaanApi = ref(null);

const loadingTunggakan = ref(false);
const errorTunggakan = ref('');
const rawTunggakan = ref([]);
const totalTunggakanApi = ref(null);

const formatRupiah = (val) => new Intl.NumberFormat('id-ID').format(Number(val) || 0);

const parseDateParts = (val) => {
  if (!val) return null;
  if (val instanceof Date) {
    if (Number.isNaN(val.getTime())) return null;
    const p = getWitaDateParts(val);
    return {
      y: p.y,
      m: p.m,
      d: p.d,
      hh: p.hh,
      mm: p.mm,
      hasTime: true
    };
  }
  const str = String(val).trim();
  if (!str || str.startsWith('0000-00-00')) return null;

  const match = str.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2}))?/);
  if (match) {
    return {
      y: match[1],
      m: match[2],
      d: match[3],
      hh: match[4] || '00',
      mm: match[5] || '00',
      hasTime: Boolean(match[4] && match[5])
    };
  }

  const parsed = new Date(str);
  if (Number.isNaN(parsed.getTime())) return null;
  return parseDateParts(parsed);
};

const formatDateSimple = (val) => {
  const p = parseDateParts(val);
  return p ? `${p.d}/${p.m}/${p.y}` : '';
};

const formatDateFull = (val) => {
  const p = parseDateParts(val);
  if (!p) return '';
  return p.hasTime ? `${p.d}/${p.m}/${p.y} ${p.hh}:${p.mm}` : `${p.d}/${p.m}/${p.y}`;
};

const getKategoriLabel = (kategori) => {
  if (kategori === 'Duka') return 'Duka';
  if (kategori === 'Iuran Wajib') return 'Iuran Wajib';
  return 'Suka';
};

const getKategoriBadgeStyle = (kategori) => {
  const base = 'display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 9px; font-weight: 700; ';
  if (kategori === 'Duka') {
    return base + 'background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;';
  }
  if (kategori === 'Iuran Wajib') {
    return base + 'background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe;';
  }
  return base + 'background-color: #fce7f3; color: #9d174d; border: 1px solid #fbcfe8;';
};

const firstPositiveNumber = (...candidates) => {
  for (const val of candidates) {
    if (val !== null && val !== undefined && val !== '') {
      const num = Number(val);
      if (Number.isFinite(num) && num > 0) return num;
    }
  }
  return 0;
};

// ================= NORMALISASI TAB 1: PENERIMAAN =================
const normalizedPenerimaan = computed(() =>
  rawPenerimaan.value.map((row) => {
    const hasNominalBayar =
      row?.nominal_bayar !== null &&
      row?.nominal_bayar !== undefined &&
      row?.nominal_bayar !== '' &&
      Number.isFinite(Number(row.nominal_bayar));

    let nominalMasuk = hasNominalBayar
      ? Number(row.nominal_bayar)
      : firstPositiveNumber(
          row?.nominal_dibayar,
          row?.nominal_diterima,
          row?.nominal,
          row?.nominal_terbayar,
          row?.nominal_tagihan,
          row?.nominal_iuran
        );

    if (row?.jenis === 'keluar' && nominalMasuk > 0) {
      nominalMasuk = -nominalMasuk;
    }

    const hasTagihan =
      row?.nominal_tagihan !== null &&
      row?.nominal_tagihan !== undefined &&
      row?.nominal_tagihan !== '';
    const nominalTagihan = hasTagihan
      ? (Number(row.nominal_tagihan) || 0)
      : (Number(row?.nominal_iuran) || 0);

    const hasTerbayar =
      row?.nominal_terbayar !== null &&
      row?.nominal_terbayar !== undefined &&
      row?.nominal_terbayar !== '';
    const terbayarTotal = hasTerbayar ? (Number(row.nominal_terbayar) || 0) : nominalMasuk;

    const sisaVal =
      row?.sisa !== null && row?.sisa !== undefined && row?.sisa !== ''
        ? Math.max(0, Number(row.sisa) || 0)
        : (nominalTagihan > 0 && terbayarTotal < nominalTagihan
            ? Math.max(0, nominalTagihan - terbayarTotal)
            : 0);

    let jenisBayar = 'penuh';
    if (sisaVal > 0 || row?.status === 'belum_bayar' || (row?.is_cicilan && sisaVal > 0)) {
      jenisBayar = 'cicilan';
    } else if (
      row?.is_cicilan ||
      (nominalTagihan > 0 && nominalMasuk > 0 && nominalMasuk < nominalTagihan)
    ) {
      jenisBayar = 'pelunasan';
    }

    return {
      ...row,
      kategori: row?.kategori || '',
      jenis: row?.jenis || 'masuk',
      metode: row?.metode === 'transfer' ? 'transfer' : 'tunai',
      nominal_masuk: nominalMasuk,
      sisa_val: sisaVal,
      jenis_bayar: jenisBayar
    };
  })
);

const hasKategoriPenerimaan = computed(() =>
  normalizedPenerimaan.value.some((r) => Boolean(r.kategori))
);

const filteredPenerimaan = computed(() => {
  if (filterKategori.value === 'semua') return normalizedPenerimaan.value;
  return normalizedPenerimaan.value.filter((r) => r.kategori === filterKategori.value);
});

const jumlahTransaksiCicilan = computed(() =>
  filteredPenerimaan.value.filter((r) => r.jenis_bayar === 'cicilan' || r.jenis_bayar === 'pelunasan').length
);

const displayTotalPenerimaan = computed(() => {
  const sumFiltered = filteredPenerimaan.value.reduce((sum, r) => sum + (r.nominal_masuk || 0), 0);
  if (filterKategori.value !== 'semua') return sumFiltered;
  if (totalPenerimaanApi.value !== null && Number.isFinite(totalPenerimaanApi.value)) {
    return totalPenerimaanApi.value;
  }
  return sumFiltered;
});

// ================= NORMALISASI TAB 2: TUNGGAKAN =================
const getAcaraPriority = (ac) => {
  if (ac.is_cicilan) return 1;
  if (ac.kategori === 'Iuran Wajib') return 2;
  return 3;
};

const normalizeDetailAcara = (ac) => {
  const hasTagihan =
    ac?.nominal_tagihan !== null &&
    ac?.nominal_tagihan !== undefined &&
    ac?.nominal_tagihan !== '';
  const hasNominal =
    ac?.nominal !== null &&
    ac?.nominal !== undefined &&
    ac?.nominal !== '';
  const hasIuran =
    ac?.nominal_iuran !== null &&
    ac?.nominal_iuran !== undefined &&
    ac?.nominal_iuran !== '';

  const terbayar = Number(ac?.nominal_terbayar ?? ac?.terbayar ?? 0) || 0;

  let totalAwal = 0;
  if (ac?.total_awal !== null && ac?.total_awal !== undefined && ac?.total_awal !== '') {
    totalAwal = Number(ac.total_awal) || 0;
  } else if (hasTagihan) {
    totalAwal = Number(ac.nominal_tagihan) || 0;
  } else if (hasIuran && Number(ac.nominal_iuran) > 0) {
    totalAwal = Number(ac.nominal_iuran) || 0;
  } else if (hasNominal) {
    totalAwal = (Number(ac.nominal) || 0) + (ac?.sisa === undefined && terbayar > 0 ? terbayar : 0);
  }

  let sisa = 0;
  if (ac?.sisa !== null && ac?.sisa !== undefined && ac?.sisa !== '') {
    sisa = Math.max(0, Number(ac.sisa) || 0);
  } else if (hasTagihan || (hasIuran && Number(ac.nominal_iuran) > 0)) {
    sisa = Math.max(0, totalAwal - terbayar);
  } else if (hasNominal) {
    sisa = Math.max(0, Number(ac.nominal) || 0);
  }

  const isCicilan =
    Boolean(ac?.is_cicilan) ||
    (hasIuran && Number(ac.nominal_iuran) === 0) ||
    terbayar > 0;

  return {
    ...ac,
    kategori: ac?.kategori || '',
    total_awal: totalAwal > 0 ? totalAwal : sisa + terbayar,
    terbayar,
    sisa,
    is_cicilan: isCicilan
  };
};

const normalizedTunggakan = computed(() =>
  rawTunggakan.value
    .map((row) => {
      const hasDetailArray = Array.isArray(row?.detail_acara);
      const detail = hasDetailArray
        ? row.detail_acara
            .map(normalizeDetailAcara)
            .filter((ac) => ac.sisa > 0)
            .sort((a, b) => {
              const pDiff = getAcaraPriority(a) - getAcaraPriority(b);
              if (pDiff !== 0) return pDiff;
              const tDiff = String(a.tanggal || '').localeCompare(String(b.tanggal || ''));
              if (tDiff !== 0) return tDiff;
              return Number(a.acara_id || a.id || 0) - Number(b.acara_id || b.id || 0);
            })
        : [];

      const totalRow = hasDetailArray
        ? detail.reduce((sum, ac) => sum + ac.sisa, 0)
        : (Number(row?.total_tunggakan) || 0);

      return {
        ...row,
        nama_anggota: row?.nama_anggota || '',
        status_anggota: row?.status_anggota || 'aktif',
        nama_tempek: row?.nama_tempek || '',
        detail_acara: detail,
        qty: hasDetailArray ? detail.length : (Number(row?.qty) || 0),
        total_tunggakan: totalRow
      };
    })
    .filter((row) => row.total_tunggakan > 0)
);

const tempekOptions = computed(() =>
  Array.from(
    new Set(normalizedTunggakan.value.map((r) => r.nama_tempek).filter(Boolean))
  ).sort((a, b) => a.localeCompare(b, 'id'))
);

const filteredTunggakan = computed(() => {
  const q = searchAnggota.value.trim().toLowerCase();
  return normalizedTunggakan.value.filter((item) => {
    if (filterTempekTunggakan.value && item.nama_tempek !== filterTempekTunggakan.value) {
      return false;
    }
    if (
      q &&
      !item.nama_anggota.toLowerCase().includes(q) &&
      !item.nama_tempek.toLowerCase().includes(q)
    ) {
      return false;
    }
    return true;
  });
});

const displayTotalTunggakan = computed(() => {
  const isFiltered = Boolean(searchAnggota.value.trim() || filterTempekTunggakan.value);
  const sumFiltered = filteredTunggakan.value.reduce((sum, item) => sum + item.total_tunggakan, 0);
  if (isFiltered) return sumFiltered;
  if (totalTunggakanApi.value !== null && sumFiltered === 0 && normalizedTunggakan.value.length === 0) {
    return totalTunggakanApi.value;
  }
  return sumFiltered;
});

// ================= LOAD DATA API =================
const loadPenerimaan = async () => {
  if (filterTgl.value.mulai && filterTgl.value.selesai && filterTgl.value.mulai > filterTgl.value.selesai) {
    const tmp = filterTgl.value.mulai;
    filterTgl.value.mulai = filterTgl.value.selesai;
    filterTgl.value.selesai = tmp;
  }

  loadingPenerimaan.value = true;
  errorPenerimaan.value = '';
  try {
    const res = await cpsApi.getLaporanPenerimaan(filterTgl.value.mulai, filterTgl.value.selesai);
    if (res.data?.status === 'success' && res.data?.data) {
      rawPenerimaan.value = res.data.data.list || [];
      const apiTotal = res.data.data.total_penerimaan;
      totalPenerimaanApi.value = apiTotal !== undefined && apiTotal !== null ? Number(apiTotal) : null;
    } else {
      rawPenerimaan.value = [];
      totalPenerimaanApi.value = null;
      errorPenerimaan.value = res.data?.message || 'Gagal memuat laporan penerimaan.';
    }
  } catch (err) {
    console.error('Gagal mengambil laporan penerimaan:', err);
    rawPenerimaan.value = [];
    totalPenerimaanApi.value = null;
    errorPenerimaan.value = 'Gagal terhubung ke server saat memuat laporan penerimaan.';
  } finally {
    loadingPenerimaan.value = false;
  }
};

const loadTunggakan = async () => {
  loadingTunggakan.value = true;
  errorTunggakan.value = '';
  try {
    const res = await cpsApi.getRekapTunggakan();
    if (res.data?.status === 'success' && res.data?.data) {
      rawTunggakan.value = res.data.data.list || [];
      const apiTotal = res.data.data.total_tunggakan_keseluruhan;
      totalTunggakanApi.value = apiTotal !== undefined && apiTotal !== null ? Number(apiTotal) : null;
    } else {
      rawTunggakan.value = [];
      totalTunggakanApi.value = null;
      errorTunggakan.value = res.data?.message || 'Gagal memuat rekap tunggakan.';
    }
  } catch (err) {
    console.error('Gagal mengambil rekap tunggakan:', err);
    rawTunggakan.value = [];
    totalTunggakanApi.value = null;
    errorTunggakan.value = 'Gagal terhubung ke server saat memuat rekap tunggakan.';
  } finally {
    loadingTunggakan.value = false;
  }
};

// ================= EXPORT PDF (Html2Canvas Anti-oklch) =================
const sanitizeFilePart = (str) => String(str || '').trim().replace(/[^a-zA-Z0-9_-]+/g, '_');

const exportPdfPenerimaan = () => {
  const element = document.getElementById('print-area-penerimaan');
  if (!element) return;

  isExporting.value = true;
  const katSuffix = filterKategori.value !== 'semua' ? `_${sanitizeFilePart(filterKategori.value)}` : '';
  const opt = {
    margin: [10, 10, 10, 10],
    filename: `Laporan_Penerimaan_${filterTgl.value.mulai}_sdb_${filterTgl.value.selesai}${katSuffix}.pdf`,
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true, logging: false },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
  };

  html2pdf().set(opt).from(element).save().then(() => {
    isExporting.value = false;
  }).catch((err) => {
    console.error('Export PDF gagal:', err);
    isExporting.value = false;
  });
};

const exportPdfTunggakan = () => {
  const element = document.getElementById('print-area-tunggakan');
  if (!element) return;

  isExporting.value = true;
  const tempekSuffix = filterTempekTunggakan.value ? `_${sanitizeFilePart(filterTempekTunggakan.value)}` : '';
  const opt = {
    margin: [10, 10, 10, 10],
    filename: `Rekap_Tunggakan_Suka_Duka${tempekSuffix}_${toLocalYmd(new Date())}.pdf`,
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true, logging: false },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
  };

  html2pdf().set(opt).from(element).save().then(() => {
    isExporting.value = false;
  }).catch((err) => {
    console.error('Export PDF gagal:', err);
    isExporting.value = false;
  });
};

watch(() => props.show, (newVal) => {
  if (newVal) {
    printedAt.value = new Date();
    filterKategori.value = 'semua';
    searchAnggota.value = '';
    filterTempekTunggakan.value = '';
    loadPenerimaan();
    loadTunggakan();
  }
});
</script>