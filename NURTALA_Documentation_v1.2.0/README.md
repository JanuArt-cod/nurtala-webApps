# NURTALA — Dokumentasi Proyek Al-Qur'an Digital & Dakwah

> Paket dokumentasi acuan produk, analisis sistem, arsitektur, integrasi data, desain pengalaman, keamanan, dan proses rilis.

## 1. Gambaran singkat

**NURTALA** adalah brand produk untuk platform Islami berbasis Web App dan Progressive Web App (PWA). “Al-Qur'an Digital & Dakwah” tetap menjadi nama deskriptif proyek dan folder dokumentasi historis. Al-Qur'an merupakan fitur utama, didukung pembelajaran Al-Qur'an, ibadah harian, dakwah digital, serta panel administrasi.

Lima pilar resmi: (1) Al-Qur'an Digital, (2) Pembelajaran Al-Qur'an, (3) Ibadah Harian, (4) Dakwah Islam Digital, dan (5) Panel Admin. Kelima pilar wajib mempunyai fungsi dasar yang benar-benar berjalan pada MVP. Halaman statis atau placeholder tidak memenuhi ruang lingkup.

## 2. Identitas brand dan keputusan yang sudah ditetapkan

- Nama brand resmi: **NURTALA**.
- Deskripsi kategori yang direkomendasikan: **Platform Digital Islami**.
- Tagline rekomendasi: **Cahaya Ilmu, Teman Ibadah.** (PROPOSED; menunggu persetujuan final).
- Arah visual awal, warna, suara brand, dan konsep logo dijelaskan di `BRAND_GUIDELINES.md`; elemen visual tersebut belum dianggap sebagai logo final.
- Nama merek, domain, dan akun media sosial masih memerlukan pemeriksaan ketersediaan.


- Backend Laravel, frontend Vue.js, integrasi Inertia.js, database MySQL.
- Web App + PWA; pendekatan mobile-first dan tetap mendukung desktop.
- Versi framework, runtime, dan package ditentukan setelah audit environment, bukan diasumsikan oleh dokumen ini.
- Pengguna publik tidak wajib login. Autentikasi diwajibkan untuk panel admin.
- Bookmark, terakhir dibaca, target bacaan, target khatam, progres hafalan, dan statistik dasar disimpan lokal pada MVP menggunakan IndexedDB atau mekanisme setara.
- Mushaf yang ditargetkan adalah Mushaf Standar Indonesia (MSI), tipe Usmani. Identitas ayat dipisahkan dari pemetaan halaman/baris edisi mushaf.
- Mode daftar ayat adalah baseline. Mode halaman MSI hanya aktif setelah pemetaan dan font tervalidasi.
- Kedua mode baca harus mempertahankan posisi surat/ayat saat berpindah mode.
- Halaman surat mempunyai URL unik, misalnya `/quran/surah/yasin`, dan browser Back harus bekerja normal.
- EQuran.id API v2 adalah sumber integrasi awal untuk data Al-Qur'an, dengan pemeriksaan hak penggunaan dan validasi berkelanjutan.

## 3. Referensi UI dan layout terbaru

Versi 1.2.0 memasukkan tujuh screenshot acuan utama ke `references/ui/`. Ikuti `UI_REFERENCE_SPEC.md` untuk komposisi tiap halaman, `RESPONSIVE_LAYOUT_SPEC.md` untuk dua layout desktop/mobile dan larangan horizontal scroll, `MOTION_DESIGN_SPEC.md` untuk animasi, serta `HOME_BANNER_MANAGEMENT_SPEC.md` untuk banner Home dinamis yang dikelola admin.

## 4. Peta dokumentasi

