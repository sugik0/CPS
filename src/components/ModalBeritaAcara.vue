<template>
  <div
    v-if="show && acara"
    class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm z-[60] flex items-end sm:items-center justify-center p-0 sm:p-4"
  >
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-4xl w-full max-h-[94vh] flex flex-col shadow-2xl overflow-hidden">

      <!-- Header -->
      <div class="p-4 sm:p-5 border-b border-slate-100 flex justify-between items-center gap-3 shrink-0">
        <div>
          <h3 class="text-base sm:text-lg font-extrabold text-slate-900">
            📄 Cetak Berita Acara Dana Patus
          </h3>
          <p class="text-xs text-slate-500">
            {{ acara?.nama_acara }} · Lengkapi data lalu klik Export PDF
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

      <!-- Tab Mode -->
      <div class="px-4 sm:px-5 pt-3 shrink-0">
        <div class="flex bg-slate-100 p-1 rounded-xl text-xs font-bold">
          <button
            @click="activeMode = 'serah_terima'"
            type="button"
            class="flex-1 py-2 rounded-lg transition"
            :class="activeMode === 'serah_terima' ? 'bg-white text-indigo-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
          >
            1. BA Serah Terima Dana Patus
          </button>
          <button
            @click="activeMode = 'penutupan'"
            type="button"
            class="flex-1 py-2 rounded-lg transition"
            :class="activeMode === 'penutupan' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-500 hover:text-slate-800'"
          >
            2. BA Penutupan Dana Patus
          </button>
        </div>
      </div>

      <!-- Body Scrollable -->
      <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4">

        <!-- Form Pengaturan Data Surat -->
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3.5 sm:p-4 space-y-3">
          <p class="text-[11px] font-extrabold uppercase tracking-wide text-slate-600">
            Data Surat
          </p>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Organisasi (Kop)</label>
              <input
                v-model="form.namaOrganisasi"
                type="text"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Kota / Lokasi</label>
              <input
                v-model="form.kota"
                type="text"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">
                {{ activeMode === 'serah_terima' ? 'No. BA Serah Terima' : 'No. BA Penutupan' }}
              </label>
              <input
                v-if="activeMode === 'serah_terima'"
                v-model="form.noSuratSerahTerima"
                type="text"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
              <input
                v-else
                v-model="form.noSuratPenutupan"
                type="text"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>

            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Serah Terima</label>
              <input
                v-model="form.tglSerahTerima"
                type="date"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">
                Jumlah Dana Patus (Rp)
              </label>
              <input
                :value="nominalDiterima"
                @input="onManualNominalInput($event.target.value)"
                type="number"
                min="0"
                step="1000"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-bold text-indigo-700 focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
              <div class="flex items-center justify-between gap-2 mt-1">
                <span class="text-[10px] text-slate-500">
                  Rumus: {{ jumlahAnggotaWajib }} × Rp {{ formatRupiah(nominalIuranSatuan) }}
                </span>
                <button
                  v-if="!useAutoNominal"
                  @click="useAutoNominal = true"
                  type="button"
                  class="text-[10px] font-bold text-indigo-600 hover:underline"
                >
                  Pakai Rumus
                </button>
              </div>
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Metode Penyerahan</label>
              <select
                v-model="form.metode"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              >
                <option value="Tunai">Tunai</option>
                <option value="Transfer Bank">Transfer Bank</option>
              </select>
            </div>

            <!-- Penandatangan Sesuai Hirarki -->
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Bendahara (Yang Menyerahkan)</label>
              <input
                v-model="form.namaBendahara"
                type="text"
                placeholder="Kosongkan untuk tulis manual"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>
            <div>
              <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Ketua (Mengetahui)</label>
              <input
                v-model="form.namaKetua"
                type="text"
                placeholder="Kosongkan untuk tulis manual"
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              />
            </div>

            <!-- Khusus Mode Serah Terima -->
            <template v-if="activeMode === 'serah_terima'">
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Pilih Anggota Penerima</label>
                <select
                  v-model="selectedPenerimaId"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                >
                  <option value="">-- Pilih / Ketik Manual --</option>
                  <option v-for="a in sortedAnggota" :key="a.id" :value="String(a.id)">
                    {{ a.nama }} ({{ getTempekName(a.tempek_id) }})
                  </option>
                </select>
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Nama Penerima di Surat</label>
                <input
                  v-model="form.namaPenerima"
                  type="text"
                  placeholder="Nama lengkap penerima"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tempek Penerima</label>
                <input
                  v-model="form.tempekPenerima"
                  type="text"
                  placeholder="Contoh: Tempek Kangin"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Keterangan (Opsional)</label>
                <input
                  v-model="form.keterangan"
                  type="text"
                  placeholder="Misal: No. rekening tujuan / perwakilan"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-medium focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                />
              </div>
            </template>

            <!-- Khusus Mode Penutupan -->
            <template v-else>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tanggal Penutupan</label>
                <input
                  v-model="form.tglPenutupan"
                  type="date"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Periode Pengumpulan</label>
                <input
                  v-model="form.periodeTeks"
                  type="text"
                  placeholder="Contoh: 05 Jan s/d 20 Apr 2027"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-semibold focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                />
              </div>
              <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 mb-1">Keterangan Penutupan (Opsional)</label>
                <input
                  v-model="form.catatanPenutupan"
                  type="text"
                  placeholder="Misal: Selisih telah disesuaikan dengan kas CPS"
                  class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-medium focus:ring-2 focus:ring-emerald-500 focus:outline-none"
                />
              </div>
            </template>

            <!-- Catatan Tuan Rumah / Bebas Patus -->
            <div class="sm:col-span-2 lg:col-span-3">
              <div class="flex items-center justify-between gap-2 mb-1">
                <label class="text-[11px] font-bold text-slate-600">
                  Catatan Anggota Keluarga / Tuan Rumah (Bebas Patus — 1 nama per baris)
                </label>
                <button
                  @click="resetTuanRumahFromDb"
                  type="button"
                  class="text-[10px] font-bold text-indigo-600 hover:underline shrink-0"
                >
                  Muat dari data Bebas ({{ bebasFromDb.length }})
                </button>
              </div>
              <textarea
                v-model="form.tuanRumahText"
                rows="3"
                placeholder="Otomatis terisi dari anggota berstatus Bebas. Tambah atau edit 1 nama per baris bila perlu."
                class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 bg-white font-medium focus:ring-2 focus:ring-indigo-500 focus:outline-none"
              ></textarea>
              <p class="text-[10px] text-slate-500 mt-0.5">
                Total anggota: <b>{{ jumlahAnggotaTotal }}</b> − Tuan rumah/keluarga: <b>{{ tuanRumahLines.length }}</b> = <b>{{ jumlahAnggotaWajib }} anggota wajib patus</b> × Rp {{ formatRupiah(nominalIuranSatuan) }} = <b>Rp {{ formatRupiah(nominalRumus) }}</b>.
              </p>
            </div>
          </div>

          <div
            v-if="activeMode === 'penutupan' && stats.belumCount > 0"
            class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-800 font-semibold"
          >
            ⚠️ Masih ada <b>{{ stats.belumCount }} anggota</b> belum lunas (sisa Rp {{ formatRupiah(stats.totalSisa) }}). BA Penutupan sebaiknya dicetak setelah pembayaran selesai.
          </div>
        </div>

        <!-- PRATINJAU KERTAS A4 (100% Inline Hex Anti-oklch untuk html2pdf) -->
        <div class="border border-slate-300 rounded-xl overflow-x-auto bg-slate-200/70 p-2 sm:p-4">
          <div
            id="print-area-ba"
            style="background-color: #ffffff; color: #0f172a; font-family: 'Times New Roman', Times, serif; font-size: 13px; line-height: 1.55; padding: 32px 38px; max-width: 720px; margin: 0 auto;"
          >
            <!-- Kop Surat -->
            <div style="border-bottom: 3px double #0f172a; padding-bottom: 10px; text-align: center; margin-bottom: 22px;">
              <p style="font-size: 16px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; margin: 0; color: #0f172a;">
                {{ form.namaOrganisasi || 'CATUR PURWA SENTANA' }}
              </p>
              <p style="font-size: 14px; font-weight: 700; text-transform: uppercase; margin: 8px 0 2px 0; color: #0f172a; text-decoration: underline;">
                {{ activeMode === 'serah_terima' ? 'BERITA ACARA SERAH TERIMA DANA PATUS' : 'BERITA ACARA PENUTUPAN DANA PATUS' }}
              </p>
              <p style="font-size: 12px; color: #1e293b; margin: 0;">
                Nomor: {{ activeMode === 'serah_terima' ? form.noSuratSerahTerima : form.noSuratPenutupan }}
              </p>
            </div>

            <!-- ============ MODE 1: SERAH TERIMA DANA PATUS ============ -->
            <div v-if="activeMode === 'serah_terima'">
              <p style="margin: 0 0 12px 0; text-align: justify;">
                Pada hari ini, <b>{{ formatHariTanggalIndo(form.tglSerahTerima) }}</b>, bertempat di {{ form.kota || 'Denpasar' }}, telah dilaksanakan serah terima Dana Patus dari:
              </p>

              <!-- 1. Yang Menyerahkan (Bendahara) -->
              <table style="width: 100%; border-collapse: collapse; margin: 0 0 8px 0; font-size: 13px;">
                <tr>
                  <td style="width: 22px; padding: 1px 0; vertical-align: top;">1.</td>
                  <td style="width: 96px; padding: 1px 0; vertical-align: top;">Nama</td>
                  <td style="width: 14px; padding: 1px 0; vertical-align: top;">:</td>
                  <td style="padding: 1px 0; vertical-align: top;">
                    <b>{{ form.namaBendahara || '................................................' }}</b>
                  </td>
                </tr>
                <tr>
                  <td style="padding: 1px 0;"></td>
                  <td style="padding: 1px 0; vertical-align: top;">Jabatan</td>
                  <td style="padding: 1px 0; vertical-align: top;">:</td>
                  <td style="padding: 1px 0; vertical-align: top;">
                    Bendahara {{ form.namaOrganisasi || 'CATUR PURWA SENTANA' }}
                  </td>
                </tr>
                <tr>
                  <td style="padding: 1px 0;"></td>
                  <td colspan="3" style="padding: 1px 0; font-style: italic; color: #334155;">
                    (selanjutnya disebut Yang Menyerahkan)
                  </td>
                </tr>
              </table>

              <p style="margin: 0 0 8px 0;">kepada:</p>

              <!-- 2. Yang Menerima (Anggota) -->
              <table style="width: 100%; border-collapse: collapse; margin: 0 0 14px 0; font-size: 13px;">
                <tr>
                  <td style="width: 22px; padding: 1px 0; vertical-align: top;">2.</td>
                  <td style="width: 96px; padding: 1px 0; vertical-align: top;">Nama</td>
                  <td style="width: 14px; padding: 1px 0; vertical-align: top;">:</td>
                  <td style="padding: 1px 0; vertical-align: top;">
                    <b>{{ form.namaPenerima || '................................................' }}</b>
                  </td>
                </tr>
                <tr>
                  <td style="padding: 1px 0;"></td>
                  <td style="padding: 1px 0; vertical-align: top;">Tempek</td>
                  <td style="padding: 1px 0; vertical-align: top;">:</td>
                  <td style="padding: 1px 0; vertical-align: top;">
                    {{ form.tempekPenerima || '................................................' }}
                  </td>
                </tr>
                <tr>
                  <td style="padding: 1px 0;"></td>
                  <td colspan="3" style="padding: 1px 0; font-style: italic; color: #334155;">
                    (selanjutnya disebut Yang Menerima)
                  </td>
                </tr>
              </table>

              <p style="margin: 0 0 8px 0; text-align: justify;">
                Adapun rincian Dana Patus yang diserahterimakan adalah sebagai berikut:
              </p>

              <!-- Rincian Titik Dua Sejajar -->
              <table style="width: 100%; border-collapse: collapse; margin: 0 0 14px 20px; font-size: 13px;">
                <tr>
                  <td style="width: 170px; padding: 2px 0; vertical-align: top;">Keperluan Acara</td>
                  <td style="width: 14px; padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">
                    <b>{{ acara?.nama_acara }}</b> ({{ kategoriTeks }})
                  </td>
                </tr>
                <tr v-if="hasAcaraDate">
                  <td style="padding: 2px 0; vertical-align: top;">Tanggal Acara</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">{{ formatTanggalIndo(acara?.tanggal) }}</td>
                </tr>
                <tr>
                  <td style="padding: 2px 0; vertical-align: top;">Jumlah Anggota</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">
                    {{ jumlahAnggotaWajib }} orang<span v-if="tuanRumahLines.length > 0"> (dari {{ jumlahAnggotaTotal }} anggota)</span>
                  </td>
                </tr>
                <tr>
                  <td style="padding: 2px 0; vertical-align: top;">Nominal per Anggota</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">Rp {{ formatRupiah(nominalIuranSatuan) }},-</td>
                </tr>
                <tr>
                  <td style="padding: 3px 0; vertical-align: top; font-weight: 700;">Jumlah Dana Patus</td>
                  <td style="padding: 3px 0; vertical-align: top; font-weight: 700;">:</td>
                  <td style="padding: 3px 0; vertical-align: top; font-weight: 700; font-size: 13.5px;">
                    Rp {{ formatRupiah(nominalDiterima) }},-
                  </td>
                </tr>
                <tr>
                  <td style="padding: 2px 0; vertical-align: top;">Terbilang</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top; font-style: italic;">
                    {{ terbilangRupiah(nominalDiterima) }}
                  </td>
                </tr>
                <tr>
                  <td style="padding: 2px 0; vertical-align: top;">Metode Penyerahan</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">{{ form.metode }}</td>
                </tr>
                <tr v-if="form.keterangan">
                  <td style="padding: 2px 0; vertical-align: top;">Keterangan</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">{{ form.keterangan }}</td>
                </tr>
              </table>

              <!-- Catatan Tuan Rumah / Anggota Keluarga -->
              <div style="margin: 0 0 14px 0; font-size: 12.5px; page-break-inside: avoid; break-inside: avoid;">
                <p style="margin: 0 0 2px 0; font-weight: 700;">Catatan:</p>
                <template v-if="tuanRumahLines.length > 0">
                  <p style="margin: 0 0 4px 0;">
                    Anggota keluarga (tuan rumah) yang dibebaskan dari pembayaran Dana Patus sebanyak {{ tuanRumahLines.length }} orang:
                  </p>
                  <ol v-if="tuanRumahLines.length <= 4" style="margin: 0; padding-left: 22px;">
                    <li v-for="(item, idx) in tuanRumahLines" :key="idx" style="margin-bottom: 1px;">
                      {{ item }}
                    </li>
                  </ol>
                  <table v-else style="width: 100%; border-collapse: collapse; font-size: 12px; margin-left: 6px;">
                    <tr v-for="(pair, pIdx) in tuanRumahPairs" :key="pIdx">
                      <td style="width: 50%; padding: 1px 8px 1px 0; vertical-align: top;">
                        {{ pair.left.num }}. {{ pair.left.name }}
                      </td>
                      <td style="width: 50%; padding: 1px 0; vertical-align: top;">
                        <span v-if="pair.right">{{ pair.right.num }}. {{ pair.right.name }}</span>
                      </td>
                    </tr>
                  </table>
                </template>
                <p v-else style="margin: 0;">
                  Seluruh anggota ({{ jumlahAnggotaTotal }} orang) dikenakan pembayaran Dana Patus.
                </p>
              </div>

              <p style="margin: 0 0 26px 0; text-align: justify;">
                Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.
              </p>

              <!-- Tanda Tangan Standar Sesuai Hirarki -->
              <div style="page-break-inside: avoid; break-inside: avoid; font-size: 13px; color: #0f172a;">
                <p style="text-align: right; margin: 0 0 14px 0;">
                  {{ form.kota || 'Denpasar' }}, {{ formatTanggalIndo(form.tglSerahTerima) }}
                </p>
                <table style="width: 100%; border-collapse: collapse; text-align: center;">
                  <tr>
                    <td style="width: 50%; padding: 0 8px; vertical-align: top;">
                      <p style="margin: 0;">Yang Menyerahkan,</p>
                      <p style="margin: 0;">Bendahara,</p>
                      <div style="height: 62px;"></div>
                      <p style="margin: 0; font-weight: 700;">
                        ( {{ form.namaBendahara || '................................' }} )
                      </p>
                    </td>
                    <td style="width: 50%; padding: 0 8px; vertical-align: top;">
                      <p style="margin: 0;">Yang Menerima,</p>
                      <p style="margin: 0;">{{ form.tempekPenerima || 'Anggota' }},</p>
                      <div style="height: 62px;"></div>
                      <p style="margin: 0; font-weight: 700;">
                        ( {{ form.namaPenerima || '................................' }} )
                      </p>
                    </td>
                  </tr>
                  <tr>
                    <td colspan="2" style="padding-top: 26px;">
                      <p style="margin: 0;">Mengetahui,</p>
                      <p style="margin: 0;">Ketua {{ form.namaOrganisasi || 'CATUR PURWA SENTANA' }},</p>
                      <div style="height: 62px;"></div>
                      <p style="margin: 0; font-weight: 700;">
                        ( {{ form.namaKetua || '................................' }} )
                      </p>
                    </td>
                  </tr>
                </table>
              </div>
            </div>

            <!-- ============ MODE 2: PENUTUPAN DANA PATUS ============ -->
            <div v-else>
              <p style="margin: 0 0 12px 0; text-align: justify;">
                Pada hari ini, <b>{{ formatHariTanggalIndo(form.tglPenutupan) }}</b>, bertempat di {{ form.kota || 'Denpasar' }}, telah dilaksanakan rekapitulasi dan penutupan pengumpulan Dana Patus dengan rincian sebagai berikut:
              </p>

              <!-- Rincian Umum (Titik Dua Sejajar) -->
              <table style="width: 100%; border-collapse: collapse; margin: 0 0 14px 20px; font-size: 13px;">
                <tr>
                  <td style="width: 185px; padding: 2px 0; vertical-align: top;">Keperluan Acara</td>
                  <td style="width: 14px; padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">
                    <b>{{ acara?.nama_acara }}</b> ({{ kategoriTeks }})
                  </td>
                </tr>
                <tr v-if="hasAcaraDate">
                  <td style="padding: 2px 0; vertical-align: top;">Tanggal Acara</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">{{ formatTanggalIndo(acara?.tanggal) }}</td>
                </tr>
                <tr>
                  <td style="padding: 2px 0; vertical-align: top;">Ref. BA Serah Terima</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">
                    {{ form.noSuratSerahTerima }} (tanggal {{ formatTanggalIndo(form.tglSerahTerima) }})
                  </td>
                </tr>
                <tr>
                  <td style="padding: 2px 0; vertical-align: top;">Periode Pengumpulan</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">{{ form.periodeTeks || '-' }}</td>
                </tr>
                <tr>
                  <td style="padding: 2px 0; vertical-align: top;">Data Anggota</td>
                  <td style="padding: 2px 0; vertical-align: top;">:</td>
                  <td style="padding: 2px 0; vertical-align: top;">
                    {{ jumlahAnggotaWajib }} wajib ({{ stats.lunasCount }} lunas, {{ stats.belumCount }} belum lunas) dan {{ tuanRumahLines.length }} anggota keluarga/tuan rumah
                  </td>
                </tr>
              </table>

              <p style="margin: 0 0 6px 0; font-weight: 700;">Rekapitulasi Dana:</p>
              <table style="width: 100%; border-collapse: collapse; margin: 0 0 14px 20px; font-size: 13px;">
                <tr>
                  <td style="width: 245px; padding: 3px 0; vertical-align: top;">
                    Dana Patus Diserahkan ({{ jumlahAnggotaWajib }} × Rp {{ formatRupiah(nominalIuranSatuan) }})
                  </td>
                  <td style="width: 14px; padding: 3px 0; vertical-align: top;">:</td>
                  <td style="padding: 3px 0; vertical-align: top; white-space: nowrap;">
                    Rp {{ formatRupiah(nominalDiterima) }},-
                  </td>
                </tr>
                <tr>
                  <td style="padding: 3px 0; vertical-align: top;">Total Dana Patus Terkumpul</td>
                  <td style="padding: 3px 0; vertical-align: top;">:</td>
                  <td style="padding: 3px 0; vertical-align: top; font-weight: 700; white-space: nowrap;">
                    Rp {{ formatRupiah(stats.totalTerkumpul) }},-
                  </td>
                </tr>
                <tr v-if="stats.totalSisa > 0">
                  <td style="padding: 3px 0; vertical-align: top;">Sisa Belum Terbayar</td>
                  <td style="padding: 3px 0; vertical-align: top;">:</td>
                  <td style="padding: 3px 0; vertical-align: top; font-weight: 700; color: #991b1b; white-space: nowrap;">
                    Rp {{ formatRupiah(stats.totalSisa) }},-
                  </td>
                </tr>
                <tr>
                  <td style="padding: 5px 0 3px 0; border-top: 1px solid #0f172a; font-weight: 700;">Selisih</td>
                  <td style="padding: 5px 0 3px 0; border-top: 1px solid #0f172a; font-weight: 700;">:</td>
                  <td style="padding: 5px 0 3px 0; border-top: 1px solid #0f172a; font-weight: 700; white-space: nowrap;">
                    {{ selisihLabel }}
                  </td>
                </tr>
                <tr v-if="form.catatanPenutupan">
                  <td style="padding: 3px 0; vertical-align: top;">Keterangan</td>
                  <td style="padding: 3px 0; vertical-align: top;">:</td>
                  <td style="padding: 3px 0; vertical-align: top;">{{ form.catatanPenutupan }}</td>
                </tr>
              </table>

              <!-- Catatan Tuan Rumah -->
              <div v-if="tuanRumahLines.length > 0" style="margin: 0 0 14px 0; font-size: 12.5px; page-break-inside: avoid; break-inside: avoid;">
                <p style="margin: 0 0 2px 0; font-weight: 700;">Catatan:</p>
                <p style="margin: 0 0 4px 0;">
                  Anggota keluarga (tuan rumah) yang dibebaskan dari pembayaran Dana Patus sebanyak {{ tuanRumahLines.length }} orang:
                </p>
                <ol v-if="tuanRumahLines.length <= 4" style="margin: 0; padding-left: 22px;">
                  <li v-for="(item, idx) in tuanRumahLines" :key="idx" style="margin-bottom: 1px;">
                    {{ item }}
                  </li>
                </ol>
                <table v-else style="width: 100%; border-collapse: collapse; font-size: 12px; margin-left: 6px;">
                  <tr v-for="(pair, pIdx) in tuanRumahPairs" :key="pIdx">
                    <td style="width: 50%; padding: 1px 8px 1px 0; vertical-align: top;">
                      {{ pair.left.num }}. {{ pair.left.name }}
                    </td>
                    <td style="width: 50%; padding: 1px 0; vertical-align: top;">
                      <span v-if="pair.right">{{ pair.right.num }}. {{ pair.right.name }}</span>
                    </td>
                  </tr>
                </table>
              </div>

              <p style="margin: 0 0 26px 0; text-align: justify;">
                Demikian berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.
              </p>

              <!-- Tanda Tangan Internal Sesuai Hirarki -->
              <div style="page-break-inside: avoid; break-inside: avoid; font-size: 13px; color: #0f172a;">
                <p style="text-align: right; margin: 0 0 14px 0;">
                  {{ form.kota || 'Denpasar' }}, {{ formatTanggalIndo(form.tglPenutupan) }}
                </p>
                <table style="width: 100%; border-collapse: collapse; text-align: center;">
                  <tr>
                    <td style="width: 50%; padding: 0 8px; vertical-align: top;">
                      <p style="margin: 0;">Mengetahui,</p>
                      <p style="margin: 0;">Ketua {{ form.namaOrganisasi || 'CATUR PURWA SENTANA' }},</p>
                      <div style="height: 62px;"></div>
                      <p style="margin: 0; font-weight: 700;">
                        ( {{ form.namaKetua || '................................' }} )
                      </p>
                    </td>
                    <td style="width: 50%; padding: 0 8px; vertical-align: top;">
                      <p style="margin: 0;">Dibuat oleh,</p>
                      <p style="margin: 0;">Bendahara,</p>
                      <div style="height: 62px;"></div>
                      <p style="margin: 0; font-weight: 700;">
                        ( {{ form.namaBendahara || '................................' }} )
                      </p>
                    </td>
                  </tr>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Footer Tombol -->
      <!-- Footer Tombol -->
      <div class="p-3 sm:p-4 border-t border-slate-100 bg-white flex flex-col sm:flex-row gap-2 shrink-0">
        <button
          @click="$emit('close')"
          type="button"
          class="sm:flex-1 py-2.5 px-4 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition"
        >
          Tutup
        </button>

        <button
          v-if="activeMode === 'serah_terima' && statusKreditKas.checked && !statusKreditKas.error && !statusKreditKas.sudah"
          @click="catatKreditKasDariBa"
          :disabled="recordingKas || nominalDiterima <= 0"
          type="button"
          class="sm:flex-1 py-2.5 px-3 bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white rounded-xl text-xs font-extrabold transition"
        >
          {{ recordingKas ? 'Mencatat...' : '💸 Catat Kredit Kas' }}
        </button>
        <span
          v-else-if="activeMode === 'serah_terima' && statusKreditKas.sudah"
          :title="statusKreditKas.data?.tanggal ? 'Tercatat pada ' + formatTanggalIndo(statusKreditKas.data.tanggal) : 'Sudah tercatat'"
          class="sm:flex-1 py-2.5 px-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold flex items-center justify-center"
        >
          ✓ Sudah Dikredit Kas
        </span>
        <button
          v-else-if="activeMode === 'serah_terima' && statusKreditKas.error"
          @click="cekStatusKasAcara"
          type="button"
          :title="statusKreditKas.errorMessage || 'Gagal memeriksa status kas'"
          class="sm:flex-1 py-2.5 px-3 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 text-[11px] font-bold transition"
        >
          ⚠️ Gagal Cek Kas (Ulangi)
        </button>

        <button
          @click="exportPdf"
          :disabled="isExporting"
          type="button"
          class="sm:flex-[1.6] py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white rounded-xl text-xs font-extrabold shadow-md transition flex items-center justify-center gap-1.5"
        >
          <span>🖨️</span>
          <span>
            {{ isExporting
              ? 'Membuat PDF...'
              : (activeMode === 'serah_terima' ? 'Export PDF BA Serah Terima' : 'Export PDF BA Penutupan') }}
          </span>
        </button>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import html2pdf from 'html2pdf.js';
