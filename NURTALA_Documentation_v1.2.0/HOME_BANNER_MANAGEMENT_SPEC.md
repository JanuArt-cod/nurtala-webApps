# HOME_BANNER_MANAGEMENT_SPEC.md — Banner Beranda Dinamis

**Versi:** 1.0.0 · **Paket:** NURTALA Documentation v1.2.0  
**Status:** Fitur wajib MVP sesuai instruksi product owner.

## 1. Tujuan dan keputusan produk

Hero banner bergambar adalah elemen wajib pada bagian atas halaman Beranda NURTALA. Banner harus dapat diubah dari Panel Admin tanpa perubahan source code atau deployment frontend. Desain visual mengikuti `references/ui/01-home-mobile.png`.

Banner dapat berisi gambar/ilustrasi, label kecil, headline, subheadline opsional, CTA, dan indikator slide. Desain referensi memperlihatkan beberapa dot, sehingga sistem harus mendukung lebih dari satu slide. Jika hanya satu banner published, indikator/rotasi tidak perlu dipaksakan.

## 2. Perilaku publik

- Home selalu berusaha menampilkan setidaknya satu hero image banner.
- Data banner dibaca dari konten published yang aktif pada tanggal/waktu saat ini.
- Jika ada beberapa banner aktif, urutkan sesuai `sort_order` dan tampilkan dalam carousel.
- Perpindahan slide menggunakan cross-fade, bukan pergeseran layout horizontal. Navigasi menggunakan dot/button accessible; drag horizontal tidak diwajibkan.
- Jika data banner gagal dimuat, tampilkan aset fallback brand lokal yang telah disetujui dan catat error; jangan membuat kotak kosong.
- Fallback tidak menggantikan pengelolaan banner dinamis dan harus dapat diganti saat banner admin tersedia.
- Jangan menampilkan draft, scheduled yang belum aktif, atau archived.

## 3. Konten/field banner

Skema konseptual `home_banners`:

| Field | Tipe konseptual | Aturan |
|---|---|---|
| `id` | PK | Identitas internal |
| `label` | varchar nullable | Kicker/label kecil, misalnya kategori campaign |
| `title` | varchar | Headline, wajib |
| `subtitle` | text nullable | Deskripsi singkat |
| `image_desktop_path` | varchar nullable | Varian gambar desktop bila berbeda |
| `image_mobile_path` | varchar | Gambar mobile wajib untuk publish; dapat memakai gambar default jika strategi responsive asset disetujui |
| `image_alt` | varchar | Alt text wajib saat publish |
| `cta_label` | varchar nullable | Label CTA |
| `cta_type` | enum konseptual | `none`, `internal`, `external` |
| `cta_target` | varchar nullable | Route internal atau URL eksternal yang divalidasi |
| `sort_order` | integer | Urutan tampilan |
| `status` | enum konseptual | `draft`, `scheduled`, `published`, `archived` |
| `starts_at` | datetime nullable | Awal penayangan dengan zona waktu yang jelas |
| `ends_at` | datetime nullable | Akhir penayangan; harus setelah starts_at |
| `created_by` | FK users | Pembuat |
| `updated_by` | FK users | Pengubah terakhir |
| `created_at`, `updated_at` | timestamps | Audit waktu |

Nama field di atas adalah rancangan konseptual. Sesuaikan dengan konvensi migration/model yang ditemukan saat audit repository. Jangan membuat migration duplikat bila sudah ada entitas media/banner sepadan.

## 4. Responsive image dan crop

- Admin dapat mengunggah aset mobile dan, bila diperlukan, aset desktop terpisah.
- Jika hanya satu gambar digunakan, frontend memakai `picture/srcset` atau mekanisme responsive media yang sesuai.
- Sediakan preview crop mobile dan desktop sebelum publish.
- Gambar menggunakan `object-fit: cover` dengan focal point/object position yang dapat diatur atau setidaknya preview-crop yang jelas.
- Gunakan format raster yang diizinkan (misalnya WebP, JPEG, PNG); SVG upload tidak diterima secara default kecuali pipeline sanitasi terbukti aman.
- Validasi MIME dari konten file, ukuran, dimensi, nama file acak, dan lokasi storage non-executable.
- Batas ukuran maksimum dan dimensi ditetapkan setelah audit hosting; tampilkan nilai batas pada UI admin.
- Hindari gambar yang teks pentingnya terpotong; headline/CTA HTML sebaiknya berada pada lapisan konten jika layout referensi mengharuskannya.

