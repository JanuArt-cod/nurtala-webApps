# Feature Catalogue dan Prioritas

## Kode prioritas

- **MVP-MUST:** wajib berjalan untuk rilis MVP.
- **MVP-CONDITIONAL:** implementasikan setelah sumber/hak/data lolos verifikasi; bukan placeholder.
- **POST-MVP:** sengaja ditunda.

## 1. Al-Qur'an Digital

| Fitur | Prioritas | Definition of done |
|---|---|---|
| Daftar 114 surat | MVP-MUST | Nomor/nama/jumlah ayat tervalidasi; cari nama/nomor |
| Detail surat | MVP-MUST | URL stabil, daftar ayat, metadata |
| Teks Arab | MVP-MUST | RTL, tanpa perubahan isi, karakter/urutan tervalidasi |
| Terjemahan Indonesia | MVP-MUST* | Hak penggunaan dan atribusi diverifikasi |
| Tafsir | MVP-MUST* | Tersedia, sumber dan haknya diverifikasi |
| Audio murottal | MVP-MUST* | Streaming; qari-ID tervalidasi; tanpa auto-download |
| Pencarian surat | MVP-MUST | Berdasarkan metadata surat |
| Pencarian ayat | MVP-MUST* | Full-corpus hanya bila indeks/caching diizinkan |
| Bookmark | MVP-MUST | Simpan, daftar, hapus lokal |
| Terakhir dibaca | MVP-MUST | Simpan pasangan surat/ayat dan restore |
| Navigasi surat/juz/ayat | MVP-MUST | Validasi nomor dan state URL |
| Mode daftar ayat | MVP-MUST | Baseline pembaca |
| Mode halaman Mushaf MSI | MVP-CONDITIONAL | Mapping halaman/baris dan font MSI lulus validasi |
| Multi-mushaf | POST-MVP | Tidak masuk MVP |
| Multi-qari lanjutan | POST-MVP | Ditunda |
| Unduh audio offline | POST-MVP | Tidak aktif sebelum hak jelas |

`*` Ketersediaan endpoint tidak sama dengan hak simpan/redistribusi.

## 2. Pembelajaran Al-Qur'an

| Fitur | Prioritas | Definition of done |
|---|---|---|
| Hide/show ayat | MVP-MUST | Hide/show tanpa mengubah sumber teks |
| Pengulangan manual | MVP-MUST | Ayat dapat diulang manual |
| Status hafalan | MVP-MUST | Status ditambah/diubah/dihapus lokal |
| Target bacaan harian | MVP-MUST | Target/progres lokal terlihat |
| Target khatam | MVP-MUST | Target dan progres dihitung transparan |
| Statistik dasar | MVP-MUST | Berdasar event lokal, tidak mengklaim penilaian kompetensi |
| Analisis hafalan AI/suara | POST-MVP | Tidak ada penilaian tajwid pada MVP |

## 3. Ibadah Harian

| Fitur | Prioritas | Definition of done |
|---|---|---|
| Jadwal salat | MVP-MUST | Pilih wilayah, tanggal/sumber, freshness jelas |
| Imsak | MVP-MUST | Terpisah dari Subuh; arti dijelaskan |
| Doa harian | MVP-MUST | Daftar/detail; teks/arti sesuai izin; referensi |
| Zikir | MVP-MUST | Daftar bacaan dan sumber |
| Tasbih digital | MVP-MUST | Hitung/reset, dapat dipakai offline |
| Kalender Hijriah | MVP-MUST | Tanggal/metode/sumber dan penyesuaian jelas |
| Pengingat lanjutan | POST-MVP | Notifikasi terjadwal bukan MVP |

## 4. Dakwah Islam Digital

| Fitur | Prioritas | Definition of done |
|---|---|---|
| Artikel | MVP-MUST | Listing/detail, slug, status |
| Hadis | MVP-MUST | Sumber kitab/nomor/derajat bila tersedia; review editor |
| Kajian | MVP-MUST | Judul, waktu, penyelenggara, lokasi/tautan, status |
| Edukasi Islam | MVP-MUST | Dikelola dan dikategorikan |
| Kategori/tag | MVP-MUST | Filter publik dan CRUD admin |
| Pencarian konten | MVP-MUST | Cari konten publik sesuai kemampuan implementasi |
| Berbagi konten | MVP-SHOULD | Web Share atau salin URL |
| Komunitas/komentar | POST-MVP | Membutuhkan moderasi dan privasi |
| Live streaming | POST-MVP | Memerlukan provider/infrastruktur terpisah |