import cpsApi from '@/api/cps';

const props = defineProps({
  show: { type: Boolean, default: false },
  mode: { type: String, default: 'serah_terima' },
  acara: { type: Object, default: null },
  tempekList: { type: Array, default: () => [] },
  anggotaList: { type: Array, default: () => [] },
  pembayaranList: { type: Array, default: () => [] },
  talanganInfo: { type: Object, default: null },
  namaOrganisasiDefault: { type: String, default: 'CATUR PURWA SENTANA' }
});

const emit = defineEmits(['close', 'refresh']);

const activeMode = ref('serah_terima');
const selectedPenerimaId = ref('');
const isExporting = ref(false);
const useAutoNominal = ref(true);
const manualNominal = ref(0);

const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

const toLocalYmd = (d = new Date()) =>
  new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Makassar',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  }).format(d);

const parseYmd = (str) => {
  if (!str || String(str).startsWith('0000-00-00')) return null;
  const m = String(str).match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return null;
  return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
};

const formatRupiah = (val) => new Intl.NumberFormat('id-ID').format(Number(val) || 0);

const formatTanggalIndo = (str) => {
  const d = parseYmd(str);
  if (!d) return '-';
  return `${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
};

const formatHariTanggalIndo = (str) => {
  const d = parseYmd(str);
  if (!d) return '-';
  return `${HARI[d.getDay()]}, ${d.getDate()} ${BULAN[d.getMonth()]} ${d.getFullYear()}`;
};

const terbilangCore = (n) => {
  const num = Math.floor(Math.abs(n));
  const satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
  if (num < 12) return satuan[num];
  if (num < 20) return `${terbilangCore(num - 10)} belas`;
  if (num < 100) return `${terbilangCore(Math.floor(num / 10))} puluh${num % 10 ? ' ' + terbilangCore(num % 10) : ''}`;
  if (num < 200) return `seratus${num - 100 ? ' ' + terbilangCore(num - 100) : ''}`;
  if (num < 1000) return `${terbilangCore(Math.floor(num / 100))} ratus${num % 100 ? ' ' + terbilangCore(num % 100) : ''}`;
  if (num < 2000) return `seribu${num - 1000 ? ' ' + terbilangCore(num - 1000) : ''}`;
  if (num < 1000000) return `${terbilangCore(Math.floor(num / 1000))} ribu${num % 1000 ? ' ' + terbilangCore(num % 1000) : ''}`;
  if (num < 1000000000) return `${terbilangCore(Math.floor(num / 1000000))} juta${num % 1000000 ? ' ' + terbilangCore(num % 1000000) : ''}`;
  if (num < 1000000000000) return `${terbilangCore(Math.floor(num / 1000000000))} miliar${num % 1000000000 ? ' ' + terbilangCore(num % 1000000000) : ''}`;
  return '';
};

const terbilangRupiah = (val) => {
  const num = Math.round(Number(val) || 0);
  if (num <= 0) return 'Nol rupiah';
  const text = terbilangCore(num).trim();
  return text.charAt(0).toUpperCase() + text.slice(1) + ' rupiah';
};

const buildNomorSurat = (prefix, acaraId, dateStr) => {
  const d = parseYmd(dateStr) || parseYmd(toLocalYmd()) || new Date();
  const idPad = String(acaraId || 1).padStart(3, '0');
  return `${idPad}/${prefix}/CPS/${ROMAWI[d.getMonth()]}/${d.getFullYear()}`;
};

const form = ref({
  namaOrganisasi: props.namaOrganisasiDefault,
  kota: 'Denpasar',
  noSuratSerahTerima: '',
  noSuratPenutupan: '',
  tglSerahTerima: toLocalYmd(),
  tglPenutupan: toLocalYmd(),
  metode: 'Tunai',
  namaPenerima: '',
  tempekPenerima: '',
  keterangan: '',
  tuanRumahText: '',
  periodeTeks: '',
  catatanPenutupan: '',
  namaBendahara: '',
  namaKetua: ''
});

const hasAcaraDate = computed(() => Boolean(parseYmd(props.acara?.tanggal)));
const kategoriTeks = computed(() => (props.acara?.kategori === 'Duka' ? 'Duka Cita' : 'Suka Cita'));

const tempekMap = computed(() => {
  const map = new Map();
  (props.tempekList || []).forEach((t) => map.set(String(t?.id), t?.nama_tempek || ''));
  return map;
});

const getTempekName = (tempekId) => tempekMap.value.get(String(tempekId)) || '-';

const isAnggotaAktif = (a) => Boolean(a) && a.id !== undefined && (!a.status || a.status === 'aktif');

const sortedAnggota = computed(() =>
  [...(props.anggotaList || [])]
    .filter(isAnggotaAktif)
    .sort((a, b) => String(a?.nama || '').localeCompare(String(b?.nama || ''), 'id'))
);

// Daftar otomatis anggota tuan rumah / keluarga (status = 'bebas' di acara ini)
const bebasFromDb = computed(() => {
  if (!props.acara) return [];
  const aidStr = String(props.acara.id);
  const bebasIds = new Set(
    (props.pembayaranList || [])
      .filter((p) => p && String(p.acara_id) === aidStr && p.status === 'bebas')
      .map((p) => String(p.anggota_id))
  );

  return (props.anggotaList || [])
    .filter((a) => isAnggotaAktif(a) && bebasIds.has(String(a.id)))
    .map((a) => ({
      id: a.id,
      nama: a.nama || '-',
      tempek: getTempekName(a.tempek_id)
    }))
    .sort((a, b) => {
      const tDiff = String(a.tempek).localeCompare(String(b.tempek), 'id');
      if (tDiff !== 0) return tDiff;
      return String(a.nama).localeCompare(String(b.nama), 'id');
    });
});

const resetTuanRumahFromDb = () => {
  form.value.tuanRumahText = bebasFromDb.value
    .map((item) => (item.tempek && item.tempek !== '-' ? `${item.nama} (${item.tempek})` : item.nama))
    .join('\n');
};

const tuanRumahLines = computed(() =>
  String(form.value.tuanRumahText || '')
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
);

const tuanRumahPairs = computed(() => {
  const list = tuanRumahLines.value;
  const half = Math.ceil(list.length / 2);
  const pairs = [];
  for (let i = 0; i < half; i++) {
    pairs.push({
      left: { num: i + 1, name: list[i] },
      right: list[i + half] ? { num: i + half + 1, name: list[i + half] } : null
    });
  }
  return pairs;
});

// Rumus utama: (Total Anggota - Tuan Rumah/Keluarga) × Nominal Patus
const jumlahAnggotaTotal = computed(() => sortedAnggota.value.length);
const jumlahAnggotaWajib = computed(() => Math.max(0, jumlahAnggotaTotal.value - tuanRumahLines.value.length));
const nominalIuranSatuan = computed(() => Number(props.acara?.nominal_iuran) || 0);
const nominalRumus = computed(() => jumlahAnggotaWajib.value * nominalIuranSatuan.value);

const nominalDiterima = computed(() =>
  useAutoNominal.value ? nominalRumus.value : Math.max(0, Number(manualNominal.value) || 0)
);

const onManualNominalInput = (val) => {
  useAutoNominal.value = false;
  manualNominal.value = Math.max(0, Number(val) || 0);
};

// Rekap realisasi pembayaran (untuk Tab 2)
const stats = computed(() => {
  const res = {
    lunasCount: 0,
    belumCount: 0,
    totalTerkumpul: 0,
    totalSisa: 0,
    firstPayDate: '',
    lastPayDate: ''
  };
  if (!props.acara) return res;

  const aidStr = String(props.acara.id);
  const defaultNom = nominalIuranSatuan.value;
  const rows = (props.pembayaranList || []).filter((p) => p && String(p.acara_id) === aidStr);
  const payDates = [];

  rows.forEach((p) => {
    if (p.status === 'bebas') return;

    const hasOverride = p.nominal_tagihan !== null && p.nominal_tagihan !== undefined && p.nominal_tagihan !== '';
    const tagihan = hasOverride ? (Number(p.nominal_tagihan) || 0) : defaultNom;
    let terbayar = Number(p.nominal_terbayar) || 0;
    if (p.status === 'lunas' && terbayar <= 0) terbayar = tagihan;

    if (p.status === 'lunas') {
      res.lunasCount++;
    } else if (p.status === 'belum_bayar') {
      res.belumCount++;
    } else {
      return;
    }

    res.totalTerkumpul += terbayar;
    res.totalSisa += Math.max(0, tagihan - terbayar);
    if (p.tgl_bayar && !String(p.tgl_bayar).startsWith('0000-00-00')) {
      payDates.push(String(p.tgl_bayar).slice(0, 10));
    }
  });

  if (payDates.length > 0) {
    payDates.sort();
    res.firstPayDate = payDates[0];
    res.lastPayDate = payDates[payDates.length - 1];
  }
  return res;
});

const selisih = computed(() => stats.value.totalTerkumpul - nominalDiterima.value);

const selisihLabel = computed(() => {
  if (selisih.value === 0) return 'Rp 0 (Sesuai)';
  if (selisih.value > 0) return `+ Rp ${formatRupiah(selisih.value)},- (Lebih)`;
  return `- Rp ${formatRupiah(Math.abs(selisih.value))},- (Kurang)`;
});

const statusKreditKas = ref({ checked: false, sudah: false, data: null, error: false, errorMessage: '' });
const recordingKas = ref(false);

const cekStatusKasAcara = async () => {
  if (!props.acara?.id) return;
  const targetAcaraId = props.acara.id;
  statusKreditKas.value = { checked: false, sudah: false, data: null, error: false, errorMessage: '' };

  try {
    const res = await cpsApi.cekKreditPatus(targetAcaraId);
    if (props.acara?.id !== targetAcaraId) return;

    if (res.data?.status === 'success') {
      statusKreditKas.value = {
        checked: true,
        sudah: Boolean(res.data.sudah_dikredit),
        data: res.data.data || null,
        error: false,
        errorMessage: ''
      };
    } else {
      statusKreditKas.value = {
        checked: true,
        sudah: false,
        data: null,
        error: true,
        errorMessage: res.data?.message || 'Gagal memeriksa status kas acara.'
      };
    }
  } catch (err) {
    if (props.acara?.id === targetAcaraId) {
      statusKreditKas.value = {
        checked: true,
        sudah: false,
        data: null,
        error: true,
        errorMessage: 'Gagal terhubung ke server saat memeriksa status kas.'
      };
    }
  }
};

const catatKreditKasDariBa = async () => {
  if (!props.acara || statusKreditKas.value.error || statusKreditKas.value.sudah || nominalDiterima.value <= 0) return;

  const namaAcara = props.acara.nama_acara || 'Acara ini';
  const konfirmasi = confirm(
    `Catat kredit kas (pengeluaran) sebesar Rp ${formatRupiah(nominalDiterima.value)} untuk "${namaAcara}"?\n\n` +
    `PENTING: Jangan klik OK jika dana untuk acara ini sudah diserahkan sebelum pencatatan Saldo Awal Migrasi kas.`
  );
  if (!konfirmasi) return;

  recordingKas.value = true;
  try {
    const ket = `Penyerahan Dana Patus - ${namaAcara}` +
      (form.value.namaPenerima ? ` (Penerima: ${form.value.namaPenerima})` : '');

    const res = await cpsApi.tambahKasTransaksi({
      tanggal: form.value.tglSerahTerima,
      jenis: 'keluar',
      kategori: 'penyerahan_patus',
      metode: form.value.metode === 'Transfer Bank' ? 'transfer' : 'tunai',
      acara_id: props.acara.id,
      no_ref: form.value.noSuratSerahTerima,
      nominal: nominalDiterima.value,
      keterangan: ket
    });

    if (res.data?.status === 'success') {
      await cekStatusKasAcara();
      emit('refresh');
      alert('Berhasil dicatat sebagai Kredit Kas (keluar).');
    } else {
      alert(res.data?.message || 'Gagal mencatat kredit kas.');
    }
  } catch (err) {
    alert('Gagal terhubung ke server.');
  } finally {
    recordingKas.value = false;
  }
};

const initForm = () => {
  if (!props.acara) return;
  const today = toLocalYmd();
  const tglSurat = props.talanganInfo?.tanggal || (hasAcaraDate.value ? String(props.acara.tanggal).slice(0, 10) : today);

  activeMode.value = props.mode === 'penutupan' ? 'penutupan' : 'serah_terima';
  selectedPenerimaId.value = '';
  useAutoNominal.value = true;
  manualNominal.value = 0;

  const startPeriode = stats.value.firstPayDate ? formatTanggalIndo(stats.value.firstPayDate) : formatTanggalIndo(tglSurat);
  const endPeriode = stats.value.lastPayDate ? formatTanggalIndo(stats.value.lastPayDate) : formatTanggalIndo(today);

  form.value = {
    namaOrganisasi: form.value.namaOrganisasi || props.namaOrganisasiDefault,
    kota: form.value.kota || 'Denpasar',
    noSuratSerahTerima: props.talanganInfo?.no_ref || buildNomorSurat('BAST-PATUS', props.acara.id, tglSurat),
    noSuratPenutupan: buildNomorSurat('BAP-PATUS', props.acara.id, today),
    tglSerahTerima: tglSurat,
    tglPenutupan: today,
    metode: props.talanganInfo?.metode === 'transfer' ? 'Transfer Bank' : 'Tunai',
    namaPenerima: '',
    tempekPenerima: '',
    keterangan: props.talanganInfo?.keterangan || '',
    tuanRumahText: '',
    periodeTeks: `${startPeriode} s/d ${endPeriode}`,
    catatanPenutupan: '',
    namaBendahara: form.value.namaBendahara || '',
    namaKetua: form.value.namaKetua || ''
  };

  resetTuanRumahFromDb();
  cekStatusKasAcara();
};

watch(selectedPenerimaId, (aid) => {
  if (!aid) return;
  const anggota = (props.anggotaList || []).find((a) => String(a.id) === aid);
  if (anggota) {
    form.value.namaPenerima = anggota.nama || '';
    form.value.tempekPenerima = getTempekName(anggota.tempek_id);
  }
});

watch(() => props.show, (isOpen) => {
  if (isOpen) initForm();
});

const sanitizeFilePart = (str) => String(str || '').trim().replace(/[^a-zA-Z0-9_-]+/g, '_');

const exportPdf = () => {
  const element = document.getElementById('print-area-ba');
  if (!element || !props.acara) return;

  isExporting.value = true;
  const prefix = activeMode.value === 'serah_terima' ? 'BAST_Dana_Patus_CPS' : 'BA_Penutupan_Dana_Patus_CPS';
  const opt = {
    margin: [10, 10, 10, 10],
    filename: `${prefix}_${sanitizeFilePart(props.acara.nama_acara)}.pdf`,
    image: { type: 'jpeg', quality: 0.98 },
    html2canvas: { scale: 2, useCORS: true, logging: false },
    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
    pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
  };

  html2pdf().set(opt).from(element).save().then(() => {
    isExporting.value = false;
  }).catch((err) => {
    console.error('Export PDF Berita Acara gagal:', err);
    isExporting.value = false;
  });
};
</script>