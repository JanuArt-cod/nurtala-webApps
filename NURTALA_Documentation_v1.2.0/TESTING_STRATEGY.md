# Testing Strategy

## 1. Tujuan

Memastikan lima pilar berjalan, integritas teks/sumber terjaga, penyimpanan lokal benar, panel admin aman, dan PWA/offline sesuai batas hak data. Testing harus berangkat dari repository/toolchain aktual; jangan mengarang command.

## 2. Lapisan pengujian

### Unit tests

- Validasi nomor surat/ayat.
- Mapping DTO provider.
- Slug generation dan collision.
- Perhitungan target bacaan/khatam.
- Statistik aktivitas lokal.
- Permission policy.
- Sanitasi konten.
- Cache key/expiry logic.

### Integration tests

- Controller/service/provider adapter.
- CRUD artikel/hadis/kajian.
- Pivot kategori/tag dan source references.
- Audit logging.
- IndexedDB repository/migrations pada browser test environment.
- PWA cache allowlist.

### Contract tests

- Quran v2 list/detail/tafsir.
- Doa API list/detail.
- Prayer GET endpoints.
- Imsakiyah endpoints.
- Wrapper/status dan required fields.
- Unexpected/missing fields.

Fixture harus berasal dari response aktual yang disimpan dan ditinjau. Jangan mengganti fixture aktual dengan contoh statis dokumentasi.

### E2E tests

- Buka surat dari listing; navigasi Back; restore last-read.
- Bookmark save/remove.
- Mode switch mempertahankan posisi.
- Hide/show dan status hafalan.
- Set target dan lihat statistik.
- Pilih lokasi dan lihat jadwal.
- Browsing doa/kajian/artikel.
- Admin login, create draft, preview, publish, archive.
- Access denied bagi role tanpa permission.
- Offline app shell dan local progress.

## 3. Quran integrity suite

- 114 surah existence/unique sequence.
- Ayah count vs array count.
- Sequential ayah numbers.
- Non-empty Arabic text.
- Preserve Unicode code points and diacritics.
- Translation/tafsir separate mapping.
- Audio URL/qari mapping verified.
- MSI mapping hanya diuji jika dataset approved tersedia.

Snapshot visual saja tidak cukup untuk memverifikasi isi teks.

## 4. Security suite

- Unauthenticated access ke admin routes.
- User tanpa permission mencoba write action.
- CSRF dan stored/reflected XSS pada title/body.
- SQL injection pada search/filter.
- IDOR pada content IDs.
- Upload executable/polyglot/oversized file.
- Session invalidation/logout dan brute force throttling.
- Pastikan private response tidak masuk public service worker cache.

## 5. PWA dan browser matrix

Pilih browser/perangkat berdasarkan sasaran dan audit. Minimal uji mobile viewport, desktop viewport, reload/navigation history, offline first visit vs repeat visit, service worker upgrade, IndexedDB quota/migration, browser storage cleared, RTL/harakat, keyboard navigation dan screen reader basics.

## 6. Accessibility testing

Semantic headings/landmarks; accessible names; visible focus; keyboard-only navigation; contrast; reduced motion; modal focus trap/restore; RTL/zoom/responsive text.

## 7. Performance testing

Initial load dan bundle; Core Web Vitals; daftar surat dan long-surah scrolling; pencarian pada corpus approved; provider timeout/cache behavior; image/font loading.

## 8. Release gates

Jangan rilis jika terdapat kesalahan integritas Al-Qur'an kritis, hak data belum jelas untuk cache/offline yang aktif, bypass otorisasi admin, private response terekspos, pilar inti rusak, atau destructive migration tanpa restore/rollback teruji. Pengecualian harus mendapat persetujuan tertulis dan rencana review.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 9. UI visual, responsive dan motion testing (v1.2.0)

### 9.1 Visual regression

Ambil screenshot tiap halaman utama dan bandingkan dengan aset `references/ui/`:
- Home mobile
- Quran Reader mobile
- Belajar mobile
- Dakwah mobile
- Ibadah mobile
- Tasbih mobile
- Admin Dashboard desktop

Review hierarki, komposisi, warna, spacing, card shape, ikon, bottom navigation/sidebar, banner, dan status aktif. Data contoh screenshot tidak boleh dianggap data produksi.

### 9.2 Viewport overflow matrix

Uji viewport width `320, 344, 360, 375, 390, 393, 414, 430, 480, 768, 820, 1024, 1280, 1440, 1920 px`. Pada seluruh mobile width, pastikan `documentElement.scrollWidth <= documentElement.clientWidth + 1`. Audit nested element yang memiliki `scrollWidth > clientWidth` agar tidak ada horizontal child scroll. Uji juga landscape.

Halaman yang wajib diuji: Home, Quran Reader, Belajar, Dakwah, Ibadah, Tasbih, Admin Dashboard, form Admin, modal/drawer dan tab kategori.

### 9.3 Banner tests

- Admin dapat create/update/upload mobile/desktop images.
- Alt text wajib sebelum publish.
- Periode/status/order dijalankan benar.
- CTA divalidasi.
- Update banner tampil di Home setelah cache invalidation.
- Tidak ada active banner → fallback brand tampil dan admin alert.
- File invalid/oversized/unsafe ditolak.

### 9.4 Motion tests

- Route transition tidak merusak browser Back/Forward.
- Scroll reveal memiliki fallback konten visible.
- Banner cross-fade/manual controls/autoplay pause behavior diuji.
- `prefers-reduced-motion` meniadakan animasi yang tidak perlu.
- Tasbih count tetap tepat pada tap cepat.
- Audio player dan active-ayah scrolling tidak mengganggu bacaan.
- Motion tidak menyebabkan horizontal overflow atau visual layout shift.
- Uji perangkat low/mid-range serta browser utama yang didukung.
