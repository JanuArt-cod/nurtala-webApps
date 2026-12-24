<p align="center">
  <img src="public/icons/icon-192.png" width="112" alt="Ikon NURTALA">
</p>

<h1 align="center">NURTALA</h1>

<p align="center">
  <strong>Platform Digital Islami — Al-Qur'an Digital &amp; Dakwah</strong><br>
  <em>"Cahaya Ilmu, Teman Ibadah." (tagline usulan / belum final)</em>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2+">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=flat-square&logo=vuedotjs&logoColor=white" alt="Vue.js 3.5">
  <img src="https://img.shields.io/badge/Inertia.js-v2-9553E9?style=flat-square" alt="Inertia.js v2">
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4">
  <img src="https://img.shields.io/badge/Database-MySQL_%2F_MariaDB-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL / MariaDB">
  <img src="https://img.shields.io/badge/Platform-Web_%2B_PWA-075B48?style=flat-square" alt="Web App + PWA">
</p>

---

## Tentang NURTALA

**NURTALA** adalah aplikasi web dan Progressive Web App (PWA) Islami dengan pendekatan *mobile-first* yang tetap nyaman digunakan di desktop. Proyek ini menyatukan akses Al-Qur'an Digital, pembelajaran dan hafalan mandiri, kebutuhan ibadah harian, konten dakwah terstruktur, serta panel admin editorial dalam satu platform.

> Catatan penamaan: **NURTALA** adalah nama kreasi brand (bukan kata Arab baku atau akronim), sedangkan *Al-Qur'an Digital & Dakwah* adalah nama deskriptif proyek.

### Prinsip Utama

- **Integritas data Al-Qur'an** — teks Arab, harakat, tanda waqaf, nomor surat/ayat, terjemahan, dan tafsir tidak dikarang atau dinormalisasi secara merusak. Identitas ayat kanonik (`surah_number + ayah_number`) dipisahkan dari edisi/pemetaan mushaf.
- **Tanpa akun wajib bagi publik** — progres bacaan, bookmark, target harian, target khatam, dan hafalan disimpan lokal di browser perangkat menggunakan IndexedDB.
- **Tata kelola sumber yang jelas** — hadis publik wajib berstatus *reviewed* dan memiliki referensi sumber terverifikasi (`source_references`); data eksternal melalui adapter terpisah dan validasi ketat.
- **Keamanan & privasi sejak awal** — RBAC *deny-by-default* untuk admin, log audit *append-only*, *bypass* cache publik untuk rute admin/privat, dan penolakan unggahan SVG pada banner.

---

## Lima Pilar Fitur

1. **Al-Qur'an Digital (`/quran`)**
   - Daftar 114 surat, pencarian, dan halaman surat ber-URL unik (`/quran/surah/{slug}`).
   - Mode daftar ayat (RTL), terjemahan Indonesia, tafsir, serta audio murottal *streaming* (tanpa unduh otomatis).
   - Penanda (*bookmark*) dan terakhir dibaca tersimpan lokal di perangkat.
2. **Pembelajaran Al-Qur'an (`/belajar-al-quran`)**
   - Latihan hafalan per surat dengan fitur *hide/show* ayat, pengulangan manual, dan pencatatan status hafalan.
   - Target bacaan harian, target khatam, serta ringkasan statistik lokal di perangkat.
3. **Ibadah Harian (`/ibadah`)**
   - Jadwal salat dinamis (**Imsak** + 5 waktu wajib: Subuh, Dzuhur, Ashar, Maghrib, Isya) berdasarkan wilayah provinsi & kab/kota.
   - Jadwal imsakiyah Ramadhan (layanan terpisah dari kalender tahunan).
   - Kumpulan doa harian dengan filter dan teks Arab verbatim.
   - **Tasbih Digital** (`/ibadah/tasbih`) dengan tata letak fokus gelap tanpa *bottom navigation*.
4. **Dakwah Islam Digital / Kebaikan (`/kebaikan`)**
   - Artikel, hadis berujukan terverifikasi, video/kajian YouTube, serta carousel banner kebaikan.
   - Kategori, pencarian/filter aman, penanda lokal, dan *redirect* dari `/dakwah`.
   - Kontrol publikasi `draft` / `published` / `archived`.
