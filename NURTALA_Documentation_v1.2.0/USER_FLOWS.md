# User Flows

## 1. Prinsip alur

Alur publik tidak memerlukan login. Bookmark dan progres belajar disimpan pada perangkat. Aksi admin selalu melalui autentikasi dan pemeriksaan permission di server. Setiap alur harus mempunyai loading, empty, error, dan offline state.

## 2. Pengguna publik

### 2.1 Membuka aplikasi

1. Pengguna membuka URL aplikasi.
2. Aplikasi memuat app shell dan beranda.
3. Status online/offline diperiksa.
4. Jika data dinamis belum tersedia saat offline, tampilkan keadaan offline dan fitur yang masih dapat digunakan.
5. Jangan menampilkan modal login yang menghalangi penggunaan publik.

### 2.2 Membaca Al-Qur'an

1. Pengguna membuka menu Al-Qur'an.
2. Aplikasi menampilkan daftar surat 1–114 dengan metadata tervalidasi.
3. Pengguna mencari atau memilih surat.
4. Aplikasi membuka `/quran/surah/{slug}`.
5. Detail surat menampilkan ayat, teks Arab, dan terjemahan bila hak tampil telah dikonfirmasi.
6. Pengguna memilih ayat; posisi surat/ayat disimpan lokal.
7. Browser Back kembali ke konteks sebelumnya secara normal.
8. Jika provider gagal, tampilkan error/retry dan jangan mengarang isi ayat.

### 2.3 Berpindah mode baca

1. Pengguna sedang membaca surat pada nomor ayat tertentu.
2. Pengguna berpindah dari mode daftar ke mode halaman MSI (hanya bila fitur telah diaktifkan).
3. Aplikasi mempertahankan identitas surat dan ayat.
4. Jika mapping edisi tidak tersedia, mode MSI tidak boleh menyajikan halaman palsu; jelaskan keterbatasan dan arahkan kembali ke daftar ayat.

### 2.4 Bookmark dan terakhir dibaca

1. Pengguna menekan bookmark pada ayat.
2. Aplikasi menyimpan nomor surat/ayat dan metadata minimum di IndexedDB.
3. Daftar bookmark memperlihatkan rujukan; pengguna dapat membuka atau menghapusnya.
4. Setiap posisi baca yang sah diperbarui sebagai last-read lokal.
5. Saat aplikasi dibuka kembali, posisi terakhir dapat dipulihkan.
6. Jika IndexedDB gagal, tampilkan pesan bahwa progres mungkin tidak tersimpan; jangan tampilkan sukses palsu.

### 2.5 Latihan hafalan

1. Pengguna memilih surat dan rentang ayat.
2. Pengguna mengaktifkan hide/show untuk menyembunyikan teks.
3. Pengguna mengulang ayat secara manual.
4. Pengguna memberi status hafalan pada ayat/rentang.
5. Status disimpan di perangkat.
6. Statistik dihitung dari aktivitas lokal tanpa mengklaim pengukuran tajwid.

### 2.6 Target bacaan/khatam

1. Pengguna membuka fitur target.
2. Pengguna menetapkan target bacaan harian atau target khatam.
3. Aplikasi menyimpan target dan aktivitas yang diperlukan secara lokal.
4. Progres diperbarui dari pembacaan yang dicatat.
5. Pengguna dapat mengubah/menghapus target. Tidak ada sinkronisasi cloud pada MVP.

### 2.7 Jadwal salat dan imsak

1. Pengguna membuka menu Ibadah.
2. Pengguna memilih provinsi/kabupaten-kota manual; geolokasi hanya boleh menjadi pilihan opsional setelah izin eksplisit.
3. Aplikasi meminta periode jadwal yang relevan.
4. Halaman menampilkan lokasi, periode/tanggal, zona waktu bila relevan, sumber, dan freshness.
5. Jika API gagal, cache hanya boleh ditampilkan bila diizinkan dan diberi label waktu; tanpa cache, tampilkan pesan gagal.
6. Imsak tidak dipresentasikan sebagai waktu Subuh.

### 2.8 Doa, zikir, tasbih, kalender Hijriah

- **Doa/zikir:** pilih kategori → buka detail → baca teks/arti/sumber yang tersedia → salin/berbagi bila didukung.
- **Tasbih:** mulai → tambah hitungan → reset dengan tindakan jelas. Penyimpanan lokal harus dijelaskan.
- **Kalender Hijriah:** tampilkan tanggal beserta metode/sumber yang telah diputuskan; jelaskan kemungkinan perbedaan tanggal menurut otoritas setempat.

### 2.9 Dakwah

1. Pengguna membuka artikel/hadis/kajian/edukasi.
2. Pengguna menelusuri kategori atau pencarian.
3. Daftar hanya menampilkan status `published`.
4. Detail menampilkan sumber, tanggal, metadata dan tautan yang sesuai.
5. Berbagi memakai Web Share API atau fallback salin URL.

## 3. Alur admin

### 3.1 Login

