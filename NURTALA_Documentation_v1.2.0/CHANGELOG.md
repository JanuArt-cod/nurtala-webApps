# Changelog Dokumentasi

Semua perubahan penting pada paket dokumentasi dicatat di sini. Tanggal menggunakan format ISO 8601.

## [1.2.0] — 2026-12-19

### Changed
- UI/UX NURTALA diperbarui untuk mengikuti tujuh gambar referensi yang dilampirkan product owner.
- Arah visual diperbarui menjadi **Modern Islamic Lifestyle** dengan dominasi emerald/teal, warm white, dan aksen gold.
- Brand Guidelines, UI/UX, PRD, Features, Product Documentation, Architecture, ERD, Decisions, Roadmap, Progress, Gemini Guide, SKILL, Security, SEO, PWA, Glossary, Testing dan Release Checklist diselaraskan.
- Persyaratan layout desktop/mobile dipisahkan secara eksplisit; horizontal overflow pada mobile dilarang.
- Home wajib memiliki hero image banner dinamis yang dapat dikelola admin.
- Motion design mencakup scroll reveal, route transitions, hero cross-fade dan micro-interactions dengan reduced-motion/performance guard.

### Added
- `UI_REFERENCE_SPEC.md`.
- `RESPONSIVE_LAYOUT_SPEC.md`.
- `MOTION_DESIGN_SPEC.md`.
- `HOME_BANNER_MANAGEMENT_SPEC.md`.
- `references/ui/` berisi tujuh gambar asli dari product owner dan satu contact sheet.
- Rancangan ERD `home_banners` dan alur admin banner.

### Important status
- Dokumentasi dan aset referensi telah diperbarui; implementasi UI, banner admin, animasi, dan responsive behavior belum diverifikasi pada source code.
- Angka, lokasi, tanggal, jadwal, nama, kutipan, dan klaim pada gambar adalah placeholder desain sampai divalidasi.

## [1.1.0] — 2026-12-19

### Changed
- Nama brand produk ditetapkan menjadi **NURTALA**; “Al-Qur'an Digital & Dakwah” dipertahankan sebagai nama deskriptif proyek.
- README, Product Documentation, PRD, UI/UX, Decision Log, Gemini Guide, Glossary, SEO, External References, Release Checklist, dan Progress diperbarui agar konsisten dengan identitas NURTALA.
- `SKILL.md` dimasukkan ke dalam paket dokumentasi.

### Added
- `BRAND_GUIDELINES.md` berisi positioning, brand promise, karakter, voice, konsep logo, palet warna, panduan penerapan, dan checklist.

### Pending
- Tagline “Cahaya Ilmu, Teman Ibadah.”, palet warna, dan konsep logo masih PROPOSED.
- Pemeriksaan merek dagang PDKI, domain, dan akun sosial belum diselesaikan.
- Tidak ada implementasi UI atau aset logo final yang dinyatakan selesai.

## [1.0.0] — 2026-12-19

### Added
- Dokumentasi proyek dan gambaran produk.
- PRD dengan persona, user needs, scope, requirements, business rules, acceptance criteria, risiko, asumsi dan pending decisions.
- Katalog fitur dan pemisahan MVP/pasca-MVP.
- Alur pengguna publik dan admin.
- Arsitektur Laravel/Vue/Inertia/MySQL/PWA.
- ERD server dan struktur IndexedDB, termasuk pemisahan identitas ayat dan edisi mushaf.
- Spesifikasi data source dan API EQuran.id.
- Validasi integritas data Al-Qur'an dan kondisi aktivasi Mushaf MSI.
- Spesifikasi offline/PWA, UI/UX, SEO, security, roadmap, decisions, progress, Gemini Guide, glossary dan release checklist.
- Strategi testing dan tata kelola konten editorial.

### Verified from external documentation
- Endpoint utama EQuran.id Quran v2 dan base URL.
- Kontrak response Quran v2 yang dideskripsikan.
- Endpoint Doa, Jadwal Salat dan Imsakiyah sebagai layanan terpisah.
- Ketentuan Terms yang terlihat tentang penggunaan wajar, rate limiting, larangan penjualan ulang data, dan perlindungan hak cipta materi tertentu.
- Peralihan endpoint jadwal salat ke GET dan jadwal penghentian POST.

### Pending
- Tidak ada implementasi aplikasi yang dinyatakan selesai oleh paket ini.
- Hak cache/retensi/redistribusi detail, qari ID, payload live, dataset MSI/font, pencarian full-corpus, dan sumber kalender Hijriah memerlukan verifikasi lebih lanjut.

---
**Versi dokumentasi:** 1.1.0 · **Tanggal:** 19 Desember 2026.

---
**Versi dokumentasi:** 1.2.0 · **Tanggal:** 19 Desember 2026.
