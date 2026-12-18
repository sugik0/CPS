# AUDIT_FIX_PLAN.md — Perbaikan Repo CPS

Aturan wajib:
- Kerjakan hanya TAHAP yang diminta pada prompt, lalu berhenti dan tampilkan ringkasan perubahan + perintah verifikasi.
- Cek nama file aktif sebenarnya di repo sebelum mengedit (mis. cps.php, src/api/cps.js, src/components/ModalKelolaAnggota.vue).
- Jangan mengubah struktur database produksi otomatis; tulis saran ALTER/INDEX SQL sebagai catatan terpisah di output.
- Jangan menyisipkan atau menebak kredensial asli; gunakan env/config di luar Git.

## TAHAP A — Keamanan & Autentikasi
- cps.php:
  - Ganti kredensial DB & botSecret hardcoded ke file config/env di luar Git; tambahkan pesan error generik + error_log($e->getMessage()).
  - Batasi CORS hanya ke origin frontend resmi.
  - Tambahkan helper isValidDateYmd() dengan checkdate(), requirePost() untuk semua aksi mutasi/hapus/wa_logout (hapus fallback $_GET['id']), dan validasi is_array() untuk json_decode.
  - Tambahkan autentikasi token/sesi admin di server (endpoint verifikasi PIN ber-hash -> kembalikan token) dan proteksi semua endpoint admin & wa_logout.
  - Pisahkan/hapus kolom no_hp dari respons publik get_init_data (atau pisah endpoint publik vs admin).
- src/composables/useAdmin.js:
  - Hapus DEFAULT_PIN hardcoded; verifikasi PIN lewat API backend dan simpan token sesi.
  - Pada lockAdmin(), reset semua state modal (Wa, Kelola, Acara, Bayar, Laporan) ke false dan arahkan keluar dari /kas.
- src/api/cps.js:
  - Pindahkan baseURL ke import.meta.env.VITE_API_BASE_URL.
  - Tambahkan Axios interceptor Authorization Bearer token & auto-lock saat response 401.
- src/router/index.js:
  - Beri meta: { requiresAdmin: true } pada /kas dan tambahkan router.beforeEach guard ke /admin.

## TAHAP B — Logika Backend & Sinkronisasi API (cps.php)
- get_laporan_penerimaan: ambil dari pembayaran_log (bukan pembayaran), ikut SELECT ac.kategori, pl.jenis, pl.metode, validasi/tukar tanggal jika mulai > selesai, pakai rentang >= 00:00:00 dan <= 23:59:59.
- bayar_rapel: cocokkan nama field nominal di array cicilan dengan payload frontend ({ acara_id, nominal }) dan jumlahkan (+=) jika ada acara_id duplikat; tangani edge case nominal_iuran = 0 tanpa nominal_tagihan.
- create_acara: wajib cek is_numeric() untuk nominal_iuran dan is_scalar() pada anggota_bebas_ids.
- update_status_pembayaran: seragamkan nilai nominal_tagihan saat INSERT baru (NULL untuk bebas/default), rapikan pesan pra-migrasi tanpa hardcode tahun.
- selesaikan_acara: tambahkan AND status = 'aktif' dan cek rowCount().
- get_kas_dashboard (monitoring_patus): untuk acara selesai, gunakan tracked_wajib saja (jangan max dengan totalAnggota terbaru).
- cek_kredit_patus: bungkus try/catch dan tambahkan AND jenis = 'keluar'.
- bot_cek_tagihan: filter a.status = 'aktif' (atau tandai status) dan normalisasi awalan 620... ke 62...
- add_anggota / edit_anggota: validasi tempek_id (int & ada di tabel), tulis status = 'aktif' eksplisit saat add, cek ID ada di edit_anggota, cegah duplikat nama di add_tempek/edit_tempek.
- get_rekap_tunggakan: ikut kirim a.status AS status_anggota.
- tambah_kas_transaksi: batasi panjang teks no_ref/keterangan dan validasi acara_id pada subsidi_kas.
- delete_acara: batasi hanya acara aktif yang bisa dihapus.

