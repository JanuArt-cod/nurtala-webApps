# UI/UX Specification — NURTALA

**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026  
**Status:** Acuan desain wajib berdasarkan referensi visual yang disetujui product owner; bukan bukti implementasi.

## 1. Tujuan dan dokumen terkait

UI/UX NURTALA mengikuti gambar yang terdapat di `references/ui/`. Gunakan:
- `UI_REFERENCE_SPEC.md` untuk detail setiap gambar dan komposisi halaman.
- `RESPONSIVE_LAYOUT_SPEC.md` untuk desktop/tablet/mobile dan kontrak tanpa horizontal scroll.
- `MOTION_DESIGN_SPEC.md` untuk animasi, transisi, dan reduced motion.
- `HOME_BANNER_MANAGEMENT_SPEC.md` untuk banner Home yang wajib dinamis dan dikelola admin.
- `BRAND_GUIDELINES.md` untuk identitas visual dan voice.

Gambar adalah sumber kebenaran visual. Jangan mengganti karakter visual dengan design system generik.

## 2. Konsep visual utama

**Modern Islamic Lifestyle** — aplikasi Islami modern dengan nuansa emerald/teal yang kuat, warm white untuk permukaan konten, gold sebagai aksen, ikon kategori berwarna, kartu rounded, shadow lembut, dan elemen Islam yang elegan.

Palet awal:

| Token | HEX | Kegunaan |
|---|---|---|
| `brand.deep_emerald` | `#075B48` | Header, sidebar, hero dan aksi utama |
| `brand.teal` | `#087E78` | Aksen permukaan/gradien dan highlight |
| `brand.dark` | `#142E2A` | Tasbih dan panel gelap |
| `brand.warm_white` | `#F8F8F3` | Latar halaman |
| `brand.gold` | `#D6AD55` | Aksen CTA/angka/indikator |
| `text.primary` | `#25312B` | Teks utama |
| `surface.white` | `#FFFFFF` | Kartu dan list |
| `surface.sage` | `#E7EFE9` | State/area sekunder |

Nilai warna adalah design tokens rekomendasi berdasarkan referensi visual. Validasi kontras WCAG dan seluruh state sebelum dianggap final. Gold tidak digunakan sebagai teks kecil di latar terang jika kontras tidak memadai.

## 3. Tipografi dan arah teks

- UI Latin memakai sans-serif modern yang terbaca; Plus Jakarta Sans/Inter dapat diuji sebagai kandidat.
- Teks Al-Qur'an memakai font khusus dengan sumber, lisensi, glyph, harakat, tanda waqaf, dan kesesuaian MSI tervalidasi.
- Teks Arab memakai `dir="rtl"`, alignment kanan, line-height cukup, dan tidak dipotong.
- RTL diterapkan ke konten Arab, bukan seluruh UI.
- Terjemahan tampil di bawah teks Arab dengan label sumber/bahasa bila relevan.

## 4. Arsitektur layout

### 4.1 Public interface

