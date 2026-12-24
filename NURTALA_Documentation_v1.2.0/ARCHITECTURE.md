# System Architecture

## 1. Prinsip arsitektur

Arsitektur disusun untuk Laravel + Vue.js + Inertia.js + MySQL, tetapi tidak menetapkan versi sampai environment diaudit. Sistem memisahkan domain produk, integrasi provider, konten editorial, data lokal pembaca, dan akses administrasi. Semua integrasi eksternal melewati adapter agar provider dapat diganti tanpa merombak UI/domain.

## 2. Gambaran komponen

```text
Browser / PWA
  ├─ Vue UI (public + admin)
  ├─ Inertia navigation / page props
  ├─ Service Worker + Cache Storage (app shell & allowlisted assets)
  └─ IndexedDB (bookmark, progress, goals, preferences)
          │ HTTPS
          ▼
Laravel Application
  ├─ Web/Inertia Controllers
  ├─ Authentication + Authorization (admin)
  ├─ Domain Services: Quran / Learning / Worship / Dakwah / Publication
  ├─ Provider Interfaces / Adapters
  │    ├─ EQuran Quran v2
  │    ├─ EQuran Prayer
  │    ├─ EQuran Imsakiyah
  │    ├─ EQuran Doa
  │    └─ Hijri Calendar Provider (TBD)
  ├─ Cache / HTTP Client / Rate Control
  ├─ Audit Logger
  └─ MySQL: Admin/RBAC, editorial content, taxonomy, references, settings, audit
          │ HTTPS outbound, controlled
          ▼
EQuran.id APIs / approved external providers
```

## 3. Batas frontend dan backend

### Frontend Vue + Inertia

- Menampilkan halaman publik dan admin.
- Mengelola interaksi pembaca, mode, audio playback, bookmark, target, hafalan dan tasbih.
- Menggunakan IndexedDB untuk data lokal pembaca pada MVP.
- Menampilkan online/offline dan loading/error states.
- Tidak menyimpan kredensial provider (jika kelak dibutuhkan).
- Tidak memutuskan otorisasi berdasarkan state UI saja.

### Backend Laravel

- Routing, Inertia response, validasi, autentikasi dan otorisasi admin, CRUD konten.
- Memanggil provider melalui adapter dan HTTP client terkonfigurasi.
- Normalisasi response menjadi DTO internal tanpa mengubah isi teks religius.
- Cache hanya sesuai kebijakan dan izin sumber.
- Audit log, sanitasi konten, pengaturan dan metadata SEO.

## 4. Domain modules

1. **Quran Reader:** katalog surat, pembacaan ayat, tafsir, audio, bookmark/last read.
2. **Quran Learning:** hide/show, pengulangan, status hafalan, target, statistik lokal.
3. **Worship:** jadwal salat, imsakiyah, doa, zikir, tasbih, kalender Hijriah.
4. **Dakwah CMS:** artikel, hadis, kajian, edukasi, kategori, tag, sumber, publikasi.
5. **Admin & Governance:** autentikasi, RBAC, pengaturan, audit dan workflow editorial.
6. **PWA:** manifest, service worker, cache policy, IndexedDB migrations, offline indicator.

## 5. Provider adapter

Interface konseptual (bukan implementasi yang mengunci tipe library):

```php
interface QuranProvider
{
    public function listSurahs(): SurahCollection;
    public function getSurah(int $surahNumber): SurahDetail;
    public function getTafsir(int $surahNumber): ?TafsirCollection;
}
```

Adapter tidak boleh mengubah huruf, harakat, urutan ayat, arti, atau isi tafsir. Normalisasi hanya menyelaraskan nama field, tipe, dan wrapper. Simpan metadata sumber, waktu retrieval, dan versi kontrak bila berguna. Layanan lain memakai interface terpisah: `PrayerScheduleProvider`, `RamadanImsakiyahProvider`, `DuaProvider`, dan `HijriCalendarProvider`.

## 6. Integrasi API

- Gunakan endpoint yang terdokumentasi dan diverifikasi.
- Request baru untuk jadwal salat harus memakai GET; dokumentasi terbaru menyatakan POST deprecated dan dinonaktifkan 31 Januari 2027.
- Timeout eksplisit; retry terbatas untuk kegagalan sementara pada GET idempotent; jangan retry 4xx secara umum.
- Rate control dan request deduplication melindungi provider.
- Cache TTL tidak boleh melebihi hak penggunaan. Overview provider menyebut cache REST API 24 jam, tetapi retensi data aplikasi dan persistensi lokal tetap memerlukan pemeriksaan Terms.
- Catat status provider, latency, kegagalan, dan cache hit tanpa mencatat data sensitif.

## 7. Strategi cache

Pisahkan lapisan:
1. Browser memory/request deduplication untuk interaksi aktif.
2. Laravel cache untuk response yang sesuai kebijakan provider.
3. Service Worker Cache Storage untuk app shell, font/icon lokal yang haknya jelas.
4. IndexedDB untuk bookmark/progres lokal; Quran content cache hanya jika lisensi/ToS mengizinkan.