## 5. Pengelolaan di Panel Admin

Tempatkan modul pada `Pengaturan Sistem → Tampilan Beranda → Banner Beranda` agar pola navigasi utama mengikuti referensi Admin Dashboard.

Admin yang berwenang dapat:

1. Melihat daftar banner, thumbnail, status, periode dan urutan.
2. Membuat banner baru.
3. Mengunggah/mengganti gambar mobile dan desktop.
4. Mengubah label, judul, subtitle, CTA, alt text dan focal point.
5. Menentukan tujuan CTA (route internal atau URL HTTPS yang tervalidasi).
6. Mengatur urutan slide.
7. Menyimpan draft, preview, menjadwalkan, publish, unpublish/archive.
8. Melihat kapan dan oleh siapa banner diubah.

Kontrol wajib:
- Validasi server-side.
- Preview responsif.
- Konfirmasi sebelum archive/delete.
- Audit log untuk create/update/publish/archive dan perubahan urutan.
- Permission server-side terpisah atau terkelompok di bawah pengaturan tampilan, misalnya `home_banners.view/create/update/publish/archive`.
- Tidak menghapus gambar yang masih direferensikan banner aktif atau riwayat yang dibutuhkan.

## 6. Aturan publikasi dan jaminan ketersediaan

- Hanya banner dengan status published dan periode aktif yang dapat tampil.
- Validasi mencegah publish jika gambar wajib, alt text, title, atau CTA invalid.
- Sistem harus menjaga setidaknya satu banner aktif/fallback yang layak tayang pada produksi. Admin tidak boleh menghapus/nonaktifkan satu-satunya banner aktif tanpa memilih pengganti atau menyetujui fallback.
- Jika semua banner habis masa tayang, sistem menggunakan fallback brand yang disetujui dan memberi notifikasi pada dashboard admin.
- Perubahan banner harus terlihat pada Home setelah cache invalidation/refresh yang terkontrol. Cache gambar memakai versioned URL atau strategi invalidasi yang aman.

## 7. Isi agama, sumber dan hak penggunaan

- Jangan memuat teks ayat, hadis, doa atau klaim keagamaan ke banner kecuali teks/sumber sudah diverifikasi dan hak tampil/atribusi jelas.
- Gambar/ilustrasi harus dibuat sendiri atau mempunyai izin/lisensi untuk penggunaan aplikasi.
- Alt text menjelaskan gambar secara faktual dan tidak mengandung keyword stuffing.
- CTA external hanya menerima URL yang valid dan skema aman; tolak `javascript:`, `data:` dan skema yang tidak diizinkan.
- Jangan menampilkan logo instansi atau klaim afiliasi/dukungan resmi tanpa izin.

## 8. Animasi banner

Lihat `MOTION_DESIGN_SPEC.md`. Banner carousel memakai cross-fade dengan durasi awal 450–650 ms. Autoplay hanya boleh digunakan dengan jeda 6–8 detik, pause saat hover/focus/hidden tab, kontrol manual, serta perilaku reduced motion. Tidak ada horizontal track yang meluaskan viewport.

## 9. Acceptance criteria

- Hero image banner selalu terlihat pada Home dalam keadaan normal.
- Admin dapat mengganti image/title/subtitle/CTA tanpa mengubah source code.
- Banner desktop/mobile dapat memakai media berbeda.
- Hanya status dan periode yang valid tampil.
- Urutan slide sesuai sort order.
- Jika API/banner data gagal, fallback brand tampil dan admin mendapat sinyal.
- Tidak ada horizontal scroll pada carousel di smartphone.
- Gambar memiliki alt text dan memiliki hak penggunaan yang jelas.
- Publish/update/archive tercatat dalam audit log.
- UI admin mengikuti gaya dashboard referensi.

---
**Versi:** 1.0.0 · **Paket:** NURTALA Documentation v1.2.0.
