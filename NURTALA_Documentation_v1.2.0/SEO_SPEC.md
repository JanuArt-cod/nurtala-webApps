# SEO Specification

## 1. Tujuan

Memungkinkan halaman publik yang bermanfaat ditemukan dan dibagikan, tanpa mengindeks area admin, URL duplikat, atau konten yang belum siap.

## 2. Struktur URL

Pola konseptual:
- Beranda: `/`
- Daftar surat: `/quran`
- Detail surat: `/quran/surah/{slug}` (contoh `/quran/surah/yasin`)
- Belajar: `/belajar-al-quran`
- Ibadah: `/ibadah`
- Doa: `/ibadah/doa/{slug}` bila memakai slug internal
- Artikel: `/dakwah/artikel/{slug}`
- Hadis: `/dakwah/hadis/{slug}`
- Kajian: `/dakwah/kajian/{slug}`
- Admin: `/admin/...` dan tidak diindeks.

Selain URL surat, pola adalah rekomendasi dan dapat diselaraskan setelah audit repository. Slug harus stabil, unik, lowercase, dan tidak bergantung pada ID provider.

## 3. Metadata

Setiap halaman publik memiliki title unik, meta description yang tidak menyesatkan, canonical URL, Open Graph metadata bila aset sah tersedia, bahasa halaman, breadcrumb bila relevan, dan structured data hanya jika field benar serta sesuai pedoman mesin pencari.

## 4. Quran pages

- URL surat stabil dan dapat dibagikan.
- Metadata memakai nama/nomor tervalidasi.
- Jangan memasukkan teks Arab penuh ke metadata SEO secara otomatis.
- Hindari URL berbeda untuk query UI yang tidak mengubah konten utama tanpa canonical.
- Navigasi antar surat dapat dirayapi.
- Jika teks/terjemahan tidak diizinkan untuk cache atau rendering crawler, patuhi pembatasan; jangan menyalin full dataset untuk SEO.

## 5. Dakwah content

- Draft/archived tidak muncul pada sitemap.
- Hanya konten published dan layak publik dapat diindeks.
- Setiap detail memiliki canonical.
- Gunakan `noindex` untuk halaman search/filter tipis bila tidak bernilai indeks.
- Breadcrumb dan pagination konsisten.

## 6. Technical SEO

Sitemap XML memuat URL canonical layak indeks. robots.txt dapat mengecualikan area admin tetapi bukan pengganti autentikasi. Gunakan 404/410 sesuai status, 301 untuk perubahan slug permanen, dan cegah duplikasi akibat trailing slash/query/casing. Pastikan HTML awal cukup bermakna bagi crawler. Audit apakah SSR/prerender Inertia diperlukan dan memungkinkan pada hosting; jangan mengasumsikannya tersedia. Pantau performa halaman/font/gambar.

## 7. URL dan browser history

Navigasi surat mengubah URL sehingga deep-link berfungsi. Browser Back mengembalikan pengguna pada konteks sebelumnya. Query/hash untuk posisi ayat diputuskan konsisten; jangan menambah history entry untuk tiap perubahan scroll otomatis.

## 8. Privacy dan SEO

Jangan masukkan identifier personal lokal, bookmark, target atau aktivitas pribadi ke URL. Halaman publik tidak menampilkan data IndexedDB pengguna. Admin dan endpoint privat tidak boleh masuk sitemap atau cache publik.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 9. Metadata brand NURTALA

Gunakan nama brand **NURTALA** pada title template dan metadata situs. Rekomendasi default beranda: `NURTALA — Platform Digital Islami`. Halaman fitur tetap memakai judul deskriptif unik, misalnya `Al-Qur'an Digital — NURTALA`. Gunakan tagline hanya setelah disetujui dan ikuti `BRAND_GUIDELINES.md`. Jangan menambahkan kata kunci yang menyesatkan atau mengklaim afiliasi lembaga resmi. Aset Open Graph/logo harus merupakan aset final yang hak penggunaannya jelas.


## 10. SEO untuk banner beranda

- Hero image memiliki alt text deskriptif dan tidak keyword-stuffed.
- Open Graph/social preview dapat memakai gambar yang telah disetujui secara terpisah; jangan mengambil banner aktif secara tak stabil bila preview harus konsisten.
- CTA banner internal memakai URL canonical yang sudah ada; external link ditandai/ditangani sesuai kebijakan.
- Banner bukan alasan menambahkan klaim agama atau keyword yang tidak didukung.