5. **Panel Admin (`/admin`)**
   - Autentikasi wajib dengan peran *deny-by-default* (`super_admin` dan `editor`).
   - Pengelolaan artikel, hadis, kategori, tag, sumber referensi, dan banner kebaikan.
   - Manajemen **Banner Beranda Dinamis** dan *builder* blok beranda (`home_sections`).
   - Pengaturan sistem (termasuk metadata SEO halaman `/tentang`), manajemen pengguna admin, dan `audit_logs`.

---

## Arsitektur & Pemisahan Data

NURTALA memisahkan data ke dalam tiga kelompok agar batas privasi dan hak penggunaan tetap terjaga:

1. **Server Database (MySQL / MariaDB)**  
   Akun admin, RBAC (`roles`, `permissions`), konten editorial (`articles`, `hadiths`, `categories`, `tags`, `source_references`), `home_banners`, `kebaikan_banners`, `app_settings`, dan `audit_logs`.
2. **Lokal Browser (IndexedDB `nurtala_local_db` v2)**  
   Menyimpan 7 *object store* tanpa sinkronisasi ke server pada MVP: `bookmarks`, `khatam_goals`, `last_read`, `local_activity`, `memorization_progress`, `preferences`, dan `reading_goals`. Menghapus data browser atau berganti perangkat dapat menghilangkan progres lokal.
3. **Provider Eksternal (`EQuran.id` melalui Adapter)**  
   Diakses lewat `SafeExternalHttpClient` dengan *timeout*, *retry* terbatas untuk `GET`, *rate limit*, dan *allowlist* host (`equran.id` & `cdn.equran.id`). Cache server dan penyimpanan offline data provider **nonaktif secara default** (`EQURAN_SERVER_CACHE_ENABLED=false`) menunggu verifikasi ketentuan penggunaan.

---

## Stack Teknologi

Versi di bawah mencerminkan hasil audit dan instalasi repositori ini (diperbarui Desember 2026):

| Lapisan | Teknologi | Versi Terpasang |
|---|---|---|
| Runtime | PHP | `8.2.12` (min. `8.2`) |
| Backend | Laravel Framework | `12.77.0` (`^12.0`) |
| Adapter Inertia | `inertiajs/inertia-laravel` | `2.0.28` (`^2.0`) |
| Frontend | Vue.js | `3.5.48` (`^3.5`) |
| Inertia Frontend | `@inertiajs/vue3` | `2.3.29` (`^2.0`) |
| Styling | Tailwind CSS + `@tailwindcss/vite` | `4.3.5` (`^4.0`) |
| Build Tool | Vite + `@vitejs/plugin-vue` | `7.3.8` / `6.1.2` |
| Database | MySQL / MariaDB (`utf8mb4_unicode_ci`) | Mengikuti environment host |
| Pengujian | PHPUnit | `11.5.58` |
| Keamanan Markdown | `league/commonmark` | `2.11.1` |
| Ikon & Animasi | Inline SVG (`AppIcon.vue`) + CSS / `<Transition>` | Tanpa dependensi ikon eksternal |

---

## Struktur Direktori Utama

```text
app/
├── Domain/                # Logika domain (Quran, Worship, Dakwah, HomeBanner, Admin, Shared)
├── Http/Controllers/      # Controller terpisah untuk Public & Admin
├── Http/Middleware/       # HandleInertiaRequests, Header keamanan, RBAC
├── Infrastructure/        # Adapter provider eksternal (EQuran.id)
└── Models/                # Model Eloquent (Article, Hadith, KebaikanBanner, dll.)
config/
└── equran.php             # Konfigurasi host, timeout, rate limit, dan kebijakan cache provider
database/
├── migrations/            # Skema RBAC, audit_logs, konten dakwah, banner, pengaturan
└── seeders/RbacSeeder.php # Seeder role & permission awal (super_admin, editor)
docs/
└── BACKUP_AND_RECOVERY.md # Prosedur backup & restore drill terisolasi
public/
├── icons/                 # Ikon PWA (192x192, 512x512, maskable 512x512)
├── manifest.webmanifest   # Web App Manifest
├── offline.html           # Halaman fallback offline
└── sw.js                  # Service Worker (app shell: nurtala-shell-v5)
resources/
├── branding/              # Master sumber ikon (nurtala-icon-source.png)
├── css/                   # Tailwind v4 + token warna, base, & motion CSS
└── js/
    ├── Components/        # Komponen UI, Common (AppIcon, NurtalaLoadingOverlay), Worship, Quran, dll.
    ├── Config/routes.js   # Peta rute frontend terpusat
    ├── Layouts/           # PublicLayout, TasbihLayout, AdminLayout
    ├── Pages/             # Halaman Inertia Public & Admin
    └── Services/indexeddb/# Repository & skema nurtala_local_db
scripts/
├── generate-pwa-icons.php # Generator aset ikon PWA & favicon
├── backup-nurtala.sh      # Skrip backup database + media di luar web root
└── restore-drill.sh       # Skrip uji pemulihan ke database terisolasi
tests/
├── Unit/                  # Validasi Al-Qur'an, ibadah, banner, dan sanitasi konten
└── Feature/               # Contract test adapter, governance, SEO, header, RBAC, & fitur publik
```