## 5. Panel Admin

| Fitur | Prioritas | Definition of done |
|---|---|---|
| Login admin | MVP-MUST | Autentikasi/session aman |
| Dashboard | MVP-MUST | Ringkasan status konten |
| CRUD artikel/hadis/kajian | MVP-MUST | Validasi, referensi, status, slug |
| Kategori dan tag | MVP-MUST | Unique slug dan relasi konsisten |
| Manajemen referensi | MVP-MUST | Sumber terhubung ke konten |
| Pengaturan | MVP-MUST | Setting terkontrol dan audit |
| Pengguna/role/permission | MVP-MUST | Enforcement server-side |
| Audit log | MVP-MUST | Append-only secara aplikasi; akses terbatas |

## 6. PWA

| Fitur | Prioritas | Definition of done |
|---|---|---|
| Manifest/install | MVP-MUST | Browser memenuhi kriteria installability |
| App shell offline | MVP-MUST | UI dasar tersedia setelah first load |
| IndexedDB | MVP-MUST | Progress/bookmark persisten lokal |
| Cache Storage | MVP-MUST | Hanya aset/API yang diizinkan; TTL/version jelas |
| Status online/offline | MVP-MUST | Indikator dan refresh |
| Offline Quran | MVP-CONDITIONAL | Cache konten hanya setelah hak dikonfirmasi |
| Offline audio | POST-MVP | Tidak tersedia pada MVP |

## 7. Pasca-MVP resmi

Akun pengguna publik; sinkronisasi multi-device; multi-mushaf; multi-qari lanjutan; unduhan audio offline penuh; analisis hafalan AI/pengenalan suara; komunitas dan komentar; live streaming kajian; pengingat lanjutan; personalisasi lanjutan.

## 8. Definisi selesai

Fitur selesai setelah UI tersedia, validasi/error state dibuat, aksesibilitas minimum diperiksa, persistence benar, test relevan lulus, tidak ada placeholder, dan `PROGRESS.md` diperbarui dengan bukti. Fitur conditional tidak boleh aktif hanya karena endpoint merespons.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 7. Banner beranda dan kapabilitas UI (pembaruan v1.2.0)

### 7.1 Admin — Banner Beranda

| Fitur | Prioritas | Definition of done |
|---|---|---|
| Hero image banner Home | MVP-MUST | Home memiliki banner bergambar aktif; bukan hardcoded frontend |
| CRUD banner | MVP-MUST | Admin berwenang dapat membuat, mengedit, mengganti gambar, preview, publish, archive |
| Responsive asset | MVP-MUST | Gambar mobile dan desktop dapat disiapkan/diatur crop-nya |
| Urutan dan jadwal | MVP-MUST | Banner tampil sesuai sort order dan periode aktif |
| CTA banner | MVP-MUST | CTA internal/external divalidasi dan bekerja |
| Alt text dan audit | MVP-MUST | Alt text wajib; perubahan banner tercatat di audit log |
| Fallback hero | MVP-MUST | Jika tak ada banner aktif/data gagal, aset fallback brand tampil dan admin mendapat peringatan |

### 7.2 UI, responsive, dan motion

| Kapabilitas | Prioritas | Definition of done |
|---|---|---|
| Implementasi mengikuti 7 UI reference | MVP-MUST | Halaman dibandingkan visual dengan `references/ui/` |
| Layout mobile dan desktop | MVP-MUST | Kedua layout dirancang/diuji terpisah; tablet reflow |
| No horizontal overflow | MVP-MUST | Tidak ada page/nested horizontal scroll pada viewport yang ditetapkan |
| Page transition | MVP-MUST | Transisi route halus dan browser Back/Forward tetap normal |
| Scroll reveal | MVP-MUST | Section/card reveal halus; fallback konten langsung tampil |
| Micro-interactions | MVP-MUST | State button/card/tab/player/tasbih memiliki feedback |
| Reduced motion | MVP-MUST | Preferensi sistem dihormati |