| Kebutuhan | Dokumen |
|---|---|
| Identitas brand | `BRAND_GUIDELINES.md` |
| Pedoman kerja AI/developer | `SKILL.md` |
| Gambaran produk | `PRODUCT_DOCUMENTATION.md` |
| Kebutuhan dan acceptance criteria | `PRD.md` |
| Fitur dan prioritas | `FEATURES.md` |
| Alur publik dan admin | `USER_FLOWS.md` |
| Arsitektur | `ARCHITECTURE.md` |
| Entitas dan relasi | `ERD.md` |
| Kebijakan sumber data | `DATA_SOURCE_SPEC.md` |
| Integrasi API | `API_INTEGRATION_SPEC.md` |
| Validasi data Al-Qur'an | `QURAN_DATA_VALIDATION_SPEC.md` |
| Offline/PWA | `PWA_OFFLINE_SPEC.md` |
| UI/UX | `UI_UX_SPEC.md` |
| Referensi gambar UI | `UI_REFERENCE_SPEC.md` + `references/ui/` |
| Layout desktop/mobile dan no horizontal overflow | `RESPONSIVE_LAYOUT_SPEC.md` |
| Motion/animasi | `MOTION_DESIGN_SPEC.md` |
| Banner Home dinamis | `HOME_BANNER_MANAGEMENT_SPEC.md` |
| SEO dan URL | `SEO_SPEC.md` |
| Keamanan dan privasi | `SECURITY_SPEC.md` |
| Roadmap | `ROADMAP.md` |
| Keputusan dan pending | `DECISIONS.md` |
| Status proyek | `PROGRESS.md` |
| Instruksi AI coding | `GEMINI_GUIDE.md` |
| Istilah | `GLOSSARY.md` |
| Checklist rilis | `RELEASE_CHECKLIST.md` |
| Referensi | `EXTERNAL_REFERENCES.md` |
| Strategi pengujian (tambahan) | `TESTING_STRATEGY.md` |
| Tata kelola konten (tambahan) | `CONTENT_GOVERNANCE_SPEC.md` |
| Riwayat perubahan | `CHANGELOG.md` |

## 5. Status yang digunakan

- **DECIDED**: keputusan produk sudah ditetapkan dan tidak boleh diubah sepihak.
- **PENDING VERIFICATION**: membutuhkan pemeriksaan sumber, lisensi, data aktual, atau uji teknis.
- **PROPOSED**: rancangan yang direkomendasikan, belum menjadi keputusan final.
- **NOT STARTED / IN PROGRESS / VERIFIED**: status pekerjaan implementasi. `VERIFIED` hanya boleh digunakan setelah bukti pengujian tersedia.

## 6. Batas penting

Dokumentasi EQuran.id yang diperiksa pada 19 Desember 2026 menunjukkan endpoint Al-Qur'an v2 dan layanan terpisah untuk doa, jadwal salat, serta imsakiyah. Terms of Service yang terlihat menyebut penggunaan wajar, rate limiting, larangan memperjualbelikan data, dan perlindungan hak cipta pada terjemahan, tafsir, audio, serta fitur aplikasi. Detail retensi, penyimpanan permanen, distribusi ulang, dan lisensi per konten tetap harus diverifikasi. Lihat `DATA_SOURCE_SPEC.md` dan `EXTERNAL_REFERENCES.md`.

Dokumen ini bukan instruksi untuk memulai ulang aplikasi. Jika repository sudah ada, developer wajib mengaudit dan melanjutkan struktur yang berjalan.

## 7. Prinsip kerja

1. Lindungi integritas teks Al-Qur'an di atas kemudahan implementasi.
2. Jangan mengarang endpoint, payload, sumber, lisensi, atau pemetaan MSI.
3. Pisahkan data referensi eksternal, konten editorial, dan data personal lokal.
4. Implementasikan bertahap dengan pengujian dan pembaruan dokumentasi.
5. Jangan mengubah keputusan produk tanpa alasan teknis yang dicatat dan disetujui.

---
**Versi dokumentasi:** 1.2.0 · **Tanggal:** 19 Desember 2026 · **Status:** Pedoman rancangan, bukan bukti implementasi.


## 8. Aset referensi UI yang disertakan

- `references/ui/01-home-mobile.png`
- `references/ui/02-quran-reader-mobile.png`
- `references/ui/03-learning-mobile.png`
- `references/ui/04-dakwah-mobile.webp`
- `references/ui/05-worship-mobile.webp`
- `references/ui/06-tasbih-mobile.webp`
- `references/ui/07-admin-dashboard-desktop.png`
- `references/ui/00-reference-overview.jpg`

Aset ini berasal dari product owner dan menjadi referensi visual, bukan data produksi.

**Versi dokumentasi:** 1.2.0 · **Tanggal:** 19 Desember 2026 · **Status:** Pedoman rancangan; implementasi aplikasi belum diverifikasi.
