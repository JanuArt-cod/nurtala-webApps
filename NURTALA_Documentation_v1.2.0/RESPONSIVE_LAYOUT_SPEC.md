# RESPONSIVE_LAYOUT_SPEC.md — Layout Desktop, Tablet, dan Mobile

**Versi:** 1.0.0 · **Paket:** NURTALA Documentation v1.2.0  
**Status:** Persyaratan wajib berdasarkan instruksi product owner.

## 1. Tujuan

NURTALA memiliki layout mobile dan desktop yang dirancang secara responsif. Setiap halaman harus tetap nyaman, lengkap, dan mudah digunakan pada ukuran layar berbeda. Tampilan mobile bukan desktop yang diperkecil; layout desktop bukan mobile yang dibentangkan.

## 2. Breakpoint kerja

Breakpoint berikut adalah titik awal design system dan dapat disesuaikan setelah uji browser, tetapi tidak boleh menghilangkan dukungan ukuran kecil.

| Kategori | Rentang CSS viewport | Layout utama |
|---|---:|---|
| Small mobile | 320–359 px | Satu kolom, padding rapat terukur, semua kontrol tetap terlihat |
| Mobile | 360–767 px | Satu kolom, header ringkas, bottom navigation publik |
| Tablet | 768–1023 px | Grid 2 kolom bila tepat; nav menyesuaikan ruang; admin sidebar menjadi drawer/rail |
| Desktop | 1024–1439 px | Layout desktop penuh, grid multi kolom, admin sidebar |
| Large desktop | ≥1440 px | Konten dibatasi max-width dan tidak melebar berlebihan |

Gunakan breakpoint yang konsisten. Jangan membuat media query per perangkat spesifik kecuali ada bug yang dapat direproduksi.

## 3. Aturan layout publik

### Mobile 320–767 px

- Satu kolom sebagai default.
- Header dan card menggunakan lebar kontainer, bukan fixed pixel width.
- Beranda mengikuti komposisi referensi: greeting/header → hero banner → grid 3×2 yang dapat turun menjadi 2×3 jika benar-benar diperlukan di lebar 320 → jadwal → progres → inspirasi → bottom navigation.
- Quran reader menggunakan kartu ayat satu kolom; teks Arab dapat membungkus pada batas alami tanpa overflow.
- Belajar menggunakan kartu progres/kurikulum satu kolom.
- Dakwah menggunakan hero editorial, tab kategori yang tetap muat; kategori dapat wrap atau diganti select pada lebar sangat kecil, bukan horizontal-scrolling tabs.
- Ibadah menggunakan daftar waktu vertikal dan kartu doa.
- Tasbih memakai layar penuh fokus dengan tombol besar yang tetap berada dalam viewport.
- Bottom navigation publik menggunakan safe area bawah (`env(safe-area-inset-bottom)`) dan tidak menutupi konten.

### Tablet 768–1023 px

- Gunakan grid dua kolom untuk section yang tidak mengurangi keterbacaan.
- Navigasi publik dapat berubah menjadi top navigation ringkas atau rail.
- Area Quran tetap dibatasi lebar bacaan; jangan memanjangkan baris ayat hingga tidak nyaman.
- Admin dapat memakai sidebar compact/drawer dan konten utama satu/dua kolom.

### Desktop ≥1024 px

- Public Home memakai header desktop dan grid multi-kolom dengan lebar maksimum terukur.
- Home hero banner dapat menggunakan media landscape; informasi jadwal/progres/konten berada di grid yang seimbang.
- Quran reader memakai lebar baca maksimum yang nyaman dan dapat menggunakan navigasi konteks di samping.
- Belajar, Ibadah dan Dakwah mengikuti komposisi kartu/section yang sama, tetapi memanfaatkan ruang layar.
- Tasbih tetap terpusat dan tidak melebar berlebihan.
- Admin mengikuti screenshot dashboard desktop: sidebar, topbar, KPI row, tabel moderasi, panel integritas.

## 4. Admin responsif

- Desktop: sidebar tetap/terstruktur sesuai referensi, area konten dengan header dan grid dashboard.
- Tablet: sidebar dapat dipadatkan menjadi rail atau drawer.
- Mobile: sidebar menjadi drawer yang terbuka melalui tombol menu; KPI menjadi grid 1–2 kolom; tabel berubah menjadi kartu bertumpuk/daftar field. **Jangan** memaksa pengguna menggeser tabel secara horizontal.
- Form admin harus satu kolom pada mobile dan dapat menjadi dua kolom di desktop bila urutan baca tetap jelas.
- Tombol aksi tidak boleh terpotong atau keluar viewport.

## 5. Kontrak tanpa horizontal scroll

**Persyaratan wajib:** pada semua viewport mobile yang didukung, pengguna tidak boleh dapat menggeser halaman atau konten ke kiri/kanan untuk melihat bagian UI yang tersembunyi. Scroll utama hanya vertikal.

