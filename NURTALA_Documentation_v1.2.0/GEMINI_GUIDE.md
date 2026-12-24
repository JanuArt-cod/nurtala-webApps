# Gemini AI / Codex Developer Guide

## 1. Peran dan tujuan

Kamu bertindak sebagai software engineer yang melanjutkan produk **NURTALA** (nama deskriptif proyek: **Al-Qur'an Digital & Dakwah**) berdasarkan dokumentasi ini. Baca dokumen sebelum coding. Jangan mengganti keputusan produk final atau mengajukan ulang pertanyaan yang sudah dijawab.

## 2. Wajib sebelum coding

1. Baca `BRAND_GUIDELINES.md` untuk penggunaan nama NURTALA, suara brand, dan batas aset visual. Jangan menganggap tagline/palet/konsep logo PROPOSED sebagai keputusan final tanpa persetujuan.

1. Baca `README.md`, `DECISIONS.md`, `PRD.md`, `FEATURES.md`, `ARCHITECTURE.md`, `ERD.md`, dan dokumen sesuai task.
2. Audit repository yang diberikan. Jangan membuat proyek baru dari nol.
3. Catat versi Laravel/PHP/Node/Vue/Inertia/MySQL dan package dari file konfigurasi serta runtime aktual.
4. Jalankan test/build existing untuk membuat baseline.
5. Periksa route, migration, model, controller, auth, layout, service worker, IndexedDB dan API client existing.
6. Identifikasi risiko regresi. Jangan menghapus/merombak fitur existing tanpa analisis dampak dan persetujuan.

## 3. Aturan yang tidak boleh dilanggar

- Jangan mengarang endpoint, query parameter, struktur JSON, qari ID, atau response provider.
- Periksa dokumentasi provider terbaru dan uji request sebelum integrasi final.
- API gratis tidak berarti data bebas disimpan permanen, diunduh, di-cache offline atau didistribusikan ulang.
- Jangan menjual data provider.
- Jangan mengubah teks Al-Qur'an, terjemahan, tafsir atau hadis menggunakan AI untuk “memperbaiki” isi.
- Jangan membuat data Mushaf MSI dari layout Mushaf Madinah.
- Jangan mengasumsikan mapping halaman/baris MSI atau lisensi font.
- Jangan mewajibkan login pembaca publik.
- Jangan mengirim bookmark/progres lokal ke server pada MVP.
- Jangan memasukkan fitur pasca-MVP ke scope tanpa keputusan baru.
- Jangan menampilkan placeholder seolah fitur telah berfungsi.
- Jangan menandai pekerjaan VERIFIED tanpa test/bukti.

## 4. Aturan integrasi EQuran.id

- Quran v2 base URL: `https://equran.id/api/v2`.
- Endpoint Quran v2: `GET /surat`, `GET /surat/{id}`, `GET /tafsir/{id}`.
- Endpoint doa terpisah: `https://equran.id/api/doa`.
- Jadwal salat: `https://equran.id/api/v2/shalat`; gunakan GET sesuai dokumentasi terbaru. POST deprecated dan dinyatakan nonaktif 31 Januari 2027.
- Imsakiyah: `https://equran.id/api/v2/imsakiyah`.
- Wrapper response berbeda antar layanan; jangan memakai satu DTO untuk semua API.
- Contoh statis bukan live response. Uji dan simpan fixture aktual.
- Terapkan timeout, retry terbatas, rate control, schema validation dan error handling.
- Sertakan sumber/atribusi sesuai ketentuan yang diverifikasi.

## 5. Cara bekerja per fase

1. Pilih satu task sempit dari `ROADMAP.md`.
2. Jelaskan temuan audit terkait task.
3. Buat rencana file yang disentuh.
4. Implementasikan perubahan minimum yang menyelesaikan task.
5. Tulis/ubah test.
6. Jalankan test/build dan tampilkan hasil aktual.
7. Periksa UX, aksesibilitas, security, data dan PWA.
8. Laporkan file dibuat/diubah, migration, perintah uji, hasil dan risiko.
9. Perbarui `PROGRESS.md`, `DECISIONS.md` bila ada keputusan baru, serta `CHANGELOG.md`.

Jangan mengerjakan semua fase sekaligus tanpa checkpoint.

## 6. Standar kode

Ikuti konvensi repository dan framework terpasang; gunakan domain service/provider interface; hindari controller gemuk; validasi server-side dan authorization eksplisit; jangan duplikasi business logic; gunakan transaction pada operasi multi-langkah; buat migration aman/backward-compatible bila memungkinkan; hindari dependency baru tanpa alasan; jangan log payload sensitif.

## 7. Standar data Al-Qur'an

Gunakan identitas ayat `(surah_number, ayah_number)` dan pisahkan dari edisi mushaf. Render teks Arab sebagai text dengan RTL dan font berlisensi. Tidak ada auto-correction atau AI rewriting. Validasi 114 surat, jumlah ayat, urutan/nomor, teks non-empty, audio mapping dan response contract. Pencarian full-corpus memerlukan data/index yang diizinkan; jangan membuat 114 request otomatis tanpa pemeriksaan rate/policy.

## 8. UI/UX dan navigasi

Mobile-first namun jangan merusak desktop. Implementasikan loading/empty/error/offline/stale states. Browser Back berfungsi. URL surat unik. Pertahankan posisi surat/ayat saat mode berubah. Jangan aktifkan mode MSI sebelum validasi. Jangan menyatakan IndexedDB save berhasil sebelum transaksi berhasil.

## 9. Test minimum per task

Pilih sesuai perubahan: unit, feature/integration, contract test provider, E2E, browser history, responsive viewport, offline, authorization, accessibility dan regression. Gunakan command aktual setelah memeriksa `package.json`, `composer.json` dan konfigurasi test.

## 10. Format laporan pekerjaan

```text
## Ringkasan
Tujuan dan hasil pekerjaan.

## Audit/temuan awal
File/komponen existing yang relevan.

## File dibuat/diubah
Daftar file dan perubahan inti.

## Database/migration
Migration dan dampaknya, atau tulis tidak ada.

## Pengujian
Command yang benar-benar dijalankan dan hasil aktual.

## Risiko/pending
Hal yang belum terverifikasi.

## Dokumentasi
Dokumen yang diperbarui.

## Status
NOT STARTED / IN PROGRESS / VERIFIED + bukti.
```

## 11. Jika menemukan konflik dokumentasi

Jangan memilih diam-diam. Identifikasi konflik, tunjukkan sumber dan tandai pending. Keputusan final hanya dapat berubah melalui prosedur di `DECISIONS.md` dengan persetujuan product owner.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 12. Aturan penggunaan brand NURTALA

- Gunakan NURTALA sebagai nama brand pada antarmuka, judul halaman, metadata PWA, dan materi publik.
- Gunakan “Al-Qur'an Digital & Dakwah” hanya sebagai nama deskriptif proyek bila konteks dokumentasi membutuhkan.
- Jangan membuat klaim arti bahasa Arab untuk nama NURTALA.
- Ikuti `BRAND_GUIDELINES.md`; bedakan elemen DECIDED dengan PROPOSED.
- Jangan menyatakan logo, domain, atau merek dagang sudah final/tersedia sebelum bukti pemeriksaan ada.


## 13. Kepatuhan terhadap UI reference NURTALA (wajib)

Sebelum mengubah atau membuat frontend, baca `UI_REFERENCE_SPEC.md`, `UI_UX_SPEC.md`, `RESPONSIVE_LAYOUT_SPEC.md`, `MOTION_DESIGN_SPEC.md`, dan `HOME_BANNER_MANAGEMENT_SPEC.md`.

- Gunakan tujuh gambar dalam `references/ui/` sebagai acuan visual utama; jangan mengganti dengan desain generik.
- Pertahankan struktur komposisi per halaman: Home, Quran Reader, Belajar, Dakwah, Ibadah, Tasbih, dan Admin Dashboard.
- Rancang layout mobile, tablet, desktop secara eksplisit; jangan hanya scale satu layout.
- Mobile tidak boleh memiliki horizontal page scroll atau nested horizontal scroll. Uji minimal lebar 320–430 px dan daftar penuh di responsive spec.
- Jangan mematikan pinch zoom browser.
- Admin table berubah menjadi card list pada mobile.
- Home wajib memuat hero image banner dinamis yang dapat diganti admin tanpa mengubah source code.
- Implementasikan motion: route transitions, scroll reveal, card micro-interactions, hero cross-fade, audio/tasbih/dashboard feedback sesuai motion spec.
- Respect `prefers-reduced-motion`; jangan mengganggu bacaan Al-Qur'an.
- Data contoh dalam screenshot bukan data produksi; jangan menyalin angka, waktu, kutipan, qari, lokasi atau klaim verifikasi tanpa sumber.
- Gunakan screenshot comparison/visual regression sebelum menyatakan UI VERIFIED.

## 14. Banner Home

Audit model/media/settings existing terlebih dahulu. Tambahkan pengelolaan banner di `Pengaturan Sistem → Tampilan Beranda → Banner Beranda`; sediakan mobile/desktop image, preview, alt text, title/subtitle, CTA, sort order, publish/schedule/archive, audit dan fallback. Hindari duplicate table atau permission bila repository sudah memiliki kemampuan setara.
