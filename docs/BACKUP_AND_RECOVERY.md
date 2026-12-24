# Backup & Recovery NURTALA

Dokumen operasional backup dan *restore drill* mengikuti pedoman keamanan dan rilis proyek (`SECURITY_SPEC.md` dan `RELEASE_CHECKLIST.md`).

## Prinsip Utama
1. **Di luar web root:** backup default disimpan di `/c/xampp/nurtala-backups` (bukan di `htdocs/` atau `public/`).
2. **Tanpa kredensial di repository:** `scripts/backup-nurtala.sh` dan `scripts/restore-drill.sh` membaca `.env` saat runtime lewat file konfigurasi sementara (`chmod 600`) yang otomatis dihapus saat skrip berakhir.
3. **Verifikasi integritas:** setiap arsip disertai `manifest.txt` dan `checksums.sha256`.
4. **Backup tidak dianggap valid sampai *restore drill* diuji.**

## Menjalankan Backup
```bash
bash scripts/backup-nurtala.sh
```

Variabel lingkungan opsional:
- `BACKUP_DIR` — lokasi tujuan backup (default: `/c/xampp/nurtala-backups`).
- `RETENTION_DAYS` — hapus otomatis backup `nurtala_*` yang lebih tua dari N hari (default: `14`; isi `0` untuk menonaktifkan).
- `MYSQLDUMP_BIN` — path binary `mysqldump` (default: `/c/xampp/mysql/bin/mysqldump.exe`).

## Menjalankan Restore Drill (Aman / Terisolasi)
```bash
# Menggunakan backup terbaru, lalu otomatis menghapus DB uji setelah selesai
bash scripts/restore-drill.sh

# Menggunakan folder backup spesifik
bash scripts/restore-drill.sh /c/xampp/nurtala-backups/nurtala_YYYYMMDD_HHMMSS
```

Skrip hanya menulis ke database uji berakhiran `_restore_drill` (default: `nurtala_restore_drill`) dan menolak menimpa `DB_DATABASE` aktif.

## Pemulihan Darurat (Manual, Production/Staging)
1. Aktifkan mode perawatan: `php artisan down`.
2. Simpan snapshot kondisi database saat ini sebelum menimpa data.
3. Validasi arsip: `(cd /path/ke/backup && sha256sum -c checksums.sha256)`.
4. Restore database ke database target yang sudah disiapkan dengan `mysql --defaults-extra-file=...`.
5. Ekstrak `media_public.tar.gz` ke `storage/app/` (pastikan junction/symlink `public/storage` tetap mengarah ke `storage/app/public`).
6. Bersihkan cache config/route/view: `php artisan optimize:clear`.
7. Uji halaman publik, login admin, gambar banner, dan log terbaru sebelum `php artisan up`.

## Catatan Retensi & Lingkungan (Pending Decision P-011)
- Kebijakan retensi final backup, salinan *off-site*/enkripsi untuk production, serta jadwal cron/Task Scheduler menunggu finalisasi keputusan **P-011** dan spesifikasi hosting production.
- Proyek ini belum memakai Git (`Bukan git repo`); pertimbangkan inisialisasi repository Git privat (dengan `.env` dan `storage/` tetap di-ignore) sebagai pelengkap keamanan perubahan kode.