Dilarang:
- Fixed width yang lebih besar dari viewport.
- `min-width` pada card/grid/table yang memaksa halaman melebar.
- Tabs/feature lists yang memerlukan horizontal scroll.
- Tabel admin yang memerlukan swipe samping pada mobile.
- Gambar, SVG, canvas, video, atau code block yang melebihi lebar kontainer.
- Elemen absolute/fixed yang keluar viewport.
- Banner carousel yang mengandalkan drag horizontal sebagai satu-satunya navigasi.
- Menutupi bug layout hanya dengan `overflow-x: hidden` tanpa memperbaiki penyebabnya.

Pola teknis yang disarankan setelah audit:

```css
*,
*::before,
*::after {
  box-sizing: border-box;
}

html,
body,
#app {
  width: 100%;
  max-width: 100%;
}

/* Gunakan clip sebagai lapisan perlindungan; tetap perbaiki sumber overflow. */
html,
body {
  overflow-x: clip;
  overscroll-behavior-x: none;
}

img,
video,
canvas,
svg {
  max-width: 100%;
}

.grid-child,
.flex-child,
.card,
.page-content {
  min-width: 0;
  max-width: 100%;
}
```

Snippet ini adalah pedoman konseptual. Audit CSS, browser support dan struktur DOM repository sebelum mengintegrasikan. Jangan menggunakan `overflow: hidden` pada area utama bila hal itu memotong konten penting/focus ring.

Gunakan `minmax(0, 1fr)`, `min-width: 0`, `max-width: 100%`, `flex-wrap`, `clamp()` dan wrapping teks yang tepat. Pastikan konten Arab, slug panjang, URL, nama artikel, tabel, dan label dapat ditangani tanpa membuat overflow.

### Zoom dan aksesibilitas

Larangan geser horizontal **bukan** larangan zoom browser. Jangan menetapkan `user-scalable=no` atau `maximum-scale=1`. Pengguna tetap boleh memperbesar tampilan untuk kebutuhan aksesibilitas. Setelah zoom, layout harus tetap dapat digunakan; page horizontal scroll tetap harus dicegah sejauh mungkin.

## 6. Aturan komponen khusus

- **Hero banner:** gunakan gambar responsif dan crop yang dikontrol; tidak boleh menentukan lebar lebih besar dari kontainer. Perpindahan slide menggunakan fade atau kontrol panah/dots, bukan drag horizontal wajib.
- **Grid pintasan:** 3 kolom pada ukuran cukup; 2 kolom ketika ruang tidak cukup. Jangan memaksa label turun secara tidak terbaca.
- **Tab kategori:** wrap, gunakan dropdown/select, atau letakkan dalam dua baris; tidak memakai horizontal scroll pada mobile.
- **Teks Arab:** gunakan area width 100%, direction RTL, text-align right; line break terjadi pada batas alami. Tidak boleh dipaksa menjadi satu baris.
- **Audio player:** tombol responsif, label qari dapat dipotong dengan ellipsis lokal bila perlu, tetapi informasi utama dan kontrol tetap terlihat.
- **Admin table:** reflow menjadi card list pada breakpoint mobile.
- **Modal/drawer:** max-height sesuai dynamic viewport (`dvh` bila didukung), scroll vertikal internal bila perlu, tanpa horizontal overflow.

## 7. Pengujian viewport wajib

Minimal lakukan pengujian pada lebar berikut (tinggi dapat bervariasi):

`320, 344, 360, 375, 390, 393, 414, 430, 480, 768, 820, 1024, 1280, 1440, 1920 px`.

Uji portrait dan landscape pada smartphone/tablet yang relevan. Test pada browser aktual setelah stack diaudit.

Pemeriksaan otomatis minimum:

```js
const result = await page.evaluate(() => ({
  viewportWidth: document.documentElement.clientWidth,
  documentWidth: document.documentElement.scrollWidth,
  bodyWidth: document.body.scrollWidth,
  hasHorizontalOverflow:
    document.documentElement.scrollWidth > document.documentElement.clientWidth + 1
}));
```

Nilai `hasHorizontalOverflow` harus `false` pada semua route/viewport mobile. Tambahkan DOM overflow audit untuk elemen anak; jangan hanya menguji `documentElement` karena overflow dapat tersembunyi di nested container.

## 8. Acceptance criteria

- Tidak ada horizontal page scroll pada lebar 320 px ke atas.
- Tidak ada komponen yang memaksa swipe horizontal.
- Semua label/tombol/teks penting tetap terlihat dan dapat diakses.
- Tidak ada elemen terpotong karena `overflow:hidden`.
- Browser zoom tetap aktif.
- Bottom navigation dan audio player tidak menimpa konten penting.
- Admin tabel berubah menjadi list/card pada mobile.
- Desktop memanfaatkan ruang layar tanpa membuat line length tidak nyaman.
- Semua tujuh layar referensi lulus visual review pada viewport representatif.

---
**Versi:** 1.0.0 · **Paket:** NURTALA Documentation v1.2.0.
