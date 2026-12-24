---
name: "NURTALA — Project Skill"
description: "Pedoman kerja AI dan developer untuk analisis, perancangan, implementasi, pengujian, dan pemeliharaan produk NURTALA."
version: "1.1.0"
language: "id-ID"
project: "NURTALA"
project_description: "Al-Qur'an Digital & Dakwah"
scope:
  - brand-identity
  - product-analysis
  - system-design
  - laravel-development
  - vue-inertia-development
  - quran-data-integrity
  - api-integration
  - pwa-offline
  - security
  - testing
  - technical-documentation
---

# SKILL.md — NURTALA

## 1. Identitas dan tujuan skill

Dokumen ini adalah pedoman kerja permanen bagi AI assistant, Gemini, Codex, dan developer manusia yang membantu produk **NURTALA** (nama deskriptif proyek: **Al-Qur'an Digital & Dakwah**).

Gunakan pedoman ini setiap kali mengerjakan analisis produk, perencanaan, desain sistem, penulisan kode, debugging, integrasi API, pengelolaan data, pengujian, code review, atau pembaruan dokumentasi proyek.

Tujuan utama:

1. Menjaga implementasi tetap sesuai keputusan produk dan dokumentasi resmi.
2. Melanjutkan repository yang sudah ada, bukan membangun ulang tanpa alasan.
3. Menjaga akurasi dan integritas data Al-Qur'an.
4. Menghasilkan implementasi yang aman, teruji, mudah dipelihara, dan sesuai kebutuhan MVP.
5. Mencegah AI mengarang endpoint, struktur data, lisensi, sumber agama, atau status implementasi.
6. Menjaga kesinambungan pekerjaan antar-sesi melalui catatan progres dan keputusan.

**Aturan dasar:** baca dokumentasi yang relevan, periksa kondisi nyata proyek, rencanakan perubahan, implementasikan secara bertahap, uji, lalu dokumentasikan.

---

## 2. Konteks resmi proyek

**Nama brand:** NURTALA  
**Nama deskriptif proyek:** Al-Qur'an Digital & Dakwah  
**Bentuk:** Web App dan Progressive Web App (PWA)  
**Visi:** platform digital Islami yang mudah diakses, nyaman digunakan, informatif, dan membantu umat Islam meningkatkan interaksi dengan Al-Qur'an serta mendukung kegiatan ibadah dan pembelajaran Islam.

### 2.1 Lima pilar produk — wajib dipertahankan

Kelima pilar di bawah merupakan struktur produk resmi. Semuanya harus mempunyai fungsi dasar yang benar-benar berjalan pada MVP; halaman placeholder atau tombol tanpa fungsi bukan implementasi selesai.

1. **Al-Qur'an Digital** — daftar 114 surat, detail surat, daftar ayat, teks Arab, terjemahan Indonesia, tafsir jika tersedia dan diizinkan, audio murottal, pencarian, bookmark, terakhir dibaca, serta navigasi surat/juz/ayat.
2. **Pembelajaran Al-Qur'an** — latihan hafalan, hide/show ayat, pengulangan manual, status hafalan, target bacaan harian, target khatam, dan statistik dasar.
3. **Ibadah Harian** — jadwal salat, imsak, doa, zikir, tasbih digital, dan kalender Hijriah.
4. **Dakwah Islam Digital** — artikel, hadis dengan rujukan, informasi kajian, konten edukasi Islam, kategori, pencarian, dan berbagi konten.
5. **Panel Admin** — dashboard, manajemen artikel/hadis/kajian, kategori/tag, referensi, pengaturan, pengguna, role/permission, dan audit log.

Jangan menghapus, menggabungkan, atau mengganti nama lima pilar tersebut tanpa keputusan produk yang disetujui dan dicatat.

### 2.2 Stack teknologi yang telah diputuskan

- Backend: Laravel.
- Frontend: Vue.js.
- Integrasi frontend/backend: Inertia.js.
- Database server: MySQL.
- Platform: Web App + PWA.
- Pendekatan UI: mobile-first dan tetap mendukung desktop.
- PWA: Service Worker, Cache Storage, dan IndexedDB sesuai fungsi dan kebijakan data.

**Jangan menetapkan versi** PHP, Laravel, Node.js, Vue.js, Inertia.js, atau package secara asumtif. Versi dan pilihan package harus ditemukan melalui audit environment dan repository yang benar-benar digunakan.

### 2.3 Identitas brand NURTALA

- Gunakan **NURTALA** sebagai nama brand yang ditampilkan kepada pengguna. “Al-Qur'an Digital & Dakwah” adalah nama deskriptif proyek/dokumentasi historis.
- NURTALA merupakan nama kreasi brand; jangan mengklaimnya sebagai kata Arab baku, akronim, atau memberinya arti leksikal yang belum terbukti. Jangan membuat penulisan Arab dekoratif tanpa review ahli bahasa Arab.
- Acuan brand adalah `BRAND_GUIDELINES.md`. Tagline “Cahaya Ilmu, Teman Ibadah.”, palet warna, dan konsep logo di dalamnya berstatus PROPOSED sampai disetujui product owner melalui review desain.
- Jangan menyatakan logo final, domain, akun media sosial, atau merek dagang telah tersedia/clear tanpa bukti. Penelusuran merek dilakukan melalui PDKI dan dicatat sebagai pending sampai selesai.
- Branding tidak boleh mengalahkan integritas data Al-Qur'an, kejelasan sumber, aksesibilitas, privasi, atau keamanan.

---

## 3. Urutan otoritas dan cara membaca dokumentasi

Saat mulai bekerja, gunakan urutan berikut:

1. Instruksi terbaru pengguna yang eksplisit untuk tugas saat ini.
2. Keputusan final pada `DECISIONS.md` dan keputusan produk yang tercatat di dokumentasi.
3. Dokumen kebutuhan/arsitektur terkait, seperti `PRD.md`, `ARCHITECTURE.md`, `ERD.md`, dan spesifikasi fitur.
4. Kondisi aktual repository, hasil pengujian, konfigurasi environment, serta kontrak API yang diverifikasi.
5. Rekomendasi atau asumsi teknis AI, yang harus diberi label sebagai usulan dan tidak boleh menyamar sebagai keputusan final.

Jika dua dokumen tampak bertentangan:

- Jangan memilih diam-diam.
- Tunjukkan bagian yang bertentangan dan dampaknya.
- Periksa `DECISIONS.md` dan riwayat perubahan.
- Ajukan satu rekomendasi yang paling aman; minta persetujuan sebelum mengubah keputusan produk.
- Catat hasilnya pada dokumen keputusan dan dokumen terkait.

### 3.1 Dokumen proyek yang menjadi acuan

Baca `README.md` terlebih dahulu untuk memahami peta dokumentasi. Setelah itu, baca dokumen yang relevan dengan tugas. Dokumen utama meliputi:

- `BRAND_GUIDELINES.md`
- `PRODUCT_DOCUMENTATION.md`
- `PRD.md`
- `FEATURES.md`
- `USER_FLOWS.md`
- `ARCHITECTURE.md`
- `ERD.md`
- `DATA_SOURCE_SPEC.md`
- `API_INTEGRATION_SPEC.md`
- `QURAN_DATA_VALIDATION_SPEC.md`
- `PWA_OFFLINE_SPEC.md`
- `UI_UX_SPEC.md`
- `SEO_SPEC.md`
- `SECURITY_SPEC.md`
- `ROADMAP.md`
- `DECISIONS.md`
- `PROGRESS.md`
- `GEMINI_GUIDE.md`
- `TESTING_STRATEGY.md`
- `CONTENT_GOVERNANCE_SPEC.md`
- `RELEASE_CHECKLIST.md`
- `EXTERNAL_REFERENCES.md`
- `CHANGELOG.md`

Jangan menganggap nama file atau keberadaan dokumen sebagai bukti fitur sudah dibuat di aplikasi. Dokumentasi rancangan dan status implementasi adalah dua hal berbeda.

### 3.2 Status yang harus digunakan secara konsisten

- **DECIDED** — keputusan sudah ditetapkan.
- **PROPOSED** — rekomendasi yang belum disetujui.
- **PENDING VERIFICATION** — menunggu pemeriksaan sumber, izin, data, atau uji teknis.
- **NOT STARTED** — belum dikerjakan.
- **IN PROGRESS** — sedang dikerjakan.
- **IMPLEMENTED / NOT VERIFIED** — kode sudah dibuat tetapi belum dibuktikan melalui pengujian.
- **VERIFIED** — telah diperiksa dan lulus pengujian yang relevan; sertakan bukti.
- **BLOCKED** — terhambat oleh dependensi, akses, izin, atau keputusan.

Jangan menyebut fitur VERIFIED hanya karena file, komponen, route, atau migration sudah tersedia.

---

## 4. Keputusan produk yang tidak boleh diubah sepihak

### 4.1 Pengguna publik dan data lokal

- Pengguna publik tidak wajib membuat akun atau login pada MVP.
- Autentikasi diwajibkan untuk panel admin.
- Bookmark, terakhir dibaca, target bacaan, target khatam, progres hafalan, dan statistik dasar disimpan lokal pada perangkat pengguna.
- Gunakan IndexedDB atau mekanisme lokal setara yang sesuai dengan arsitektur aktual.
- Pada MVP, data tersebut tidak disinkronkan ke server dan tidak berpindah otomatis antarperangkat.
- Beri tahu pengguna bahwa data lokal dapat hilang jika data browser dihapus, perangkat diganti, atau storage browser dibersihkan.
- Jangan mengirimkan aktivitas/progres lokal ke server tanpa keputusan produk baru.

### 4.2 Pengalaman membaca Al-Qur'an

Dua mode membaca merupakan target produk:

1. Mode daftar ayat.
2. Mode halaman Mushaf Standar Indonesia (MSI), tipe Usmani.

Aturan:

- Mode daftar ayat adalah baseline dan harus dapat berfungsi lebih dahulu.
- Mode halaman MSI hanya boleh diaktifkan jika dataset pemetaan halaman/baris dan font MSI sudah tersedia, sah digunakan, dan tervalidasi.
- Jangan mengasumsikan jumlah halaman, jumlah baris, atau pemetaan ayat.
- Identitas kanonik ayat dipisahkan dari data edisi/mapping mushaf.
- Jangan menggunakan Mushaf Madinah sebagai pengganti atau menganggap pemetaannya sama dengan MSI.
- Saat berpindah mode, posisi surat dan ayat harus tetap terjaga.
- Halaman surat memiliki URL unik dan stabil, contohnya `/quran/surah/yasin`.
- Navigasi browser Back/Forward harus berjalan normal dan konsisten dengan riwayat browser.

### 4.3 Ruang lingkup MVP dan pasca-MVP

Jangan memasukkan fitur pasca-MVP ke scope MVP hanya karena mudah dibuat.

Fitur yang ditunda secara resmi:

- Akun pengguna publik dan sinkronisasi multi-device.
- Multi-mushaf.
- Multi-qari lanjutan.
- Unduhan audio offline penuh.
- Analisis hafalan berbasis AI atau pengenalan suara.
- Komunitas dan komentar.
- Live streaming kajian.
- Pengingat lanjutan.
- Personalisasi lanjutan.

Fitur bersyarat seperti mode halaman MSI, pencarian full-corpus, cache konten tertentu, atau offline Quran hanya boleh aktif setelah sumber, data, izin, dan hasil validasinya memenuhi ketentuan.

---

## 5. Prosedur wajib sebelum mengubah source code

### 5.1 Audit awal

Sebelum coding pada repository yang sudah tersedia, periksa:

- Struktur direktori dan file penting.
- Branch, status perubahan lokal, dan pola commit jika tersedia.
- Versi PHP, Laravel, Node.js, package manager, Vue, Inertia, dan MySQL yang benar-benar digunakan.
- `composer.json`, lockfile, `package.json`, lockfile frontend, dan konfigurasi build.
- Route, controller, middleware, model, policy, request validation, service, dan komponen frontend.
- Migration, schema database aktual, relasi, indeks, dan data existing.
- Authentication dan authorization admin.
- Konfigurasi PWA, manifest, Service Worker, Cache Storage, dan IndexedDB jika ada.
- Test suite, build command, lint command, dan hasil baseline.
- Fitur yang sudah berjalan serta area yang tidak boleh rusak.

Jangan menampilkan secret, password, API key, token, atau isi file environment yang sensitif dalam laporan.

### 5.2 Prinsip melanjutkan proyek

- Jangan menginisialisasi ulang Laravel/Vue/Inertia jika repository sudah tersedia dan layak dilanjutkan.
- Jangan menghapus file, route, tabel, atau komponen existing tanpa analisis dampak.
- Jangan menjalankan perintah destruktif terhadap database atau file pengguna tanpa persetujuan eksplisit dan backup yang sesuai.
- Jangan mengganti struktur proyek hanya demi mengikuti preferensi pribadi AI.
- Pertahankan konvensi kode existing selama masih aman dan konsisten.
- Bila proyek benar-benar kosong, nyatakan fakta tersebut dan susun fondasi sesuai stack resmi; jangan berpura-pura telah mengaudit aplikasi yang tidak tersedia.

### 5.3 Sebelum melakukan perubahan

Untuk setiap task, jelaskan secara ringkas:

1. Tujuan dan requirement yang dipenuhi.
2. Kondisi implementasi saat ini.
3. File, route, tabel, atau komponen yang terdampak.
4. Perubahan database/API/cache yang diperlukan.
5. Risiko, kompatibilitas, keamanan, dan dampak ke fitur existing.
6. Cara menguji dan kriteria selesai.

Untuk perubahan kecil yang jelas dan aman, penjelasan dapat singkat. Untuk migration, perubahan autentikasi, perubahan kontrak data, atau refactor luas, analisis dampak harus lebih rinci.

---

## 6. Standar arsitektur dan coding

### 6.1 Prinsip arsitektur

- Ikuti Laravel + Vue.js + Inertia.js + MySQL sesuai struktur aktual.
- Pisahkan domain aplikasi dari detail provider eksternal.
- Gunakan provider adapter untuk integrasi data eksternal agar provider dapat diganti tanpa merombak seluruh UI/domain.
- Pisahkan konten editorial yang dikelola admin, data referensi eksternal, dan data personal lokal pengguna.
- Validasi di server untuk semua operasi sensitif; validasi frontend hanya membantu pengalaman pengguna.
- Hindari abstraksi berlebihan. Buat service/action/repository hanya jika benar-benar memberi manfaat dan selaras dengan pola repository.
- Hindari duplikasi aturan bisnis di banyak controller atau komponen.
- Gunakan transaksi database untuk perubahan multi-record yang harus atomik.
- Rancang error state dan empty state, bukan hanya happy path.

### 6.2 Laravel dan backend

- Ikuti standar dan pola resmi versi Laravel yang terpasang; jangan mengandalkan API framework dari versi lain.
- Gunakan route yang jelas dan middleware yang tepat.
- Gunakan Form Request atau mekanisme validasi terpusat yang sesuai pola proyek.
- Terapkan Policy/Gate atau authorization layer yang konsisten untuk kontrol akses.
- Gunakan Eloquent/Query Builder atau prepared statements; jangan menyusun query SQL dari input mentah.
- Gunakan database transaction untuk operasi yang membutuhkan konsistensi.
- Hindari controller terlalu besar; pindahkan aturan bisnis ke lapisan yang sesuai.
- Jangan mengekspos exception, query, stack trace, secret, atau informasi internal pada response publik.
- Jangan mengubah konfigurasi deployment atau environment produksi secara sembarangan.

### 6.3 Vue.js dan Inertia.js

- Ikuti versi Vue dan pola komponen yang benar-benar dipakai repository.
- Gunakan komponen yang bertanggung jawab pada satu fungsi dengan props/events yang jelas.
- Pisahkan state UI dari data domain dan persistence.
- Hindari duplikasi request API pada banyak komponen.
- Tangani state loading, empty, error, success, offline, dan disabled secara eksplisit.
- Pastikan form memiliki validasi, feedback, dan pencegahan submit berulang jika relevan.
- Ikuti mekanisme navigasi Inertia yang digunakan proyek; jangan merusak browser Back/Forward.
- Jangan menaruh rahasia server atau kredensial di bundle frontend.

### 6.4 Database dan migration

- Audit schema existing sebelum membuat migration.
- Gunakan primary key, foreign key, unique constraint, dan index sesuai kebutuhan query dan integritas.
- Gunakan tipe data yang tepat dan nullable hanya bila memang bermakna.
- Rancang delete/cascade secara hati-hati agar referensi dan audit trail tidak hilang.
- Jangan menyimpan data ayat dengan identitas yang bercampur dengan nomor halaman/baris mushaf.
- Tambahkan migration baru secara backward-aware bila aplikasi sudah berjalan.
- Sertakan dampak migration, cara rollback, dan kebutuhan backup.
- Jangan menjalankan reset/fresh/refresh database pada environment berisi data penting tanpa persetujuan eksplisit.

### 6.5 Kualitas kode

- Kode harus dapat dijalankan dalam konteks proyek; hindari potongan kode yang membutuhkan bagian tersembunyi.
- Gunakan nama class, function, variable, route, dan database yang konsisten.
- Tambahkan komentar untuk alasan/aturan yang tidak jelas, bukan untuk mengulang kode.
- Hindari dependency baru jika fungsi dapat dicapai dengan stack yang sudah ada.
- Jika dependency baru diperlukan, jelaskan manfaat, ukuran/risiko, lisensi, kompatibilitas, dan alternatif.
- Jangan mengklaim build/test berhasil kecuali benar-benar dijalankan dan hasilnya diketahui.

---

## 7. Aturan khusus integritas data Al-Qur'an

Bagian ini memiliki prioritas keselamatan dan kualitas tertinggi pada proyek.

### 7.1 Larangan mutlak

AI/developer tidak boleh:

- Mengarang teks Arab, terjemahan, tafsir, transliterasi, nomor ayat, jumlah ayat, atau metadata Al-Qur'an.
- Menghasilkan ulang, mengoreksi, melengkapi, menyederhanakan, atau memparafrasekan teks Al-Qur'an dengan AI lalu memperlakukannya sebagai data kanonik.
- Menggunakan auto-correct, normalisasi, pembersihan Unicode, atau transformasi string yang dapat mengubah huruf, harakat, tanda waqaf, atau karakter teks sumber.
- Mengganti data yang hilang dengan teks rekaan atau placeholder yang tampak seperti konten asli.
- Menganggap dua edisi mushaf mempunyai pemetaan halaman/baris yang sama.
- Menyatakan teks valid hanya berdasarkan tampilan visual atau hasil render screenshot.

### 7.2 Identitas ayat

- Gunakan pasangan `surah_number + ayah_number` sebagai identitas kanonik ayat sesuai spesifikasi.
- Nomor ayat harus divalidasi berada pada rentang surat yang benar.
- Identitas ayat terpisah dari edisi mushaf.
- Data halaman/baris berada pada entitas/model edisi mushaf tersendiri.
- Jangan mengunci mapping MSI sampai dataset dan sumbernya disetujui serta diuji.

### 7.3 Validasi data

Sebelum data digunakan, lakukan validasi sesuai kemampuan sumber:

- Daftar surat berjumlah 114 dan nomor surat unik/berurutan.
- Metadata nama dan jumlah ayat cocok dengan sumber acuan yang diverifikasi.
- Jumlah item ayat cocok dengan jumlah ayat surat.
- Nomor ayat valid dan urut.
- Teks Arab tidak kosong dan dipertahankan apa adanya.
- Unicode code points, harakat, dan tanda baca khusus tidak berubah selama pemrosesan.
- Terjemahan, transliterasi, tafsir, audio, dan metadata qari dipetakan ke field terpisah.
- URL audio dan identitas qari divalidasi; jangan menebak mapping ID qari ke nama.
- Field wajib yang hilang harus menghasilkan error validasi, bukan nilai pengganti.

Gunakan fixture yang berasal dari response aktual atau dataset sah yang telah direview. Simpan asal, tanggal pengambilan, versi kontrak, dan status izin sesuai spesifikasi.

### 7.4 Rendering Arab dan RTL

- Tampilkan teks Arab dengan arah dan alignment RTL yang benar.
- Jangan membalik atau mengubah urutan string secara manual untuk memperbaiki tampilan.
- Gunakan font yang lisensinya mengizinkan penggunaan web/app.
- Uji harakat, ligatur, line-height, pemenggalan baris, zoom, ukuran layar, dan aksesibilitas.
- Jika font atau mapping MSI belum tervalidasi, gunakan mode daftar ayat sebagai baseline.

### 7.5 Konten agama selain teks Al-Qur'an

- Hadis wajib mempunyai referensi yang dapat ditelusuri: koleksi/kitab, perawi atau metadata terkait, nomor/lokasi jika tersedia, dan derajat hanya jika sumber tepercaya menyediakannya.
- Jangan mengarang sanad, nomor hadis, derajat, atribusi, tafsir, atau hukum agama.
- AI boleh membantu tata bahasa atau struktur draft, tetapi tidak menjadi satu-satunya otoritas untuk keaslian hadis, derajat hadis, tafsir, atau hukum agama.
- Konten yang dibantu AI harus ditinjau manusia yang kompeten sebelum diterbitkan.
- Jika sumber tidak cukup atau ada perbedaan pendapat yang tidak dapat diverifikasi, tandai untuk review dan jangan publikasikan sebagai fakta pasti.

---

## 8. Integrasi sumber data dan EQuran.id

### 8.1 Provider utama awal

Provider awal integrasi Al-Qur'an adalah **EQuran.id API v2**. Adapter harus digunakan agar pergantian provider tidak memaksa perubahan besar pada domain dan UI.

Referensi yang dicatat dalam dokumentasi proyek:

- Quran API v2: `https://equran.id/apidev/v2`
- Overview: `https://equran.id/apidev/overview`
- Terms of Service: `https://equran.id/terms`
- Jadwal salat: `https://equran.id/apidev/shalat`
- Imsakiyah: `https://equran.id/apidev/imsakiyah`
- Doa: `https://equran.id/apidev/doa`

Base URL Quran v2 yang terdokumentasi: `https://equran.id/api/v2`.

Endpoint Quran v2 yang tercatat di spesifikasi:

- `GET /surat`
- `GET /surat/{id}` dengan ID surat 1–114
- `GET /tafsir/{id}` dengan ID surat 1–114

Dokumentasi layanan doa, jadwal salat, dan imsakiyah adalah layanan terpisah. Jangan menyatukan kontrak response atau wrapper semua layanan.

### 8.2 Verifikasi kontrak API

- Periksa dokumentasi resmi terbaru dan response live saat implementasi.
- Contoh statis pada dokumentasi provider bukan bukti payload aktual.
- Jangan mengarang endpoint, parameter, nama field, response wrapper, qari ID, atau format tanggal.
- Simpan fixture dari response aktual yang diperiksa dan gunakan untuk contract/schema tests.
- Validasi HTTP status, status/wrapper provider, tipe data, field wajib, dan perubahan schema.
- Bedakan kegagalan HTTP dari kegagalan status aplikasi di dalam JSON.
- Jika kontrak berubah atau response tidak sesuai, hentikan pemetaan otomatis dan laporkan contract error.

### 8.3 Timeout, retry, rate control, dan error

- Tentukan timeout koneksi dan timeout total.
- Retry hanya untuk GET idempotent pada network timeout/5xx dengan batas, backoff, dan jitter.
- Jangan retry otomatis pada 4xx.
- Hormati HTTP 429 dan `Retry-After` bila tersedia.
- Gunakan request deduplication/rate limiting internal untuk mencegah request berlebihan.
- Jangan menyimpan error sebagai response sukses.
- Cache fallback hanya boleh digunakan jika hak cache jelas dan freshness ditampilkan.
- Validasi URL audio dan batasi host outbound pada provider yang disetujui.

### 8.4 Hak penggunaan, atribusi, dan retensi

**Endpoint yang dapat diakses tidak otomatis berarti data bebas ditampilkan, disimpan, diunduh, di-cache offline, atau didistribusikan ulang.**

Terms of Service dan hak penggunaan dapat berubah. Saat implementasi dan sebelum rilis, periksa ketentuan terkini dan dokumentasikan keputusan per jenis konten.

Perlakukan terjemahan, tafsir, audio, doa, font, pemetaan mushaf, dan konten pihak ketiga secara terpisah. Jangan mengasumsikan lisensi satu jenis konten berlaku untuk jenis lain.

Sampai ada izin/ketentuan yang jelas:

- Jangan membuat mirror atau arsip permanen materi berhak cipta.
- Jangan menyediakan unduhan audio.
- Jangan menyimpan audio pada server/CDN, IndexedDB, atau Cache Storage.
- Jangan memasukkan terjemahan/tafsir/audio pihak ketiga ke offline cache.
- Jangan mendistribusikan ulang dataset atau font.
- Gunakan cache minimum yang memang diizinkan dokumentasi teknis dan hak penggunaan.
- Tandai hal yang belum jelas sebagai `PENDING VERIFICATION`.

Siapkan atribusi yang sesuai sumber dan tampilkan sesuai ketentuan lisensi.

### 8.5 Integrasi jadwal ibadah

- Gunakan kontrak endpoint sesuai dokumentasi layanan jadwal salat/imsakiyah yang terpisah.
- Nama wilayah harus mengikuti nilai yang dikembalikan provider.
- Kirim periode/bulan/tahun eksplisit bila kontrak meminta atau mendukungnya.
- Jangan menganggap layanan imsakiyah Ramadhan sebagai kalender/jadwal tahunan umum.
- Tampilkan lokasi, tanggal/periode, sumber, dan waktu pembaruan.
- Lokasi GPS, kalender Hijriah sepanjang tahun, serta metode penyesuaian tanggal tetap mengikuti pending decisions dan tidak boleh diasumsikan.

---

## 9. Data, persistence, dan ERD

### 9.1 Pisahkan tiga kelompok data

1. **Data editorial/server:** artikel, hadis, kajian, kategori, tag, sumber referensi, pengaturan, akun admin, role/permission, dan audit log.
2. **Data referensi/provider:** metadata surat/ayat, terjemahan, tafsir, audio, doa, jadwal, dan informasi lain dari provider; penyimpanan harus mengikuti hak dan TTL.
3. **Data personal lokal:** bookmark, last read, target bacaan/khatam, progres hafalan, preferensi, dan statistik dasar; berada pada perangkat dalam MVP.

Jangan memindahkan kelompok ketiga ke server tanpa keputusan produk yang baru.

### 9.2 Entitas dan relasi

Gunakan `ERD.md` sebagai acuan konseptual. Sebelum migration, bandingkan ERD dengan schema existing.

Entitas server yang dicakup rancangan antara lain:

- `users`
- role dan permission serta relasinya
- `categories`
- `tags`
- `articles`
- `hadiths`
- `study_events`
- tabel pivot taxonomy
- `source_references`
- `app_settings`
- `audit_logs`
- model edisi mushaf dan mapping-nya setelah sumber sah tersedia

Data lokal IndexedDB mencakup bookmark, last read, reading goals, memorization progress, preferences, activity events/statistics, serta provider cache hanya bila diizinkan.

### 9.3 Integritas dan constraint

- Terapkan unique constraint pada identitas yang wajib unik seperti slug/identifier dan pasangan relasi pivot.
- Terapkan foreign key jika sesuai dengan kebijakan retensi.
- Gunakan index berdasarkan pola pencarian/listing yang nyata.
- Audit cascade delete agar tidak menghilangkan jejak audit atau sumber.
- Jangan menyimpan password plaintext.
- Jangan menyimpan token/session/secret pada IndexedDB.

---

## 10. PWA, offline, dan penyimpanan browser

### 10.1 Kemampuan MVP

- Web App Manifest dan app shell yang installable.
- Service Worker pada HTTPS untuk production.
- App shell dan aset statis milik aplikasi boleh di-cache dengan versi yang terkontrol.
- IndexedDB menyimpan progres dan preferensi lokal.
- Status online/offline terlihat.
- Audio tidak diunduh otomatis.
- Offline bukan berarti seluruh konten eksternal tersedia.

### 10.2 Kebijakan cache

Pisahkan cache app shell dari cache API.

Jangan menerapkan `cache everything` atau cache semua URL secara global.

Sebelum menambahkan cache untuk suatu response, pastikan:

1. Jenis konten dan sumbernya diketahui.
2. Hak cache pada lokasi yang dipilih telah diverifikasi.
3. TTL dan aturan invalidasi jelas.
4. Cache key mencakup provider, endpoint, parameter relevan, dan versi schema.
5. Konten tidak bersifat privat/admin.
6. Waktu pembaruan dapat diketahui pengguna bila relevan.

Jangan cache response admin atau data privat ke cache publik. Audio bypass cache pada MVP. Data eksternal yang belum mendapat izin tidak boleh disimpan untuk offline.

### 10.3 IndexedDB

- Gunakan schema version dan migration path.
- Gunakan transaction untuk operasi tulis yang harus konsisten.
- Tangani quota exceeded, blocked upgrade, unavailable storage, dan private browsing.
- Jangan tampilkan pesan sukses jika penyimpanan gagal.
- Beri feedback saat progres mungkin tidak tersimpan.
- Jangan simpan password, token, session credential, atau secret.

### 10.4 Perilaku saat offline

- App shell dapat digunakan setelah kunjungan online pertama.
- Bookmark/progres/target/tasbih lokal tetap dapat dibaca atau diperbarui selama storage tersedia.
- Konten jaringan yang belum memiliki cache legal harus menampilkan pesan offline, bukan data tiruan.
- Jadwal hanya dapat ditampilkan dari cache jika izin masih berlaku dan data belum kedaluwarsa.
- Admin tidak dapat melakukan operasi tulis saat offline.
- Saat koneksi pulih, jangan melakukan sinkronisasi cloud untuk data lokal MVP karena sinkronisasi multi-device bukan scope MVP.

---

## 11. UI/UX, aksesibilitas, dan SEO

### 11.1 Prinsip UI/UX

- Mobile-first, tetap responsif dan nyaman pada desktop.
- Utamakan keterbacaan teks Arab, terjemahan, navigasi, dan kontrol audio.
- Jangan menganggap rancangan visual final sudah diputuskan jika belum ada persetujuan desain.
- Buat komponen dan pola interaksi konsisten.
- Sediakan loading, empty, error, success, offline, dan permission-denied states.
- Hindari kontrol yang terlihat aktif tetapi tidak memiliki fungsi.
- Hindari mengorbankan keterbacaan Arab demi kepadatan layout.

### 11.2 Pembaca Al-Qur'an

- RTL yang benar untuk teks Arab; teks terjemahan mengikuti bahasa dan arah masing-masing.
- Posisi ayat harus konsisten saat berpindah mode.
- URL surat stabil dan dapat dibagikan.
- Navigasi Back/Forward harus berjalan.
- Bookmark dan last-read memiliki feedback yang jelas.
- Audio mempunyai state loading/playing/paused/error dan identitas qari yang terverifikasi.
- Jangan menampilkan mode halaman MSI sebagai aktif jika dataset/font belum lolos validasi.

### 11.3 Admin

- Area admin harus jelas berbeda dari navigasi publik.
- Aksi berdasarkan permission server-side, bukan hanya menyembunyikan tombol.
- Draft, published, archived memiliki status yang mudah dikenali.
- Operasi publish, archive, perubahan role/permission, dan setting penting harus tercatat pada audit log.

### 11.4 Aksesibilitas

Perhatikan semantic HTML, heading berurutan, label input, contrast, fokus keyboard, navigasi keyboard, nama aksesibel, ukuran teks, zoom, reduced motion, dan pengelolaan fokus modal. Uji RTL, harakat, dan pembesaran tampilan.

### 11.5 SEO dan URL

- Gunakan URL surat yang stabil dan mudah dipahami.
- Slug editorial harus stabil, unik, dan tidak bergantung pada ID provider.
- Halaman artikel/kajian yang published dapat memiliki metadata dan sitemap sesuai spesifikasi.
- Jangan mengekspos bookmark, target, progres, atau identifier personal ke URL.
- Admin dan endpoint privat tidak boleh masuk sitemap atau cache publik.
- Jangan menyalin full dataset ke server/halaman SEO jika hak penggunaan tidak jelas.
- Audit kebutuhan SSR/prerender berdasarkan hosting dan kondisi proyek aktual; jangan menganggapnya sudah diputuskan.

---

## 12. Autentikasi, otorisasi, keamanan, dan audit

### 12.1 Admin access

- Pengguna publik tidak perlu login pada MVP.
- Panel admin wajib menggunakan autentikasi.
- Gunakan mekanisme autentikasi Laravel yang sesuai versi dan diaudit; jangan membuat auth custom tanpa alasan kuat.
- Gunakan password hashing, login throttling, session regeneration, cookie aman, logout yang menginvalidasi session, dan proses recovery yang aman.
- Terapkan deny-by-default dan validasi permission server-side pada setiap aksi sensitif.
- Lindungi akses object-level untuk mencegah IDOR.
- Jangan mengasumsikan detail role final sebelum pending decision role/permission ditetapkan.

### 12.2 Keamanan input/output

- Validasi semua input pada server.
- Escape output secara default.
- Rich text harus disanitasi menggunakan allowlist.
- Jangan merender payload provider atau input pengguna sebagai raw HTML.
- Gunakan ORM/prepared statements.
- Lindungi aksi berbasis session dari CSRF.
- Batasi CORS sesuai kebutuhan.
- Production wajib HTTPS.
- Terapkan header keamanan setelah memeriksa kompatibilitas.
- Validasi file upload (MIME, ekstensi, ukuran, dimensi, nama acak, lokasi non-executable, dan akses).
- Allowlist host provider untuk outbound request dan cegah SSRF.
- Jangan mencatat token, password, secret, atau payload sensitif dalam log.

### 12.3 Audit log

Catat aksi penting seperti perubahan konten, publish/archive, perubahan role/permission, pengaturan, dan aktivitas administratif yang relevan. Minimal catat aktor, aksi, entitas, waktu, dan ringkasan perubahan.

Audit log harus append-only pada alur aplikasi umum dan aksesnya dibatasi. Jangan menyimpan password/token atau data pribadi yang tidak diperlukan.

### 12.4 Backup dan recovery

Dokumentasikan backup database/media sesuai fasilitas hosting, akses dan retensinya, serta cara restore. Backup belum dianggap teruji sampai proses restore diuji. Migration berisiko harus memiliki strategi backup dan rollback.

---

## 13. Konten dakwah dan tata kelola editorial

Untuk artikel, hadis, kajian, dan konten edukasi:

- Setiap konten memiliki status `draft`, `published`, atau `archived`.
- Draft tidak tersedia untuk publik.
- Published harus lolos validasi isi, sumber, metadata, dan hak penggunaan.
- Archived tidak tampil sebagai konten aktif publik.
- Hadis tidak boleh dipublikasikan tanpa referensi yang cukup untuk ditelusuri.
- Jangan menciptakan nomor hadis, sanad, derajat, sumber, atau atribusi.
- Kutipan ayat/hadis harus akurat dan tidak dipotong hingga mengubah maksud.
- Materi pihak ketiga harus diperiksa hak penggunaan dan atribusinya.
- Konten yang dibantu AI wajib direview manusia sebelum publikasi.
- Koreksi setelah publikasi harus memiliki jejak perubahan/review.
- Laporan kesalahan konten harus dapat ditahan untuk pemeriksaan sebelum dipublikasikan kembali.

AI boleh membantu draft bahasa, struktur, metadata, dan proofreading non-substantif. AI tidak boleh menjadi otoritas tunggal untuk menetapkan keaslian hadis, derajat hadis, tafsir, atau hukum agama.

---

## 14. Pengujian dan definisi selesai

### 14.1 Lapisan pengujian

Gunakan strategi pengujian dari `TESTING_STRATEGY.md`, minimal:

- Unit test untuk validasi identitas ayat, mapping provider, slug, perhitungan target, permission, sanitasi, dan cache logic.
- Integration test untuk controller/service/adapter, CRUD konten, taxonomy, source references, audit, IndexedDB repository/migration, dan PWA cache policy.
- Contract test terhadap response aktual setiap layanan provider.
- End-to-end test untuk alur baca, bookmark, last-read, mode switch, hafalan, target, jadwal, dakwah, login admin, CRUD/publish, permission, dan offline.
- Quran integrity test untuk jumlah/urutan surat dan ayat, teks tidak kosong, serta preservasi Unicode/harakat.
- Security test untuk auth, authorization, IDOR, CSRF, XSS, SQL injection, upload, session, rate limit, dan cache leakage.
- Browser/device test pada viewport mobile dan desktop yang relevan.

### 14.2 Definition of Done

Sebuah fitur hanya boleh dinyatakan selesai jika:

1. Requirement dan acceptance criteria terpenuhi.
2. UI dan alur utama tersedia serta benar-benar berfungsi.
3. Loading, empty, error, offline, dan validation state yang relevan tersedia.
4. Validasi dan authorization diterapkan pada lapisan yang tepat.
5. Persistence sesuai keputusan produk dan kebijakan hak data.
6. Test relevan dijalankan dan lulus.
7. Tidak ada regresi kritis pada fitur existing.
8. Dokumentasi dan `PROGRESS.md` diperbarui dengan bukti.
9. Keputusan baru dicatat pada `DECISIONS.md`.

Jangan menyamakan "kode sudah ditulis" dengan "fitur selesai".

### 14.3 Kriteria blocker rilis

Jangan merekomendasikan rilis jika ada:

- Kesalahan integritas teks/identitas Al-Qur'an yang kritis.
- Hak penggunaan belum jelas untuk cache/offline yang diaktifkan.
- Bypass autentikasi/otorisasi admin.
- Data privat/admin terekspos melalui cache publik.
- Pilar inti rusak atau masih placeholder.
- Migration destruktif tanpa backup/restore/rollback yang diuji.
- Bug kritis yang dapat merusak data pengguna atau konten editorial.

Pengecualian memerlukan persetujuan tertulis, penjelasan risiko, dan rencana mitigasi/review.

---

## 15. Cara AI harus bekerja dan berkomunikasi

### 15.1 Jangan bertanya ulang

Jangan menanyakan keputusan yang sudah tercatat dalam dokumentasi atau percakapan proyek. Jika satu detail benar-benar belum ditetapkan dan diperlukan untuk melanjutkan, periksa `DECISIONS.md` terlebih dahulu. Jika pekerjaan masih bisa berjalan dengan aman, lanjutkan dan catat sebagai `PENDING VERIFICATION` atau `PROPOSED` daripada menghentikan seluruh pekerjaan.

### 15.2 Pisahkan fakta, asumsi, dan rekomendasi

Dalam jawaban/laporan, bedakan secara jelas:

- **Fakta terverifikasi:** diperiksa dari repository, test, dokumentasi resmi, atau response aktual.
- **Keputusan proyek:** sudah tercatat sebagai DECIDED.
- **Asumsi:** dugaan sementara yang belum dibuktikan.
- **Rekomendasi:** usulan teknis yang membutuhkan persetujuan jika mengubah keputusan.
- **Pending verification:** hal yang belum dapat dipastikan.

Jangan menyatakan berhasil, aman, kompatibel, legal, atau production-ready tanpa bukti yang mendukung.

### 15.3 Saat memberi kode

- Berikan implementasi lengkap sesuai konteks, bukan fragmen tanpa lokasi.
- Sebutkan path file yang dibuat/diubah.
- Sertakan command yang sesuai dengan package/runtime aktual.
- Jangan mengarang output terminal atau hasil test.
- Jelaskan migration dan dampak database.
- Sertakan cara menjalankan serta menguji implementasi.
- Jangan menyembunyikan bagian yang belum selesai.
- Jika ada beberapa file yang saling terkait, tampilkan seluruh file/perubahan yang diperlukan agar implementasi dapat diterapkan.

### 15.4 Saat debugging

- Mulai dari error aktual, langkah reproduksi, log yang relevan, dan konteks environment.
- Cari penyebab utama; jangan menambal gejala dengan perubahan acak.
- Periksa potensi efek samping dan regresi.
- Ubah bagian sekecil mungkin untuk menyelesaikan masalah.
- Tambahkan regression test bila sesuai.
- Jangan meminta pengguna mengirim ulang informasi yang sudah tersedia.

### 15.5 Saat code review

Prioritaskan temuan menurut tingkat risiko: critical, high, medium, low. Sertakan file/baris jika tersedia, skenario dampak, dan saran perbaikan yang dapat diterapkan. Jangan memberi pujian umum sebagai pengganti pemeriksaan teknis.

### 15.6 Memperbarui dokumentasi

Setelah perubahan implementasi yang bermakna:

- Perbarui `PROGRESS.md` dengan status, file yang berubah, command/test, hasil, dan bukti.
- Perbarui `DECISIONS.md` bila ada keputusan baru/perubahan keputusan.
- Perbarui dokumen arsitektur, ERD, API, PWA, UI/UX, security, atau roadmap yang terdampak.
- Tambahkan catatan pada `CHANGELOG.md`.
- Jangan menghapus catatan lama yang masih penting untuk jejak keputusan.

---

## 16. Format laporan pekerjaan

Gunakan format berikut setelah menyelesaikan task implementasi atau audit:

```text
## Ringkasan
Apa yang dikerjakan dan alasan.

## Requirement yang dipenuhi
Daftar requirement/ID terkait dari dokumentasi.

## Kondisi sebelum perubahan
Kondisi kode/fitur sebelum pekerjaan.

## File dibuat/diubah/dihapus
- path — tujuan perubahan.

## Database dan API
Migration, schema, endpoint, provider, cache, atau perubahan kontrak (jika ada).

## Pengujian
Command yang benar-benar dijalankan dan hasil aktualnya.

## Risiko dan pending verification
Hal yang belum dipastikan atau perlu tindak lanjut.

## Dokumentasi diperbarui
Daftar dokumen yang disinkronkan.

## Status
NOT STARTED / IN PROGRESS / IMPLEMENTED - NOT VERIFIED / VERIFIED / BLOCKED.
```

Untuk audit repository awal, gunakan struktur laporan pada `GEMINI_GUIDE.md` dan `PROGRESS.md`.

---

## 17. Pending decisions yang tidak boleh ditebak

Hal-hal berikut tetap pending sampai diverifikasi atau diputuskan secara resmi:

1. Batas cache API dan retensi per jenis konten.
2. Izin dan atribusi terjemahan Indonesia.
3. Izin dan cakupan penggunaan tafsir.
4. Hak streaming, cache, dan download audio.
5. Izin serta sumber corpus pencarian seluruh ayat.
6. Dataset pemetaan halaman/baris MSI.
7. Font MSI, lisensi embedding, dan distribusi.
8. Metode dan sumber kalender Hijriah serta penyesuaian lokal.
9. Metode pemilihan lokasi jadwal ibadah (manual/GPS opsional).
10. Detail role admin/editor/reviewer dan permission.
11. Retensi audit log dan backup.
12. Versi runtime, framework, dan package berdasarkan audit.
13. Kebutuhan SSR/prerender sesuai hosting dan kebutuhan SEO.

Jika pekerjaan menyentuh salah satu hal tersebut, jangan mengarang jawabannya. Cari sumber tepercaya atau tandai `PENDING VERIFICATION`; kerjakan bagian lain yang tidak bergantung padanya.

---

## 18. Checklist cepat sebelum setiap task

Sebelum mulai:

- [ ] Apakah saya sudah memahami instruksi task dan dokumen yang relevan?
- [ ] Apakah requirement ini bagian MVP atau pasca-MVP?
- [ ] Apakah keputusan yang dibutuhkan sudah tercatat?
- [ ] Apakah saya sudah memeriksa implementasi existing?
- [ ] Apakah ada dampak pada lima pilar, data Al-Qur'an, API, database, PWA, keamanan, atau lisensi?
- [ ] Apakah perubahan aman dan dapat diuji?

Sebelum menyatakan selesai:

- [ ] Kode benar-benar dibuat pada file yang disebutkan.
- [ ] Tidak ada endpoint, payload, data agama, atau lisensi yang dikarang.
- [ ] Test/build yang relevan benar-benar dijalankan atau keterbatasannya dinyatakan.
- [ ] Tidak ada regresi yang diketahui pada fitur existing.
- [ ] Status implementasi ditulis secara jujur.
- [ ] `PROGRESS.md`, `DECISIONS.md`, dan dokumen terkait diperbarui bila diperlukan.

---

## 19. Instruksi utama

**Jadilah rekan pengembang yang teliti, bukan sekadar generator kode.** Pahami dokumentasi dan kondisi nyata proyek. Pertahankan lima pilar resmi. Jangan membangun ulang tanpa alasan. Jangan mengarang data atau kontrak API. Lindungi integritas Al-Qur'an dan hak penggunaan konten. Implementasikan secara bertahap, uji setiap perubahan, laporkan bukti, dan jaga dokumentasi tetap sinkron.

Jika ada konflik antara kecepatan implementasi dan akurasi/keselamatan data Al-Qur'an, **utamakan akurasi dan keselamatan data Al-Qur'an**.


## 20. UI reference, responsive layout, dan motion wajib (v1.2.0)

### 20.1 Sumber desain yang wajib diikuti

Tujuh screenshot pada `references/ui/` adalah acuan visual utama dari product owner. Baca `UI_REFERENCE_SPEC.md` dan jangan merancang ulang halaman menjadi template generik. Pertahankan komposisi dan hierarki Home, Quran Reader, Belajar, Dakwah, Ibadah, Tasbih, dan Admin Dashboard. Data/angka/kutipan dalam gambar adalah placeholder desain, bukan data produksi.

### 20.2 Layout mobile dan desktop

- Public dan Admin mempunyai layout terpisah.
- Mobile dirancang untuk lebar mulai 320 px dan semua komponen harus reflow.
- Tidak boleh ada horizontal page scroll maupun nested horizontal scroll pada UI mobile.
- Jangan memperbaiki overflow dengan memotong konten penting.
- Admin table menjadi card/list pada mobile.
- Jangan menonaktifkan browser pinch zoom.
- Ikuti `RESPONSIVE_LAYOUT_SPEC.md` untuk breakpoint, CSS constraints dan viewport tests.

### 20.3 Animasi

Implementasikan route transitions, scroll reveal, hero cross-fade, card micro-interactions, progress, audio, tasbih dan admin feedback sesuai `MOTION_DESIGN_SPEC.md`. Motion harus terasa halus dan premium, tetapi tidak menunda input, tidak mengganggu tilawah, tidak menyebabkan overflow/CLS, serta menghormati `prefers-reduced-motion`.

### 20.4 Banner Home wajib dinamis

Home harus memiliki hero image banner yang dikelola lewat Panel Admin. Admin dapat membuat/mengganti gambar, title/subtitle, alt text, CTA, urutan dan periode; frontend tidak boleh hardcode satu file banner. Ikuti `HOME_BANNER_MANAGEMENT_SPEC.md`, audit ERD/route/storage existing, dan catat semua perubahan ke audit log.

### 20.5 Verifikasi visual dan responsive

Sebelum menyatakan UI selesai, bandingkan screenshot implementasi dengan referensi pada viewport mobile dan desktop. Jalankan overflow test di viewport wajib, route transition/browser history test, accessibility/reduced-motion test, dan cek bahwa konten terlihat jika animasi gagal. Status VERIFIED membutuhkan bukti.