- Mobile 320–767 px: satu kolom, top header kontekstual, bottom navigation empat item sesuai referensi (Beranda, Al-Qur'an, Ibadah, Belajar). Dakwah dapat dijangkau dari Home/Jelajahi dan header desktop.
- Tablet 768–1023 px: grid 2 kolom bila sesuai; nav beradaptasi.
- Desktop ≥1024 px: header/top navigation publik dan konten max-width dengan grid multi-kolom. Jangan memakai sidebar admin untuk publik.
- Tasbih adalah mode fokus full-screen dan tidak memakai bottom nav publik.

### 4.2 Admin interface

- Desktop: sidebar hijau, identitas admin, header ringkasan, search dan Tambah Konten, empat KPI, tabel Moderasi & Publikasi, panel Integritas Sistem. Lihat gambar admin.
- Tablet: sidebar compact/drawer dan grid yang menyesuaikan.
- Mobile: sidebar drawer; KPI 1–2 kolom; tabel berubah menjadi card list, bukan horizontal-scrolling table.
- Modul Banner Beranda berada di Pengaturan Sistem → Tampilan Beranda → Banner Beranda.

## 5. Spesifikasi halaman publik

### 5.1 Home

Urutan mengikuti `01-home-mobile.png`: greeting/profile/notifikasi; hero banner gambar dinamis; grid enam pintasan 3×2 (dapat 2 kolom pada lebar sangat kecil); jadwal salat; progres Al-Qur'an; inspirasi/ilmu; bottom nav. Hero image wajib berasal dari `home_banners` published dan dapat diganti admin.

Home desktop mengadaptasi urutan dan komponen menjadi grid terukur; hero tetap elemen utama.

### 5.2 Al-Qur'an Digital

Ikuti `02-quran-reader-mobile.png`: header surat dan navigasi; kartu identitas surat emerald; kartu ayat putih; nomor ayat; status play/bookmark; teks Arab besar; terjemahan; mini player sticky bawah dengan qari dan kontrol. Jaga area ayat bersih, tidak ada dekorasi bergerak di belakang teks, dan kontrol tidak menimpa bacaan.

Mode daftar ayat adalah baseline. Mode halaman MSI hanya aktif setelah data mapping dan font lolos validasi. Posisi ayat dipertahankan saat pindah mode.

### 5.3 Belajar Al-Qur'an

Ikuti `03-learning-mobile.png`: header/pilar edukasi hijau; streak jika ada data nyata; kartu level/progres dengan bar emas; permukaan warm white; kartu lanjutkan materi; kurikulum terstruktur dengan ikon kategori dan status; bottom nav. Jangan menampilkan streak/progres palsu.

### 5.4 Dakwah Digital

Ikuti `04-dakwah-mobile.webp`: header hijau; hero editorial gambar dengan overlay label/judul/pemateri/durasi; tab Semua/Kajian/Artikel/Hadis; kartu hadis pilihan dengan sumber; daftar materi/kajian terbaru. Gambar dan kutipan harus memiliki hak/sumber yang jelas.

### 5.5 Ibadah Harian

Ikuti `05-worship-mobile.webp`: header hijau dan lokasi; kartu waktu salat berikutnya; panel list waktu salat dan imsak; kartu doa dengan Arab/arti/referensi; CTA Tasbih & Zikir; bottom nav. Waktu/lokasi/tanggal berasal dari data dinamis, tidak hardcoded.

### 5.6 Tasbih Digital

Ikuti `06-tasbih-mobile.webp`: full-screen dark green; header kembali/pilihan zikir; putaran/target; zikir Arab, transliterasi/arti; timer; angka gold besar; tombol hitung lingkaran; aksi Ulangi/Simpan/Getar. Haptic optional dan hitungan tersimpan lokal.

## 6. Admin dashboard dan modul konten

Ikuti `07-admin-dashboard-desktop.png`: sidebar hijau, konten utama warm white, top header, search/add content, KPI cards, tabel moderasi, panel integritas. Isi dashboard diambil dari agregasi data nyata; angka referensi adalah placeholder.

Integritas sistem hanya menampilkan pernyataan yang bisa dibuktikan. Jangan menyalin klaim “terverifikasi 100%” atau afiliasi lembaga tanpa bukti dan izin.

CRUD konten memiliki form validasi, preview, status draft/published/archived, sumber/referensi, confirmation dan audit log. Banner beranda mempunyai modul administrasi tersendiri.

## 7. Komponen design system

Bangun komponen reusable untuk brand header, mobile bottom nav, desktop navigation, admin sidebar, hero banner, feature shortcut, prayer-time card, progress card, Quran verse card, audio player, learning path card, editorial hero, hadith card, dua card, tasbih counter, KPI card, moderation table/card, integrity panel, forms, tabs, dialogs, toast, loading skeleton, empty/error/offline states.

Setiap komponen mempunyai states normal, hover/focus, pressed, active, disabled, loading, error dan empty sesuai kebutuhan.

## 8. Motion dan animasi

NURTALA menggunakan scroll reveal, route transition, hero cross-fade, staggered cards, progress animation, audio transitions, tasbih button feedback, nav active-state animation, dashboard KPI count-up (data nyata saja), dan toast/dialog transitions. Detail durasi/timing/aturan ada di `MOTION_DESIGN_SPEC.md`.

Animasi harus memakai transform/opacity jika memungkinkan, tidak memblokir input, tidak mengganggu teks Qur'an, tidak menyebabkan layout shift, dan menghormati `prefers-reduced-motion`.

## 9. Responsivitas dan larangan horizontal scroll

Tidak boleh ada horizontal page scroll maupun nested horizontal scroll pada UI mobile. Semua konten harus reflow dalam lebar viewport dari 320 px ke atas. Tabel menjadi card list, tabs wrap/ubah select, teks panjang membungkus, gambar responsif, dan tidak ada elemen fixed yang keluar layar. Browser pinch-zoom tetap aktif; jangan menggunakan `user-scalable=no`.

Ikuti seluruh viewport dan acceptance criteria di `RESPONSIVE_LAYOUT_SPEC.md`.

## 10. Loading/error/offline states

- Loading: skeleton yang proporsional dan tidak menyebabkan CLS.
- Empty: pesan jelas dan CTA relevan.
- Error: pesan manusiawi, retry bila tepat.
- Offline: jelaskan apa yang masih tersedia; jangan klaim semua konten offline.
- Stale: tampilkan waktu data/cached state bila diperbolehkan.
- Saved: konfirmasi hanya setelah operasi lokal/server berhasil.
- Permission denied: tampilkan state aman tanpa bocorkan data privat.

## 11. Aksesibilitas

Semua tombol memiliki accessible name; target sentuh cukup; fokus keyboard terlihat; kontras diuji; modal mengelola fokus; reduced motion dihormati; browser zoom tidak dibatasi; status tidak hanya dibedakan berdasarkan warna; teks Arab tidak terpotong.

## 12. Acceptance criteria

- Ketujuh gambar referensi disimpan dalam paket dan dipakai untuk visual review.
- Struktur komposisi tiap halaman sesuai `UI_REFERENCE_SPEC.md`.
- Desktop dan mobile memiliki layout yang dirancang terpisah.
- Tidak ada horizontal overflow pada seluruh viewport yang ditetapkan.
- Home selalu punya hero image yang dikelola admin.
- Animasi utama hadir dan dapat dikurangi sesuai preferensi sistem.
- Data religius dan data contoh screenshot tidak dianggap konten produksi.
- Screenshot regression dibandingkan dengan referensi sebelum fitur UI dinyatakan VERIFIED.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.
