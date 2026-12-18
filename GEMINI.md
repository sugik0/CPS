# Aturan Repo CPS
- Jangan mengubah atau menebak kredensial DB, token, atau secret bot asli. Gunakan config/env di luar Git.
- Jangan menjalankan migrasi/DROP/ALTER langsung ke database produksi; tulis saran SQL di laporan output saja.
- Cek nama file aktif sebenarnya di repo sebelum mengedit (mis. cps.php, src/api/cps.js, src/components/ModalKelolaAnggota.vue).
- Setiap selesai mengedit file PHP, jalankan `php -l <nama_file>`.