---

## Peta Rute Utama

| Area | Rute | Keterangan |
|---|---|---|
| Publik | `/` | Beranda (banner dinamis, jam & jadwal salat, section dinamis) |
| Al-Qur'an | `/quran`, `/quran/surah/{slug}`, `/quran/surah/{slug}/tafsir` | Daftar surat, pembaca ayat, audio *streaming*, tafsir JSON |
| Belajar | `/belajar-al-quran`, `/belajar-al-quran/surat`, `/belajar-al-quran/surah/{slug}` | Hafalan, target harian, target khatam, statistik lokal |
| Ibadah | `/ibadah`, `/ibadah/waktu-salat`, `/ibadah/tasbih` | Hub ibadah, jadwal salat & imsakiyah, tasbih fokus gelap |
| Ibadah (JSON) | `/ibadah/jadwal-salat`, `/ibadah/imsakiyah`, `/ibadah/doa`, `/ibadah/doa/{id}`, `/ibadah/wilayah/*` | Endpoint data tervalidasi (`no-store`, `noindex`) |
| Kebaikan | `/kebaikan`, `/kebaikan/artikel`, `/kebaikan/hadis`, `/kebaikan/video` | Konten dakwah publik (rute lama `/dakwah` di-*redirect*) |
| SEO | `/robots.txt`, `/sitemap.xml` | Mengecualikan `/admin` dan endpoint JSON privat |
| Admin | `/admin/login`, `/admin` | Panel administrasi terproteksi autentikasi & RBAC |

---

## Instalasi & Menjalankan Secara Lokal

### Prasyarat

- PHP `>= 8.2` dengan ekstensi standar Laravel (`bcmath`, `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `filter`, `gd`, `hash`, `intl`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`).
- Composer `2.x`
- Node.js & npm
- MySQL atau MariaDB

### Langkah Instalasi

1. **Clone repositori dan pasang dependensi**
   ```bash
   git clone <url-repositori-github-anda> nurtalaApp
   cd nurtalaApp
   composer install
   npm install
   ```

2. **Siapkan file environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Buat database kosong** (`utf8mb4_unicode_ci`), misalnya `nurtala`, lalu sesuaikan `.env`:
   ```env
   APP_NAME=NURTALA
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=[http://127.0.0.1:8000](http://127.0.0.1:8000)
   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nurtala
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_DRIVER=database
   SESSION_ENCRYPT=true
   SESSION_HTTP_ONLY=true
   SESSION_SAME_SITE=lax
   # Aktifkan hanya di HTTPS / production:
   # SESSION_SECURE_COOKIE=true

   CACHE_STORE=database
   QUEUE_CONNECTION=database

   # Kebijakan konservatif cache provider eksternal (default: false)
   EQURAN_SERVER_CACHE_ENABLED=false
   ```

4. **Jalankan migrasi, seeder RBAC, tautan storage, dan akun admin**
   ```bash
   php artisan migrate
   php artisan db:seed --class=RbacSeeder
   php artisan nurtala:create-admin
   php artisan storage:link
   ```

