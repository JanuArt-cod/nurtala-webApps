# Project Progress

## 1. Status saat paket dokumentasi dibuat

**Dokumentasi:** paket v1.0 telah diperbarui menjadi v1.1.0; brand NURTALA didokumentasikan.  
**Implementasi aplikasi:** belum diaudit pada sesi penyusunan paket ini.  
**Status fitur:** tidak ada fitur aplikasi yang ditandai selesai/verified hanya berdasarkan dokumen ini.

> Jangan mengubah status menjadi VERIFIED tanpa bukti berupa commit/build/test atau inspeksi langsung.

## 2. Checklist dokumentasi

- [x] Identitas dan visi didokumentasikan.
- [x] Lima pilar resmi dijabarkan.
- [x] Scope MVP dan pasca-MVP dipisahkan.
- [x] Keputusan final dicatat.
- [x] Pending decisions dicatat.
- [x] API EQuran.id yang terdokumentasi diperiksa dan ditulis dengan batas verifikasi.
- [x] Hak penggunaan dan atribusi ditandai sebagai risiko/pending.
- [x] Arsitektur, ERD, PWA, UI/UX, SEO dan security ditulis.
- [x] Acceptance criteria dan release checklist ditulis.
- [x] Panduan Gemini/Codex disediakan.

## 3. Checklist implementasi (belum diverifikasi)

### Audit repository
- [ ] Audit struktur repository dan branch.
- [ ] Catat versi PHP/Laravel/Node/Vue/Inertia/MySQL dari environment.
- [ ] Jalankan test/build existing.
- [ ] Catat route, migration, tabel, auth, asset dan PWA existing.
- [ ] Tandai fitur existing yang tidak boleh rusak.

### Data & provider
- [ ] Uji endpoint Quran v2 dan simpan fixture aktual.
- [ ] Uji endpoint doa dan simpan fixture aktual.
- [ ] Uji jadwal salat GET.
- [ ] Uji imsakiyah Ramadhan.
- [ ] Verifikasi legal/cache/audio/offline/attribution.
- [ ] Tetapkan sumber pencarian seluruh ayat.
- [ ] Tetapkan metode kalender Hijriah.
- [ ] Verifikasi sumber MSI dan font.

### Lima pilar
- [ ] Al-Qur'an Digital lulus acceptance test.
- [ ] Pembelajaran Al-Qur'an lulus acceptance test.
- [ ] Ibadah Harian lulus acceptance test.
- [ ] Dakwah Digital lulus acceptance test.
- [ ] Panel Admin lulus acceptance test.

### PWA, keamanan dan rilis
- [ ] PWA installable.
- [ ] App shell offline.
- [ ] IndexedDB persistence/migration diuji.
- [ ] Cache allowlist diperiksa.
- [ ] SEO dan browser history diuji.
- [ ] RBAC, audit, backup/restore diuji.
- [ ] Release checklist ditandatangani.

## 4. Template catatan progres

Untuk setiap pekerjaan, catat tanggal, fase/task ID, file dibuat/diubah, keputusan, test command/hasil, bukti, risiko/blocker, dan status NOT STARTED / IN PROGRESS / VERIFIED.

## 5. Template perubahan teknis

```text
Tanggal:
Task/Issue:
Tujuan:
File berubah:
Migration:
Test dijalankan:
Hasil test:
Dampak/risiko:
Dokumentasi diperbarui:
Status:
```

---
**Versi:** 1.0 · **Tanggal:** 19 Desember 2026 · **Status implementasi:** Belum diaudit.


## 6. Checklist brand (belum seluruhnya final)

- [x] Nama brand NURTALA dipilih product owner.
- [x] Brand guidelines awal dibuat.
- [ ] Tagline disetujui final.
- [ ] Palet warna diuji pada prototype dan dinyatakan final.
- [ ] Konsep logo dikembangkan menjadi aset final.
- [ ] Font UI dan font Mushaf diperiksa lisensinya.
- [ ] Penelusuran merek NURTALA di PDKI diselesaikan dan dicatat.
- [ ] Domain dan akun media sosial diperiksa serta diputuskan.


## 7. Pembaruan dokumentasi UI v1.2.0

- [x] Tujuh gambar UI dari product owner diarsipkan pada `references/ui/`.
- [x] Spesifikasi acuan per layar dibuat (`UI_REFERENCE_SPEC.md`).
- [x] Spesifikasi layout desktop/tablet/mobile dan kontrak tanpa horizontal overflow dibuat (`RESPONSIVE_LAYOUT_SPEC.md`).
- [x] Spesifikasi motion/animasi dan reduced motion dibuat (`MOTION_DESIGN_SPEC.md`).
- [x] Spesifikasi banner Home yang dikelola admin dibuat (`HOME_BANNER_MANAGEMENT_SPEC.md`).
- [x] UI_UX_SPEC, PRD, Architecture, ERD, Roadmap, Security, Testing, Release dan panduan AI diperbarui.

## 8. Status implementasi UI (belum diverifikasi)

- [ ] Implementasi visual Home telah dibandingkan dengan referensi.
- [ ] Banner Home telah dinamis dari Admin.
- [ ] Quran Reader telah dibandingkan dengan referensi.
- [ ] Belajar, Dakwah, Ibadah, dan Tasbih telah dibandingkan dengan referensi.
- [ ] Admin Dashboard telah dibandingkan dengan referensi desktop.
- [ ] Layout desktop dan mobile telah diimplementasikan dan diuji.
- [ ] Tidak ada horizontal overflow di semua viewport wajib.
- [ ] Route transitions dan scroll reveal telah berjalan.
- [ ] Reduced motion telah diuji.
- [ ] Visual regression screenshot telah disimpan.

**Penting:** dokumen dan referensi visual telah diperbarui; tidak ada implementasi aplikasi yang dinyatakan selesai atau VERIFIED dalam paket ini. Source code tetap harus diaudit.