## TAHAP C — Sinkronisasi Anggota Aktif, Metode Bayar, Navbar & Kas (Vue)
- AdminView.vue & AnggotaView.vue: kirim activeAnggotaCount (status aktif saja) ke :totalAnggota CardAcaraAktif.
- CekTunggakan.vue: jangan buat tagihan fiktif untuk anggota nonaktif/meninggal tanpa baris pembayaran; beri label status di dropdown atau sembunyikan nonaktif tanpa tunggakan.
- ModalDetailAcara.vue: filter allRows (anggota aktif atau punya baris pembayaran); tambah pilihan metode (tunai/transfer) & dialog confirm() saat ubah status dari lunas; bungkus persenLunas dengan Math.min(100, ...); teruskan talanganInfo ke ModalBeritaAcara.
- ModalBeritaAcara.vue: filter anggota aktif di sortedAnggota & bebasFromDb; pisahkan state error saat cekStatusKasAcara() gagal (jangan dianggap belum dikredit); emit('refresh') setelah catat kredit kas; hapus teks hardcode 2026; pakai tanggal Asia/Makassar.
- ModalBayarRapel.vue: tambah pilihan metode bayar (tunai/transfer), terima prop loading untuk tombol Step 2 (anti double-submit), tolak awalan tanda minus di cicilan, normalisasi 620..., kurangi nominal_terbayar untuk acara tetap, beri label status anggota nonaktif.
- AdminView.vue: teruskan metode & tgl_bayar ke cpsApi.bayarRapel; hapus double loadData() saat login; pakai selectedAcaraId + computed; beri guard double-submit & prop loading ke ModalTambahAcara; tampilkan toast error di loadData(); sesuaikan teks confirm selesaikan Iuran Wajib; clearTimeout toastTimer saat onUnmounted.
- Navbar.vue: ubah isAdminPage mencakup /kas, tambah shrink-0 pada link /kas; pindahkan modal admin ke App.vue (atau sesuaikan tombol saat di /kas).
- KasView.vue: perbaiki bentrok sticky top-0 dengan Navbar; selaraskan saldoAwalTampil vs baris awal tabel/PDF; simpan lastFetchedFilter untuk export PDF; ubah wrapper PDF dari height: 0 ke offscreen fixed; hapus duplikat if di badgeKategoriKas; kembali() langsung ke /admin; tambah guard loading hapus & modal, maxlength input, dan timezone Asia/Makassar.

## TAHAP D — Guard Anti-Error & UX Lainnya
- ModalLaporan.vue: dukung baris keluar/nominal negatif dari pembayaran_log dan tampilkan metode (tunai/transfer); perbaiki displayTotalPenerimaan saat nilai API 0; tampilkan banner error saat API gagal (jangan tampilkan "Tidak ada tunggakan"); validasi/tukar rentang tanggal; badge status_anggota di Tab 2; timezone Asia/Makassar.
- ModalTambahAcara.vue: ubah loading menjadi prop :submitting dari parent; filter anggota aktif di checklist bebas.
- ModalKelolaAnggota.vue: reset form saat modal ditutup; tampilkan peringatan tunggakan aktif saat menonaktifkan; normalizeHp; slice(0, 10) untuk tgl_nonaktif; samakan String(tempek_id); bersihkan notifTimer saat onUnmounted.
- ModalWaStatus.vue: clearInterval sebelum membuat interval baru, tambah overlap guard, hentikan polling saat isConnected === true, kosongkan qrCode saat error jaringan, tambah try/catch di handleLogout, disable tombol Muat Ulang saat loading.
- AnggotaView.vue: tambah state loading & error, optional chaining pada respons API, dan rapikan nested scroll/grid.
- Pastikan src/.DS_Store dihapus dan sertakan .env.example untuk VITE_API_BASE_URL.