5. **Bangun aset frontend dan jalankan server lokal**
   ```bash
   npm run build
   php artisan serve
   ```
   Untuk mode pengembangan dengan *hot reload*, jalankan `npm run dev` di terminal terpisah.  
   *(Catatan XAMPP: jalankan melalui `php artisan serve`, bukan membuka folder `htdocs/nurtalaApp` langsung via Apache, agar `.env` dan source code tidak terekspos.)*

---

## PWA, Pengujian & Backup

### Aset PWA & Service Worker

- Service Worker (`public/sw.js`) menggunakan cache `nurtala-shell-v5` khusus untuk *app shell* dan aset statis publik (`/offline.html`, `/manifest.webmanifest`, favicon, dan ikon PNG).
- Rute `/admin`, endpoint JSON (`/kebaikan/data`, `/ibadah/*`, dll.), audio eksternal, `/robots.txt`, dan `/sitemap.xml` **di-bypass** dari cache Service Worker.
- Untuk membuat ulang ikon PWA dari sumber master:
  ```bash
  php scripts/generate-pwa-icons.php
  ```

### Pengujian & Audit Keamanan

```bash
php artisan test
composer audit
npm audit
```

Hasil verifikasi terakhir pada 24 Desember 2026: **`154 passed (5952 assertions)`**, `npm run build` sukses, dan `composer audit` bersih tanpa advisory keamanan setelah pembaruan `league/commonmark` ke `2.11.1`.

### Backup & Restore Drill

Panduan lengkap tersedia di [`docs/BACKUP_AND_RECOVERY.md`](docs/BACKUP_AND_RECOVERY.md):

```bash
# Backup database & media di luar web root
bash scripts/backup-nurtala.sh

# Uji pemulihan ke database terisolasi (*_restore_drill)
bash scripts/restore-drill.sh
```

---

## Sumber Data Eksternal & Atribusi

Integrasi data awal menggunakan layanan [**EQuran.id**](https://equran.id):

- Al-Qur'an & Tafsir v2: `https://equran.id/api/v2` (`GET /surat`, `GET /surat/{id}`, `GET /tafsir/{id}`)
- Doa: `https://equran.id/api/doa`
- Jadwal Salat: `https://equran.id/api/v2/shalat` (menggunakan `GET`; endpoint `POST` dijadwalkan nonaktif per 31 Januari 2027)
- Imsakiyah Ramadhan: `https://equran.id/api/v2/imsakiyah`
- Audio murottal: `cdn.equran.id` (*streaming*)

Harap periksa ulang [Terms of Service EQuran.id](https://equran.id/terms) (terakhir diperiksa v1.0, berlaku 15 Juni 2025) sebelum mengaktifkan cache jangka panjang, penyimpanan offline, atau distribusi ulang konten berhak cipta (terjemahan, tafsir, audio).

---

## Status Pending Verification Sebelum Rilis Produksi

Beberapa keputusan dan verifikasi masih dibuka sebelum peluncuran publik penuh:

- **Hak pakai & cache data eksternal (`P-001`–`P-004`)**: batas retensi cache server/offline, atribusi terjemahan, cakupan tafsir, dan ketentuan audio.
- **Mode Mushaf Standar Indonesia (`P-006`, `P-007`)**: belum diaktifkan sampai dataset pemetaan halaman/baris dan lisensi font MSI tervalidasi.
- **Kalender Hijriah & lokasi jadwal (`P-008`, `P-009`)**: metode penyesuaian tanggal dan kebijakan opsi lokasi.
- **Operasional produksi (`P-011`)**: retensi log audit/backup, salinan *off-site*, enkripsi, serta konfigurasi HTTPS & CSP *enforced*.
- **Brand & hukum (`P-014`, `P-015`)**: pemeriksaan merek/domain dan persetujuan final tagline, palet warna, serta logo akhir.

---

## Lisensi

- Framework **Laravel** yang digunakan pada proyek ini berada di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
- Kode sumber aplikasi **NURTALA** belum memiliki file lisensi *open-source* tersendiri (tambahkan file `LICENSE` sesuai keputusan pemilik proyek jika ingin mempublikasikannya sebagai *open-source*).
- Konten pihak ketiga (teks terjemahan, tafsir, audio murottal, doa, serta font/aset eksternal) tunduk pada lisensi dan ketentuan masing-masing penyedia sumber.