Setiap entry cache eksternal sebaiknya memiliki `source`, `retrieved_at`, `expires_at`, `cache_policy_version`, serta mekanisme invalidasi. Jangan memperpanjang TTL demi performa jika sumber tidak mengizinkan.

## 8. Storage lokal PWA

IndexedDB menyimpan `bookmarks`, `last_read`, `reading_goals`, `khatam_goals`, `memorization_progress`, `local_activity`, dan `preferences`. Database memiliki versi skema dan migrasi idempotent. Hindari menyimpan teks/terjemahan/tafsir/audio sebelum izin persistensi diperoleh. Tangani quota/eviction.

## 9. Database server

MySQL menyimpan akun admin, roles, permissions, relasi RBAC, artikel, hadis, kajian, kategori, tag, pivot konten, sumber referensi, pengaturan dan audit log. Progres personal pembaca tidak masuk server pada MVP.

## 10. Autentikasi dan otorisasi admin

- Semua route admin memakai middleware auth.
- Permission diperiksa server pada setiap operasi baca/tulis sensitif.
- Session cookie aman: HttpOnly, Secure pada HTTPS, SameSite sesuai arsitektur.
- CSRF protection dan throttling login.
- Audit perubahan role, permission, setting, konten dan publikasi.

## 11. Observability

Log memuat correlation/request ID, module, provider, status, durasi, jenis error, dan cache outcome. Hindari logging teks penuh ayat, kredensial, session ID, atau data personal. Metrik minimum: provider latency/error rate, request volume, cache hit ratio, queue failures (bila dipakai), HTTP error rate dan error frontend.

## 12. SEO

Halaman publik memiliki title, description, canonical, metadata Open Graph dan URL slug konsisten. Surat memiliki URL unik. Inertia SSR/prerender diputuskan berdasarkan audit deployment dan kebutuhan crawler; jangan mengasumsikan sudah tersedia.

## 13. Keamanan

Terapkan validasi input, escaping output, sanitasi HTML, prepared queries/ORM, upload validation, security headers, dependency audit, backup, access control dan audit log. Lihat `SECURITY_SPEC.md`.

## 14. Strategi implementasi

Audit repository → fondasi/route → provider adapter + validasi → pembaca → data lokal/learning → ibadah → dakwah CMS → admin RBAC/audit → PWA/SEO → QA. Jangan membuat ulang proyek dari nol tanpa temuan audit yang membuktikan repository tidak layak dipakai.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 15. Presentation architecture, responsive layout, dan motion (v1.2.0)

### 15.1 Layout boundary

Pisahkan layout Vue/Inertia menjadi public layout dan admin layout. Public layout menggunakan navigasi publik sesuai breakpoint; admin layout menggunakan sidebar/topbar sesuai gambar dashboard desktop. Mobile admin memakai drawer dan card-list, bukan tabel yang dapat digeser horizontal. Perubahan breakpoint harus berada di design tokens/layout components, bukan duplikasi seluruh halaman.

### 15.2 UI reference implementation

`references/ui/` dan `UI_REFERENCE_SPEC.md` menjadi referensi visual wajib. Pisahkan komponen per domain: HomeHeroBanner, FeatureShortcutGrid, PrayerScheduleCard, DailyReadingProgress, QuranSurahHeader, QuranVerseCard, AudioPlayer, LearningProgressPanel, CurriculumCard, DawahEditorialHero, HadithFeatureCard, PrayerTimeList, DuaCard, TasbihCounter, AdminKpiCard, ModerationTable/Card, dan IntegrityPanel.

### 15.3 Home banner domain

Tambahkan domain `Home Banner Management` pada backend: model/repository, policy/permission, request validation, media storage, publication query, cache invalidation, dan audit event. Banner frontend harus menerima data melalui Laravel/Inertia props atau endpoint aplikasi yang sesuai; Vue tidak membaca database secara langsung. Jangan mengunci endpoint publik/admin sebelum audit route convention yang ada.

### 15.4 Motion layer

Motion sebaiknya diimplementasikan melalui CSS transitions/keyframes, Vue Transition/TransitionGroup, dan IntersectionObserver. Audit package existing sebelum menambahkan library. Semua route transition wajib kompatibel dengan Inertia history. Respect reduced-motion dan jangan menerapkan scroll hijacking. Lihat `MOTION_DESIGN_SPEC.md`.

### 15.5 Responsive overflow guard

Layout harus diuji pada viewport dari 320 px. Terapkan `min-width: 0`, `max-width: 100%`, `minmax(0, 1fr)`, wrapping dan reflow; `overflow-x: clip` hanya lapisan pengaman, bukan cara menutupi penyebab overflow. Jangan menonaktifkan browser zoom. Detail berada dalam `RESPONSIVE_LAYOUT_SPEC.md`.
