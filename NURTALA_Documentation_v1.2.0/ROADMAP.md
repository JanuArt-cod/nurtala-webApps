# Roadmap Pengembangan

Roadmap berorientasi gerbang kualitas. Urutan dapat disesuaikan setelah audit repository, tetapi keputusan final produk tidak berubah.

## Fase 0 — Audit dan fondasi

Audit branch, file, route, migration, tabel, dependency, konfigurasi, build, hosting, PWA/service worker; catat versi PHP/Laravel/Node/Vue/Inertia/package dari environment; jalankan test/build baseline; identifikasi fitur existing yang tidak boleh rusak. **Exit criteria:** audit report tersedia, baseline berjalan, tidak ada asumsi versi.

## Fase 1 — Data contract dan provider adapter

Uji endpoint Quran v2, doa, jadwal salat dan imsakiyah; simpan fixture aktual yang ditinjau; verifikasi Terms, atribusi dan hak display/cache/audio/offline; bangun adapter/schema validator; tetapkan strategi pencarian ayat yang legal. **Exit criteria:** kontrak teruji, error handling ada, keputusan lisensi terdokumentasi.

## Fase 2 — Pilar Al-Qur'an Digital

Bangun daftar/detail surat; pembaca daftar ayat; teks/terjemahan sesuai clearance; tafsir/audio sesuai clearance; navigasi, bookmark, last-read, URL unik; pencarian sesuai corpus approved. **Exit criteria:** validasi data lulus, posisi baca dipertahankan, browser Back normal.

## Fase 3 — Pembelajaran Al-Qur'an

IndexedDB schema/migrations; hide/show, pengulangan manual, status hafalan, target baca/khatam, statistik lokal. **Exit criteria:** data bertahan reload, quota/storage error ditangani, tidak ada akun publik.

## Fase 4 — Ibadah Harian

Pemilihan wilayah dan jadwal salat GET; imsakiyah Ramadhan; doa/zikir; tasbih digital; keputusan dan implementasi kalender Hijriah. **Exit criteria:** wilayah/tanggal/sumber jelas, data gagal tidak disajikan sebagai pasti.

## Fase 5 — Dakwah Digital

Listing/detail artikel; hadis dengan sumber/verifikasi; kajian dan edukasi; kategori/tag, pencarian dan sharing. **Exit criteria:** konten publik mempunyai sumber, status dan metadata konsisten.

## Fase 6 — Panel Admin

Login/RBAC; dashboard; CRUD artikel/hadis/kajian; kategori/tag dan sumber; pengaturan; audit log. **Exit criteria:** permission server-side, draft tak bocor, audit tercatat.

## Fase 7 — PWA, SEO, hardening

Manifest, service worker, app shell offline, cache allowlist, IndexedDB resilience, metadata/sitemap/canonical, security headers, dependency audit, backup/restore. **Exit criteria:** installability/offline diuji; tidak ada konten berhak cipta yang tercache tanpa izin.

## Fase 8 — QA, release candidate, rilis

E2E lima pilar; cross-device/browser QA; Quran integrity review; accessibility/performance/security; backup, migration, rollback dan release checklist. **Exit criteria:** blocker tertutup, sign-off produk/teknis, `PROGRESS.md` berisi bukti.

## Pasca-MVP

Akun publik, sinkronisasi multi-device, multi-mushaf, multi-qari lanjutan, audio offline penuh, analisis hafalan AI/pengenalan suara, komunitas/komentar, live streaming, pengingat lanjutan, personalisasi lanjutan.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## Fase 0A — Validasi visual dan responsive system (tambahan wajib sebelum implementasi UI)

- Masukkan tujuh gambar acuan ke design workspace dan review setiap halaman.
- Tetapkan design tokens, komponen reusable, layout public/admin, breakpoint, dan motion tokens.
- Buat layout desktop/mobile yang berbeda secara sengaja.
- Rancang modul Banner Beranda admin beserta data model dan fallback.
- Buat visual regression references untuk viewport mobile dan desktop.

**Exit criteria:** product owner menyetujui kecocokan visual dasar; responsive overflow tests lulus; motion/reduced-motion behavior disepakati; banner data model dan flow admin ditinjau.

## Fase 6A — Banner Home pada Panel Admin (dapat berjalan bersama fase Admin)

Implementasikan migration/model/policy/validation/media workflow, preview responsive, CRUD banner, publication/schedule/order, audit log, public query, cache invalidation, fallback. Jangan menandai selesai sebelum banner dapat diganti admin dan perubahan tampil di Home.
