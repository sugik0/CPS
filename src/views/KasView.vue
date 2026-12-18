<template>
  <div class="min-h-screen bg-slate-50 pb-12">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200">
      <div class="max-w-6xl mx-auto px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
          <button
            @click="kembali"
            type="button"
            class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition shrink-0"
          >
            ← Kembali
          </button>
          <div class="min-w-0">
            <h1 class="text-base sm:text-lg font-black text-slate-900 truncate">
              Kelola Kas — CATUR PURWA SENTANA
            </h1>
            <p class="text-[11px] text-slate-500 font-medium truncate">
              Buku kas umum, saldo awal migrasi, dan monitoring Dana Patus
            </p>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <button
            @click="loadKas"
            :disabled="loading"
            type="button"
            class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-700 text-xs font-bold transition"
          >
            🔄 Refresh
          </button>
          <button
            @click="openModalTransaksi('keluar_operasional')"
            type="button"
            class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition"
          >
            + Catat Kas
          </button>
        </div>
      </div>
    </div>

    <div class="max-w-6xl mx-auto px-4 pt-5 space-y-5">
      <!-- Banner Saldo Awal (muncul otomatis jika belum ada saldo_awal) -->
      <div
        v-if="!loading && !ringkasan.has_saldo_awal"
        class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <div class="space-y-0.5">
          <p class="text-xs sm:text-sm font-extrabold text-amber-900">
            Belum ada Saldo Awal migrasi (31 Desember 2026)
          </p>
          <p class="text-xs text-amber-800">
            Catat sisa uang kas riil per 31 Des 2026 sebagai titik awal tahun 2027. Jika dananya terpisah di uang tunai dan bank, catat masing-masing satu baris.
          </p>
        </div>
        <button
          @click="openModalSaldoAwal"
          type="button"
          class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shrink-0 shadow-sm transition"
        >
          Input Saldo Awal 2026
        </button>
      </div>

      <!-- Error Banner -->
      <div
        v-if="errorMsg"
        class="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold p-3.5 rounded-xl"
      >
        ❌ {{ errorMsg }}
      </div>

      <!-- 4 Kartu Ringkasan -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="bg-white p-4 rounded-2xl border border-emerald-200 shadow-sm space-y-1.5">
          <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Saldo Kas Fisik</p>
          <p class="text-xl sm:text-2xl font-black text-emerald-700">
            Rp {{ formatRupiah(ringkasan.saldo_kas_total) }}
          </p>
          <p class="text-[11px] text-slate-500 font-medium">
            Tunai Rp {{ formatRupiah(ringkasan.saldo_tunai) }} · Bank Rp {{ formatRupiah(ringkasan.saldo_transfer) }}
          </p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-rose-200 shadow-sm space-y-1.5">
          <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Piutang Dana Patus</p>
          <p class="text-xl sm:text-2xl font-black text-rose-600">
            Rp {{ formatRupiah(ringkasan.piutang_patus) }}
          </p>
          <p class="text-[11px] text-slate-500 font-medium">
            Patus Suka/Duka aktif belum lunas
          </p>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-indigo-200 shadow-sm space-y-1.5">
          <p class="text-[11px] font-bold uppercase tracking-wide text-indigo-700">Piutang Iuran Wajib</p>
          <p class="text-xl sm:text-2xl font-black text-indigo-700">
            Rp {{ formatRupiah(ringkasan.piutang_iuran_wajib) }}
          </p>
          <p class="text-[11px] text-slate-500 font-medium">
            Sisa Iuran Wajib aktif belum lunas
          </p>
        </div>

        <div class="bg-slate-900 text-white p-4 rounded-2xl shadow-sm space-y-1.5">
          <p class="text-[11px] font-bold uppercase tracking-wide text-slate-300">Total Kekayaan Bersih</p>
          <p class="text-xl sm:text-2xl font-black text-white">
            Rp {{ formatRupiah(ringkasan.kekayaan_bersih) }}
          </p>
          <p class="text-[11px] text-slate-300 font-medium">
            Kas Fisik + Seluruh Piutang Anggota
          </p>
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex bg-slate-200/70 p-1 rounded-2xl text-xs font-bold">
        <button
          @click="activeTab = 'mutasi'"
          type="button"
          class="flex-1 py-2.5 rounded-xl transition"
          :class="activeTab === 'mutasi' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
        >
          📘 1. Buku Kas Umum (Mutasi)
        </button>
        <button
          @click="activeTab = 'patus'"
          type="button"
          class="flex-1 py-2.5 rounded-xl transition"
          :class="activeTab === 'patus' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
        >
          🤝 2. Monitoring Dana Patus
          <span
            v-if="jumlahBelumDikredit > 0"
            class="ml-1 px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px]"
          >
            {{ jumlahBelumDikredit }}
          </span>
        </button>
      </div>

      <!-- ================= TAB 1: BUKU KAS UMUM ================= -->
      <div v-if="activeTab === 'mutasi'" class="space-y-4">
        <!-- Filter Bar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-end justify-between gap-3">
          <div class="flex flex-wrap items-end gap-2.5 flex-1">
            <div class="min-w-[130px]">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Dari Tanggal</label>
              <input
                v-model="filter.mulai"
                type="date"
                class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div class="min-w-[130px]">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Sampai Tanggal</label>
              <input
                v-model="filter.selesai"
                type="date"
                class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div class="min-w-[135px]">
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Metode Kas</label>
              <select
                v-model="filter.metode"
                class="w-full border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold bg-slate-50 focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              >
                <option value="semua">Semua (Tunai + Bank)</option>
                <option value="tunai">Tunai Saja</option>
                <option value="transfer">Transfer Bank Saja</option>
              </select>
            </div>
            <button
              @click="loadKas"
              :disabled="loading"
              type="button"
              class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold transition"
            >
              {{ loading ? 'Memuat...' : 'Tampilkan' }}
            </button>
          </div>

          <button
            @click="exportPdfKas"
            :disabled="isExporting || loading"
            type="button"
            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-sm transition shrink-0"
          >
            {{ isExporting ? 'Mencetak...' : '🖨️ Export PDF Buku Kas' }}
          </button>
        </div>

        <!-- Ringkasan Periode -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
          <div class="bg-white p-3 rounded-xl border border-slate-200">
            <p class="text-[10px] font-bold text-slate-400 uppercase">Saldo Awal Periode</p>
            <p class="font-black text-slate-800 text-sm">Rp {{ formatRupiah(saldoAwalTampil) }}</p>
            <p v-if="(ringkasan.saldo_awal_dalam || 0) > 0" class="text-[10px] text-slate-500 mt-0.5">
              Bawaan Rp {{ formatRupiah(ringkasan.saldo_awal_periode) }} + Migrasi Rp {{ formatRupiah(ringkasan.saldo_awal_dalam) }}
            </p>
          </div>
          <div class="bg-white p-3 rounded-xl border border-emerald-200">
            <p class="text-[10px] font-bold text-emerald-600 uppercase">Total Debit (Masuk)</p>
            <p class="font-black text-emerald-700 text-sm">Rp {{ formatRupiah(ringkasan.total_masuk_periode) }}</p>
          </div>
          <div class="bg-white p-3 rounded-xl border border-rose-200">
            <p class="text-[10px] font-bold text-rose-500 uppercase">Total Kredit (Keluar)</p>
            <p class="font-black text-rose-600 text-sm">Rp {{ formatRupiah(ringkasan.total_keluar_periode) }}</p>
          </div>
          <div class="bg-white p-3 rounded-xl border border-indigo-200">
            <p class="text-[10px] font-bold text-indigo-600 uppercase">Saldo Akhir Periode</p>
            <p class="font-black text-indigo-700 text-sm">Rp {{ formatRupiah(ringkasan.saldo_akhir_periode) }}</p>
          </div>
        </div>

        <!-- Tabel Interaktif Buku Kas -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse min-w-[740px]">
            <thead>
              <tr class="bg-slate-100 text-slate-600 border-b border-slate-200 font-bold">
                <th class="p-3 w-10">No</th>
                <th class="p-3 whitespace-nowrap">Tanggal</th>
                <th class="p-3">Keterangan / Uraian</th>
                <th class="p-3 whitespace-nowrap">Kategori</th>
                <th class="p-3 whitespace-nowrap">Metode</th>
                <th class="p-3 text-right whitespace-nowrap">Debit (Masuk)</th>
                <th class="p-3 text-right whitespace-nowrap">Kredit (Keluar)</th>
                <th class="p-3 text-right whitespace-nowrap">Saldo</th>
                <th class="p-3 text-center w-14">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr class="bg-slate-50/80 border-b border-slate-200 font-bold text-slate-700">
                <td class="p-3">—</td>
                <td class="p-3 whitespace-nowrap">{{ formatDateSimple(lastFetchedFilter.mulai) }}</td>
                <td class="p-3" colspan="5">
                  Saldo bawaan sebelum periode {{ formatDateSimple(lastFetchedFilter.mulai) }}
                  <span v-if="(ringkasan.saldo_awal_dalam || 0) > 0" class="font-normal text-[10px] text-slate-500">
                    (Saldo awal migrasi dalam periode tercatat sebagai baris mutasi di bawah)
                  </span>
                </td>
                <td class="p-3 text-right whitespace-nowrap">Rp {{ formatRupiah(ringkasan.saldo_awal_periode) }}</td>
                <td class="p-3"></td>
              </tr>

              <tr v-if="mutasi.length === 0">
                <td colspan="9" class="p-8 text-center text-slate-400 font-medium">
                  Belum ada mutasi kas pada periode dan filter ini.
                </td>
              </tr>

              <tr
                v-for="(row, idx) in mutasi"
                :key="row.uid"
                class="border-b border-slate-100 hover:bg-slate-50/70 transition"
              >
                <td class="p-3 text-slate-400 font-semibold">{{ idx + 1 }}</td>
                <td class="p-3 whitespace-nowrap text-slate-600 font-medium">
                  {{ formatDateSimple(row.tanggal) }}
                </td>
                <td class="p-3">
                  <p class="font-bold text-slate-800">{{ row.keterangan }}</p>
                  <p v-if="row.no_ref" class="text-[10px] text-slate-500 font-medium">Ref: {{ row.no_ref }}</p>
                </td>
                <td class="p-3 whitespace-nowrap">
                  <span
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                    :class="badgeKategoriKas(row.kategori)"
                  >
                    {{ row.label_kategori }}
                  </span>
                </td>
                <td class="p-3 whitespace-nowrap capitalize text-slate-600 font-semibold">
                  {{ row.metode === 'transfer' ? 'Bank' : 'Tunai' }}
                </td>
                <td class="p-3 text-right whitespace-nowrap font-bold text-emerald-700">
                  {{ row.debit > 0 ? 'Rp ' + formatRupiah(row.debit) : '-' }}
                </td>
                <td class="p-3 text-right whitespace-nowrap font-bold text-rose-600">
                  {{ row.kredit > 0 ? 'Rp ' + formatRupiah(row.kredit) : '-' }}
                </td>
                <td class="p-3 text-right whitespace-nowrap font-black text-slate-900">
                  Rp {{ formatRupiah(row.saldo_berjalan) }}
                </td>
                <td class="p-3 text-center">
                  <button
                    v-if="row.can_delete"
                    @click="hapusTransaksi(row)"
                    :disabled="deletingId !== null"
                    type="button"
                    class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 disabled:opacity-50 text-rose-600 text-[10px] font-bold"
                    title="Hapus transaksi manual"
                  >
                    {{ deletingId === row.id ? '...' : 'Hapus' }}
                  </button>
                  <span v-else class="text-[10px] text-slate-400" title="Otomatis dari pembayaran anggota">Auto</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- AREA CETAK PDF TERSEMBUNYI (100% Inline Hex Anti-oklch) -->
        <div
          style="position: fixed; left: -99999px; top: 0; width: 760px; pointer-events: none; z-index: -1;"
          aria-hidden="true"
        >
          <div
            id="print-area-kas"
            style="width: 720px; background-color: #ffffff; color: #0f172a; font-family: Arial, Helvetica, sans-serif; padding: 20px 24px; font-size: 11px;"
          >
            <div style="border-bottom: 3px double #0f172a; padding-bottom: 10px; text-align: center; margin-bottom: 14px;">
              <p style="font-size: 16px; font-weight: 800; margin: 0; text-transform: uppercase;">CATUR PURWA SENTANA</p>
              <p style="font-size: 13px; font-weight: 700; margin: 4px 0 2px 0; text-transform: uppercase;">LAPORAN BUKU KAS UMUM</p>
              <p style="font-size: 11px; color: #475569; margin: 0;">
                Periode: {{ formatDateSimple(lastFetchedFilter.mulai) }} s/d {{ formatDateSimple(lastFetchedFilter.selesai) }}
                · Metode: {{ lastFetchedFilter.metode === 'semua' ? 'Tunai & Bank' : (lastFetchedFilter.metode === 'transfer' ? 'Transfer Bank' : 'Tunai') }}
              </p>
            </div>

            <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 11px;">
              <tr>
                <td style="border: 1px solid #cbd5e1; padding: 8px; background-color: #f8fafc; width: 25%;">
                  <div style="font-size: 9px; color: #64748b; font-weight: 700;">SALDO AWAL PERIODE</div>
                  <div style="font-size: 13px; font-weight: 800; color: #0f172a;">Rp {{ formatRupiah(saldoAwalTampil) }}</div>
                  <div v-if="(ringkasan.saldo_awal_dalam || 0) > 0" style="font-size: 8.5px; color: #475569; margin-top: 2px;">
                    Bawaan Rp {{ formatRupiah(ringkasan.saldo_awal_periode) }} + Migrasi Rp {{ formatRupiah(ringkasan.saldo_awal_dalam) }}
                  </div>
                </td>
                <td style="border: 1px solid #a7f3d0; padding: 8px; background-color: #ecfdf5; width: 25%;">
                  <div style="font-size: 9px; color: #065f46; font-weight: 700;">TOTAL DEBIT (MASUK)</div>
                  <div style="font-size: 13px; font-weight: 800; color: #047857;">Rp {{ formatRupiah(ringkasan.total_masuk_periode) }}</div>
                </td>
                <td style="border: 1px solid #fecdd3; padding: 8px; background-color: #fff1f2; width: 25%;">
                  <div style="font-size: 9px; color: #991b1b; font-weight: 700;">TOTAL KREDIT (KELUAR)</div>
                  <div style="font-size: 13px; font-weight: 800; color: #b91c1c;">Rp {{ formatRupiah(ringkasan.total_keluar_periode) }}</div>
                </td>
                <td style="border: 1px solid #c7d2fe; padding: 8px; background-color: #eef2ff; width: 25%;">
                  <div style="font-size: 9px; color: #3730a3; font-weight: 700;">SALDO AKHIR PERIODE</div>
                  <div style="font-size: 13px; font-weight: 800; color: #3730a3;">Rp {{ formatRupiah(ringkasan.saldo_akhir_periode) }}</div>
                </td>
              </tr>
            </table>

            <table style="width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 12px;">
              <thead>
                <tr style="background-color: #f1f5f9; border: 1px solid #cbd5e1;">
                  <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: left;">No</th>
                  <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: left;">Tanggal</th>
                  <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: left;">Uraian</th>
                  <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: left;">Kategori</th>
                  <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: right;">Debit</th>
                  <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: right;">Kredit</th>
                  <th style="padding: 6px; border: 1px solid #cbd5e1; text-align: right;">Saldo</th>
                </tr>
              </thead>
              <tbody>
                <tr style="background-color: #f8fafc;">
                  <td style="padding: 5px; border: 1px solid #e2e8f0;">-</td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; white-space: nowrap;">{{ formatDateSimple(lastFetchedFilter.mulai) }}</td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; font-weight: 700;" colspan="4">
                    Saldo bawaan sebelum periode
                    <span v-if="(ringkasan.saldo_awal_dalam || 0) > 0" style="font-weight: 400; color: #64748b;">
                      (Migrasi saldo awal dalam periode tercatat di mutasi)
                    </span>
                  </td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; text-align: right; font-weight: 700; white-space: nowrap;">Rp {{ formatRupiah(ringkasan.saldo_awal_periode) }}</td>
                </tr>
                <tr
                  v-for="(row, idx) in mutasi"
                  :key="row.uid"
                  style="page-break-inside: avoid; break-inside: avoid;"
                >
                  <td style="padding: 5px; border: 1px solid #e2e8f0;">{{ idx + 1 }}</td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; white-space: nowrap;">{{ formatDateSimple(row.tanggal) }}</td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0;">
                    {{ row.keterangan }}
                    <span v-if="row.no_ref" style="color: #64748b;"> ({{ row.no_ref }})</span>
                  </td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; white-space: nowrap;">{{ row.label_kategori }}</td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; text-align: right; white-space: nowrap; color: #047857;">
                    {{ row.debit > 0 ? 'Rp ' + formatRupiah(row.debit) : '-' }}
                  </td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; text-align: right; white-space: nowrap; color: #b91c1c;">
                    {{ row.kredit > 0 ? 'Rp ' + formatRupiah(row.kredit) : '-' }}
                  </td>
                  <td style="padding: 5px; border: 1px solid #e2e8f0; text-align: right; white-space: nowrap; font-weight: 700;">
                    Rp {{ formatRupiah(row.saldo_berjalan) }}
                  </td>
                </tr>
              </tbody>
            </table>

            <p style="font-size: 10px; color: #475569; margin: 0 0 18px 0;">
              Posisi Kekayaan Saat Cetak — Kas Fisik: <b>Rp {{ formatRupiah(ringkasan.saldo_kas_total) }}</b> · Piutang Dana Patus: <b>Rp {{ formatRupiah(ringkasan.piutang_patus) }}</b> · Piutang Iuran Wajib: <b>Rp {{ formatRupiah(ringkasan.piutang_iuran_wajib) }}</b> · Kekayaan Bersih: <b>Rp {{ formatRupiah(ringkasan.kekayaan_bersih) }}</b>
            </p>

            <!-- Tanda Tangan Sesuai Hirarki CPS -->
            <div style="page-break-inside: avoid; break-inside: avoid;">
              <p style="text-align: right; margin: 0 0 10px 0; font-size: 11px;">Denpasar, {{ formatDateSimple(toLocalYmd()) }}</p>
              <table style="width: 100%; border-collapse: collapse; text-align: center; font-size: 11px;">
                <tr>
                  <td style="width: 50%; vertical-align: top;">
                    <p style="margin: 0;">Mengetahui,</p>
                    <p style="margin: 0; font-weight: 700;">Ketua CATUR PURWA SENTANA,</p>
                    <div style="height: 54px;"></div>
                    <p style="margin: 0; font-weight: 700;">( .................................... )</p>
                  </td>
                  <td style="width: 50%; vertical-align: top;">
                    <p style="margin: 0;">Dibuat oleh,</p>
                    <p style="margin: 0; font-weight: 700;">Bendahara,</p>
                    <div style="height: 54px;"></div>
                    <p style="margin: 0; font-weight: 700;">( .................................... )</p>
                  </td>
                </tr>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- ================= TAB 2: MONITORING DANA PATUS ================= -->
      <div v-else class="space-y-3.5">
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-3.5 text-xs text-blue-900">
          <b>Panduan migrasi 2026 → 2027:</b> Acara 2026 yang dananya <b>sudah keluar sebelum 31 Des 2026</b> jangan diklik <i>Catat Kredit Kas</i> lagi agar tidak memotong Saldo Awal dua kali.
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
          <table class="w-full text-left text-xs border-collapse min-w-[780px]">
            <thead>
              <tr class="bg-slate-100 text-slate-600 border-b border-slate-200 font-bold">
                <th class="p-3">Acara</th>
                <th class="p-3 whitespace-nowrap">Status Kas</th>
                <th class="p-3 text-right whitespace-nowrap">Kredit Kas (Keluar)</th>
                <th class="p-3 text-right whitespace-nowrap">Patus Terkumpul</th>
                <th class="p-3 text-right whitespace-nowrap">Sisa Piutang</th>
                <th class="p-3 text-right whitespace-nowrap">Selisih</th>
                <th class="p-3 text-center whitespace-nowrap">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="monitoringPatus.length === 0">
                <td colspan="7" class="p-8 text-center text-slate-400 font-medium">
                  Belum ada acara Suka / Duka.
                </td>
              </tr>
              <tr
                v-for="item in monitoringPatus"
                :key="item.acara_id"
                class="border-b border-slate-100 hover:bg-slate-50/70 transition"
              >
                <td class="p-3">
                  <p class="font-bold text-slate-800">{{ item.nama_acara }}</p>
                  <p class="text-[11px] text-slate-500">
                    {{ item.kategori === 'Duka' ? '🖤 Duka' : '🎉 Suka' }}
                    <span v-if="formatDateSimple(item.tanggal) !== '-'"> · {{ formatDateSimple(item.tanggal) }}</span>
                    · {{ item.lunas_count }}/{{ item.wajib_count }} lunas
                    <span v-if="item.bebas_count > 0"> ({{ item.bebas_count }} bebas)</span>
                  </p>
                </td>
                <td class="p-3 whitespace-nowrap">
                  <span
                    v-if="item.sudah_dikredit"
                    class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700"
                  >
                    Sudah Dikredit
                  </span>
                  <span
                    v-else
                    class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800"
                  >
                    Belum Dikredit
                  </span>
                  <p v-if="item.kas_tanggal" class="text-[10px] text-slate-500 mt-0.5">
                    {{ formatDateSimple(item.kas_tanggal) }} ({{ item.kas_metode === 'transfer' ? 'Bank' : 'Tunai' }})
                  </p>
                </td>
                <td class="p-3 text-right whitespace-nowrap font-bold text-rose-600">
                  {{ item.sudah_dikredit ? 'Rp ' + formatRupiah(item.kas_keluar) : '-' }}
                </td>
                <td class="p-3 text-right whitespace-nowrap font-bold text-emerald-700">
                  Rp {{ formatRupiah(item.total_terkumpul) }}
                </td>
                <td
                  class="p-3 text-right whitespace-nowrap font-bold"
                  :class="item.total_sisa > 0 ? 'text-rose-600' : 'text-slate-400'"
                >
                  Rp {{ formatRupiah(item.total_sisa) }}
                </td>
                <td class="p-3 text-right whitespace-nowrap font-bold">
                  <span v-if="!item.sudah_dikredit" class="text-slate-400">—</span>
                  <span v-else-if="item.selisih === 0" class="text-emerald-700">Pas</span>
                  <span v-else-if="item.selisih > 0" class="text-indigo-700">+Rp {{ formatRupiah(item.selisih) }}</span>
                  <span v-else class="text-rose-600">-Rp {{ formatRupiah(Math.abs(item.selisih)) }}</span>
                </td>
                <td class="p-3 text-center whitespace-nowrap">
                  <button
                    v-if="!item.sudah_dikredit"
                    @click="bukaModalKreditPatus(item)"
                    type="button"
                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition"
                  >
                    Catat Kredit Kas
                  </button>
                  <span v-else class="text-[11px] font-bold text-emerald-700">✓ Tercatat</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ================= MODAL INPUT TRANSAKSI KAS ================= -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-0 sm:p-4"
    >
      <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4">
        <div class="flex justify-between items-center border-b border-slate-100 pb-3">
          <h3 class="text-base font-extrabold text-slate-900">Catat Transaksi Kas CPS</h3>
          <button
            @click="showModal = false"
            :disabled="saving"
            type="button"
            class="p-1.5 rounded-full hover:bg-slate-100 disabled:opacity-50 text-slate-400 font-bold"
          >
            ✕
          </button>
        </div>

        <form @submit.prevent="simpanTransaksi" class="space-y-3 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal</label>
              <input
                v-model="form.tanggal"
                required
                type="date"
                class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Metode Kas</label>
              <select
                v-model="form.metode"
                class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              >
                <option value="tunai">Tunai</option>
                <option value="transfer">Transfer Bank</option>
              </select>
            </div>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Kategori Transaksi</label>
            <select
              v-model="form.kategori"
              @change="onKategoriChange"
              class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
            >
              <option value="saldo_awal">Saldo Awal Migrasi (Debit / Masuk)</option>
              <option value="penyerahan_patus">Penyerahan Dana Patus (Kredit / Keluar)</option>
              <option value="masuk_lain">Pemasukan Lain-Lain (Debit / Masuk)</option>
              <option value="keluar_operasional">Beban Operasional (Kredit / Keluar)</option>
              <option value="subsidi_kas">Subsidi / Selisih Kas (Kredit / Keluar)</option>
              <option value="koreksi">Koreksi Kas (Pilih Arah)</option>
            </select>
          </div>

          <div v-if="form.kategori === 'koreksi'">
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Arah Koreksi</label>
            <select
              v-model="form.jenis"
              class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
            >
              <option value="masuk">Debit (Menambah Kas)</option>
              <option value="keluar">Kredit (Mengurangi Kas)</option>
            </select>
          </div>

          <div v-if="form.kategori === 'penyerahan_patus'">
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Acara (Belum Dikredit)</label>
            <select
              v-model="form.acara_id"
              @change="onAcaraSelect"
              required
              class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
            >
              <option :value="null">-- Pilih Acara --</option>
              <option v-for="ac in acaraBelumDikredit" :key="ac.acara_id" :value="ac.acara_id">
                {{ ac.nama_acara }} ({{ ac.wajib_count }} × Rp {{ formatRupiah(ac.nominal_iuran) }})
              </option>
            </select>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Nominal (Rp)</label>
              <input
                v-model.number="form.nominal"
                required
                min="1"
                type="number"
                placeholder="Misal: 5000000"
                class="w-full border border-slate-300 rounded-xl p-2.5 font-extrabold text-indigo-700 bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">No. Referensi / Surat (Opsional)</label>
              <input
                v-model="form.no_ref"
                type="text"
                maxlength="100"
                placeholder="001/BAST-PATUS/CPS/I/2027"
                class="w-full border border-slate-300 rounded-xl p-2.5 font-semibold bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
          </div>

          <div>
            <label class="block text-[11px] font-bold text-slate-600 mb-1">Keterangan</label>
            <input
              v-model="form.keterangan"
              type="text"
              maxlength="255"
              placeholder="Contoh: Sisa kas riil per 31 Des 2026"
              class="w-full border border-slate-300 rounded-xl p-2.5 font-medium bg-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
            />
          </div>

          <p v-if="formError" class="text-rose-600 font-bold text-[11px]">❌ {{ formError }}</p>

          <div class="flex gap-2 pt-2">
            <button
              @click="showModal = false"
              :disabled="saving"
              type="button"
              class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-700 font-bold"
            >
              Batal
            </button>
            <button
              :disabled="saving"
              type="submit"
              class="flex-1 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white font-extrabold shadow-sm"
            >
              {{ saving ? 'Menyimpan...' : 'Simpan Transaksi' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import cpsApi from '@/api/cps';
import html2pdf from 'html2pdf.js';

const router = useRouter();

const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

const getWitaParts = (d = new Date()) => {
  const parts = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Makassar',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  }).formatToParts(d);
  const map = Object.fromEntries(parts.map((p) => [p.type, p.value]));
  return {
    year: Number(map.year),
    month: Number(map.month),
    day: Number(map.day)
  };
};

const toLocalYmd = (d = new Date()) =>
  new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Makassar',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  }).format(d);

const witaNow = getWitaParts();
const witaMonthPad = String(witaNow.month).padStart(2, '0');
const witaLastDayPad = String(new Date(witaNow.year, witaNow.month, 0).getDate()).padStart(2, '0');

const filter = ref({
  mulai: `${witaNow.year}-${witaMonthPad}-01`,
  selesai: `${witaNow.year}-${witaMonthPad}-${witaLastDayPad}`,
  metode: 'semua'
});
const lastFetchedFilter = ref({ ...filter.value });

const activeTab = ref('mutasi');
const loading = ref(false);
const isExporting = ref(false);
const deletingId = ref(null);
const errorMsg = ref('');

const ringkasan = ref({
  has_saldo_awal: true,
  saldo_kas_total: 0,
  saldo_tunai: 0,
  saldo_transfer: 0,
  piutang_patus: 0,
  piutang_iuran_wajib: 0,
  kekayaan_bersih: 0,
  saldo_awal_periode: 0,
  saldo_awal_dalam: 0,
  total_masuk_periode: 0,
  total_keluar_periode: 0,
  saldo_akhir_periode: 0
});
const mutasi = ref([]);
const monitoringPatus = ref([]);

const showModal = ref(false);
const saving = ref(false);
const formError = ref('');
const form = ref({
  tanggal: toLocalYmd(),
  jenis: 'keluar',
  kategori: 'keluar_operasional',
  metode: 'tunai',
  acara_id: null,
  no_ref: '',
  nominal: null,
  keterangan: ''
});

const formatRupiah = (val) => new Intl.NumberFormat('id-ID').format(Number(val) || 0);

const formatDateSimple = (val) => {
  if (!val) return '-';
  const m = String(val).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return '-';
  return `${m[3]}/${m[2]}/${m[1]}`;
};

const badgeKategoriKas = (kat) => {
  if (kat === 'saldo_awal') return 'bg-amber-100 text-amber-800';
  if (kat === 'penyerahan_patus' || kat === 'batal_pembayaran') return 'bg-rose-100 text-rose-700';
  if (kat === 'keluar_operasional' || kat === 'subsidi_kas') return 'bg-slate-200 text-slate-700';
  if (kat === 'iuran_wajib') return 'bg-indigo-100 text-indigo-700';
  return 'bg-emerald-100 text-emerald-700';
};

const saldoAwalTampil = computed(
  () => (ringkasan.value.saldo_awal_periode || 0) + (ringkasan.value.saldo_awal_dalam || 0)
);

const acaraBelumDikredit = computed(() =>
  monitoringPatus.value.filter((item) => !item.sudah_dikredit)
);

const jumlahBelumDikredit = computed(() => acaraBelumDikredit.value.length);

const buildNoRefBast = (acaraId, dateStr) => {
  const m = String(dateStr || '').match(/^(\d{4})-(\d{2})-/);
  const wita = getWitaParts();
  const blnIdx = m ? Number(m[2]) - 1 : wita.month - 1;
  const thn = m ? m[1] : wita.year;
  return `${String(acaraId).padStart(3, '0')}/BAST-PATUS/CPS/${ROMAWI[blnIdx]}/${thn}`;
};

const kembali = () => {
  router.push('/admin');
};

const loadKas = async () => {
  if (filter.value.mulai && filter.value.selesai && filter.value.mulai > filter.value.selesai) {
    const tmp = filter.value.mulai;
    filter.value.mulai = filter.value.selesai;
    filter.value.selesai = tmp;
  }

  loading.value = true;
  errorMsg.value = '';
  const requestedFilter = {
    mulai: filter.value.mulai,
    selesai: filter.value.selesai,
    metode: filter.value.metode
  };

  try {
    const res = await cpsApi.getKasDashboard(
      requestedFilter.mulai,
      requestedFilter.selesai,
      requestedFilter.metode
    );
    if (res.data?.status === 'success' && res.data?.data) {
      ringkasan.value = res.data.data.ringkasan;
      mutasi.value = res.data.data.mutasi || [];
      monitoringPatus.value = res.data.data.monitoring_patus || [];
      lastFetchedFilter.value = requestedFilter;
    } else {
      errorMsg.value = res.data?.message || 'Gagal memuat data kas.';
    }
  } catch (err) {
    errorMsg.value = 'Gagal terhubung ke server.';
  } finally {
    loading.value = false;
  }
};

const openModalTransaksi = (kategori = 'keluar_operasional') => {
  formError.value = '';
  form.value = {
    tanggal: toLocalYmd(),
    jenis: ['saldo_awal', 'masuk_lain'].includes(kategori) ? 'masuk' : 'keluar',
    kategori,
    metode: 'tunai',
    acara_id: null,
    no_ref: '',
    nominal: null,
    keterangan: ''
  };
  showModal.value = true;
};

const openModalSaldoAwal = () => {
  formError.value = '';
  form.value = {
    tanggal: '2026-12-31',
    jenis: 'masuk',
    kategori: 'saldo_awal',
    metode: 'tunai',
    acara_id: null,
    no_ref: 'MIGRASI-2026',
    nominal: null,
    keterangan: 'Saldo awal kas CPS per 31 Desember 2026'
  };
  showModal.value = true;
};

const bukaModalKreditPatus = (item) => {
  const tgl = toLocalYmd();
  const calcNom = item.wajib_count * Number(item.nominal_iuran || 0);
  formError.value = '';
  form.value = {
    tanggal: tgl,
    jenis: 'keluar',
    kategori: 'penyerahan_patus',
    metode: 'tunai',
    acara_id: item.acara_id,
    no_ref: buildNoRefBast(item.acara_id, tgl),
    nominal: calcNom > 0 ? calcNom : null,
    keterangan: `Penyerahan Dana Patus - ${item.nama_acara}`
  };
  showModal.value = true;
};

const onKategoriChange = () => {
  if (['saldo_awal', 'masuk_lain'].includes(form.value.kategori)) {
    form.value.jenis = 'masuk';
  } else if (form.value.kategori !== 'koreksi') {
    form.value.jenis = 'keluar';
  }
  if (form.value.kategori !== 'penyerahan_patus') {
    form.value.acara_id = null;
  }
};

const onAcaraSelect = () => {
  const ac = acaraBelumDikredit.value.find((i) => i.acara_id === form.value.acara_id);
  if (ac) {
    const calcNom = ac.wajib_count * Number(ac.nominal_iuran || 0);
    form.value.nominal = calcNom > 0 ? calcNom : null;
    form.value.no_ref = buildNoRefBast(ac.acara_id, form.value.tanggal);
    form.value.keterangan = `Penyerahan Dana Patus - ${ac.nama_acara}`;
  }
};

const simpanTransaksi = async () => {
  if (saving.value) return;
  formError.value = '';
  saving.value = true;
  try {
    const res = await cpsApi.tambahKasTransaksi(form.value);
    if (res.data?.status === 'success') {
      showModal.value = false;
      await loadKas();
    } else {
      formError.value = res.data?.message || 'Gagal menyimpan transaksi kas.';
    }
  } catch (err) {
    formError.value = 'Gagal terhubung ke server.';
  } finally {
    saving.value = false;
  }
};

const hapusTransaksi = async (row) => {
  if (deletingId.value !== null) return;
  if (!confirm(`Hapus transaksi kas "${row.keterangan}" sebesar Rp ${formatRupiah(row.debit || row.kredit)}?`)) {
    return;
  }
  deletingId.value = row.id;
  try {
    const res = await cpsApi.hapusKasTransaksi(row.id);
    if (res.data?.status === 'success') {
      await loadKas();
    } else {
      alert(res.data?.message || 'Gagal menghapus transaksi.');
    }
  } catch (err) {
    alert('Gagal terhubung ke server.');
  } finally {
    deletingId.value = null;
  }
};

const exportPdfKas = () => {
  if (isExporting.value || loading.value) return;
  const element = document.getElementById('print-area-kas');
  if (!element) return;

  isExporting.value = true;
  const opt = {
    margin: [10, 10, 10, 10],
    filename: `Buku_Kas_CPS_${lastFetchedFilter.value.mulai}_sdb_${lastFetchedFilter.value.selesai}.pdf`,
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: {
      scale: 2,
      useCORS: true,
      logging: false,
      scrollX: 0,
      scrollY: 0,
      backgroundColor: '#ffffff'
    },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
  };

  html2pdf().set(opt).from(element).save().then(() => {
    isExporting.value = false;
  }).catch(() => {
    isExporting.value = false;
  });
};

onMounted(() => {
  loadKas();
});
</script>