1. Admin membuka `/admin/login`.
2. Mengirim kredensial melalui HTTPS.
3. Server memvalidasi autentikasi dan menerbitkan session aman.
4. Pengguna tanpa permission tidak dapat mengakses modul admin meski mengetahui URL.
5. Login gagal menampilkan pesan generik yang tidak membocorkan apakah identifier terdaftar.

### 3.2 Membuat dan menerbitkan artikel

1. Admin dengan permission create membuka form artikel.
2. Mengisi judul, slug, ringkasan, isi, kategori/tag, gambar (jika ada), dan referensi.
3. Server memvalidasi sanitasi, slug unik, dan ukuran unggahan.
4. Konten disimpan sebagai draft.
5. Admin meninjau preview dan metadata sumber.
6. Admin dengan permission publish mengubah status ke published.
7. Sistem mencatat audit log berisi aktor, aksi, entitas, waktu, dan ringkasan perubahan.

### 3.3 Mengelola hadis

1. Admin membuat item hadis.
2. Mengisi matan, terjemahan jika ada, perawi, kitab, nomor/penanda lokasi, derajat/status verifikasi bila relevan, dan referensi sumber.
3. Sistem mencegah publish bila referensi wajib belum lengkap.
4. Reviewer memeriksa rujukan dan penulisan.
5. Setelah disetujui, admin mempublikasikan.
6. Koreksi setelah publish dicatat dalam audit log.

### 3.4 Mengelola kajian

1. Admin mengisi judul, deskripsi, pemateri, penyelenggara, tanggal/waktu, lokasi atau tautan, dan status.
2. Sistem memeriksa format waktu dan kelengkapan.
3. Konten disimpan sebagai draft lalu dipublikasikan.
4. Kajian yang lewat tanggal mengikuti aturan status/arsip; tidak otomatis dihapus tanpa keputusan.

### 3.5 Pengguna, role, permission, dan pengaturan

1. Admin berwenang membuka manajemen pengguna.
2. Membuat/menonaktifkan akun admin dan menetapkan role.
3. Perubahan role/permission dicatat pada audit log.
4. Setting global divalidasi dan dicatat.
5. Semua otorisasi diperiksa backend; menyembunyikan tombol saja tidak cukup.

## 4. Alur error penting

| Kondisi | Respons |
|---|---|
| API timeout | Pesan gangguan, tombol coba lagi, cache yang sah diberi label |
| Offline tanpa cache | Jelaskan konten belum tersedia offline |
| IndexedDB gagal | Beri tahu progres mungkin tidak tersimpan |
| Surat tidak ditemukan | 404 ramah dengan tautan daftar surat |
| Ayat di luar rentang | Tolak dan tampilkan rujukan valid |
| Akses admin ditolak | 403 atau redirect login sesuai status autentikasi |
| Draft diminta publik | 404 atau tidak ditampilkan; jangan bocorkan konten |
| Audio gagal | Tampilkan error player; teks baca tetap tersedia |

## 5. Navigasi browser

- Gunakan URL unik untuk tiap surat.
- Perubahan surat/halaman menjadi navigasi dengan riwayat wajar.
- Perubahan ayat dapat memperbarui query/hash atau state; jangan menambah history entry pada setiap scroll kecil.
- Back dari detail surat kembali ke daftar atau halaman asal.
- Jangan selalu mengarahkan tombol kembali internal ke beranda.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 6. Alur banner Home (admin dan publik)

### Admin mengelola banner

1. Admin login dan membuka `Pengaturan Sistem → Tampilan Beranda → Banner Beranda`.
2. Admin melihat daftar thumbnail, status, jadwal dan urutan banner.
3. Admin membuat/mengedit banner: label, judul, subtitle, image mobile, image desktop (opsional), alt text, CTA, periode dan urutan.
4. UI menampilkan preview pada ukuran mobile dan desktop.
5. Server memvalidasi hak file, MIME, ukuran, alt text, CTA, periode dan permission.
6. Admin menyimpan draft atau publish/menjadwalkan banner.
7. Operasi tercatat di audit log dan cache banner diperbarui.
8. Home mengambil hanya banner published yang aktif dan menampilkannya sesuai urutan.

### Pengguna melihat banner

1. Home meminta konfigurasi banner aktif.
2. Jika hanya satu, tampilkan satu banner tanpa indikator palsu.
3. Jika lebih dari satu, tampilkan carousel dengan cross-fade dan dot/button kontrol.
4. Pengguna dapat membuka CTA yang tervalidasi.
5. Jika data gagal/tidak ada, tampilkan fallback brand dan jangan menampilkan kotak kosong.

## 7. Alur responsive dan motion

- Layout berubah menurut breakpoint, bukan sekadar scaling.
- Mobile tidak mengizinkan horizontal scrolling; tab/list/tabel di-reflow.
- Perpindahan route memakai transisi ringan tanpa merusak browser history.
- Scroll reveal memunculkan section/card saat masuk viewport; konten tetap tampil bila motion dinonaktifkan.
- Quran Reader tidak menganimasikan setiap ayat secara mencolok; fokus bacaan dipertahankan.
- Tasbih memberi feedback visual per hitungan; getar opsional.

Detail teknis berada pada `RESPONSIVE_LAYOUT_SPEC.md` dan `MOTION_DESIGN_SPEC.md`.
