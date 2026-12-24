# Product Requirements Document (PRD)

## 1. Ringkasan

NURTALA (nama deskriptif proyek: Al-Qur'an Digital & Dakwah) adalah platform Web App/PWA Islami dengan lima pilar yang wajib berfungsi pada MVP: Al-Qur'an Digital, Pembelajaran Al-Qur'an, Ibadah Harian, Dakwah Islam Digital, dan Panel Admin. Pengguna publik tidak wajib login. Data personal pembaca disimpan pada perangkat selama MVP, sedangkan data administrasi dan konten editorial disimpan pada server.

## 2. Latar belakang dan masalah

Pengguna membutuhkan satu platform yang menggabungkan aktivitas membaca Al-Qur'an, pembelajaran, ibadah, dan akses materi dakwah. Pengalaman yang tersebar dapat menambah hambatan; aplikasi yang tidak menjelaskan sumber, hak penggunaan, atau ketepatan data berisiko mengurangi kepercayaan. Admin juga membutuhkan alur editorial yang terkontrol.

Masalah yang diselesaikan: sulit berpindah antara baca dan latihan; progres baca/hafalan tidak mudah dicatat; informasi ibadah membutuhkan wilayah, tanggal, dan sumber; konten dakwah memerlukan struktur kategori/rujukan; admin membutuhkan manajemen dan audit.

## 3. Visi dan tujuan

Visi mengikuti `PRODUCT_DOCUMENTATION.md`. Tujuan MVP:
- Pembaca dapat menemukan 114 surat dan membuka detail surat.
- Pembacaan ayat, terjemahan, tafsir (bila tersedia), dan audio dapat digunakan berdasarkan data tervalidasi.
- Pengguna dapat menyimpan bookmark, posisi baca, target, dan progres belajar di perangkat.
- Pengguna dapat mengakses jadwal salat/imsak, doa, zikir, tasbih, dan kalender Hijriah dengan sumber yang dijelaskan.
- Pengguna dapat menelusuri artikel, hadis, kajian, dan edukasi Islam.
- Admin dapat mengelola konten, referensi, pengaturan, akun, role, permission, dan audit log.
- PWA dapat dipasang dan menyediakan app shell offline sesuai kebijakan hak data.

## 4. Persona

- **P1 Pembaca rutin:** membaca beberapa ayat/surat dan ingin melanjutkan dari posisi terakhir.
- **P2 Pelajar/penghafal:** mengulang bagian tertentu, hide/show ayat, mencatat status dan target.
- **P3 Pengguna ibadah harian:** membutuhkan jadwal salat setempat, imsak, doa dan zikir yang jelas sumbernya.
- **P4 Pembaca dakwah:** mencari artikel, hadis atau kajian berdasarkan kategori dan rujukan.
- **P5 Admin/editor:** mengelola konten, memeriksa sumber, menerbitkan/mengarsipkan dan meninjau aktivitas.

## 5. User needs

Menemukan surat melalui nama/nomor; navigasi surat/juz/ayat; membaca Arab RTL; memahami terjemahan; membuka tafsir; memutar audio sesuai sumber; bookmark dan last read; latihan hafalan tanpa akun; jadwal ibadah sesuai wilayah; menelusuri materi dakwah yang memiliki rujukan; serta mengelola konten melalui panel admin aman.

## 6. Scope

### 6.1 In-scope MVP

- **Al-Qur'an:** daftar 114 surat, detail surat, daftar ayat, teks Arab dan terjemahan, tafsir jika tersedia, audio murottal, pencarian surat/ayat, bookmark, terakhir dibaca, navigasi surat/juz/ayat, mode MSI bersyarat.
- **Pembelajaran:** hide/show ayat, pengulangan manual, status hafalan, target bacaan, target khatam, statistik dasar.
- **Ibadah:** jadwal salat, imsak, doa, zikir, tasbih, kalender Hijriah.
- **Dakwah:** artikel, hadis beserta referensi, kajian, edukasi, kategori, pencarian, berbagi.
- **Admin:** autentikasi, dashboard, CRUD konten, kategori/tag, draft/published/archived, pengaturan, sumber referensi, audit log, role dan permission dasar.
- **PWA:** installable, app shell offline, penyimpanan progres lokal, cache konten yang diizinkan, indikator online/offline, audio tidak diunduh otomatis.

### 6.2 Out of scope MVP

Akun pengguna publik, sinkronisasi antarperangkat, multi-mushaf, multi-qari lanjutan, unduhan audio offline penuh, AI/pengenalan suara untuk hafalan, komunitas/komentar, live streaming kajian, pengingat lanjutan, dan personalisasi lanjutan.

## 7. Functional requirements

Prioritas **MUST** wajib untuk MVP; **SHOULD** penting; **CONDITIONAL** aktif hanya setelah verifikasi.

| ID | Prioritas | Kebutuhan | Kriteria penerimaan ringkas |
|---|---|---|---|
| FR-QUR-01 | MUST | Daftar 114 surat | Nomor 1–114 lengkap dan dapat dipilih |
| FR-QUR-02 | MUST | Detail surat/ayat | Nomor ayat berurutan tanpa duplikasi/hilang |
| FR-QUR-03 | MUST | Arab + terjemahan | Field terpisah; RTL; isi tidak diubah |
| FR-QUR-04 | SHOULD | Tafsir | Hanya tampil jika tersedia dan haknya jelas |
| FR-QUR-05 | SHOULD | Audio | Qari ID tervalidasi; streaming tanpa unduhan otomatis |
| FR-QUR-06 | MUST | Cari surat | Cari berdasarkan nama/nomor |
| FR-QUR-07 | MUST | Cari ayat | Full corpus hanya dari sumber/index yang boleh digunakan |
| FR-QUR-08 | MUST | Bookmark lokal | Simpan, tampilkan, hapus dan bertahan setelah reload |
| FR-QUR-09 | MUST | Terakhir dibaca | Posisi dipulihkan pada perangkat sama |
| FR-QUR-10 | MUST | Navigasi | Surat/juz/ayat dan URL unik berfungsi |
| FR-QUR-11 | CONDITIONAL | Mode halaman MSI | Hanya setelah mapping dan font disahkan |
| FR-QUR-12 | MUST | Pertahankan posisi mode | Surat/ayat sama setelah mode berubah |
| FR-LEARN-01 | MUST | Hide/show ayat | Menyembunyikan teks tanpa mengubah sumber |
| FR-LEARN-02 | MUST | Pengulangan manual | Ayat dapat diulang manual |
| FR-LEARN-03 | MUST | Status hafalan | Status dicatat lokal |
| FR-LEARN-04 | MUST | Target baca/khatam | Target dan progres lokal dihitung jelas |
| FR-LEARN-05 | MUST | Statistik dasar | Berdasar aktivitas lokal, bukan penilaian tajwid |
| FR-WOR-01 | MUST | Jadwal salat | Wilayah, tanggal dan sumber terlihat |
| FR-WOR-02 | MUST | Imsak | Dibedakan dari Subuh |
| FR-WOR-03 | MUST | Doa/zikir | Daftar/detail, arti dan referensi bila tersedia |
| FR-WOR-04 | MUST | Tasbih | Hitung/reset dapat digunakan dan diakses |
| FR-WOR-05 | MUST | Kalender Hijriah | Metode/sumber dan disclaimer ditampilkan |
| FR-DAK-01 | MUST | Artikel | Listing/detail, kategori dan status |
| FR-DAK-02 | MUST | Hadis bersumber | Rujukan wajib dan ditinjau sebelum publish |
| FR-DAK-03 | MUST | Kajian | Jadwal/lokasi/penyelenggara tampil sesuai data |
| FR-DAK-04 | MUST | Pencarian/kategori | Filter dan cari konten publik |
| FR-DAK-05 | SHOULD | Berbagi | Web Share atau fallback salin URL |
| FR-ADM-01 | MUST | Login admin | Semua route admin terproteksi |
| FR-ADM-02 | MUST | CRUD konten | Validasi dan permission berlaku |
| FR-ADM-03 | MUST | Kategori/tag | CRUD dan slug unik |
| FR-ADM-04 | MUST | Status publikasi | Draft/archived tidak tampil pada listing publik |
| FR-ADM-05 | MUST | Referensi | Sumber terkait konten |
| FR-ADM-06 | MUST | Pengaturan | Akses setting sesuai hak |
| FR-ADM-07 | MUST | Role/permission | Diperiksa server-side |
| FR-ADM-08 | MUST | Audit log | Aksi tercatat dan tidak dapat diedit lewat UI normal |
| FR-PWA-01 | MUST | Installable | Manifest, HTTPS, SW valid |
| FR-PWA-02 | MUST | App shell offline | Shell dapat dibuka offline setelah first load |
| FR-PWA-03 | MUST | Data lokal | IndexedDB dan error storage ditangani |
| FR-PWA-04 | MUST | Cache terpilih | Hanya data dengan izin yang jelas |
| FR-PWA-05 | MUST | Status koneksi | Online/offline terlihat |
| FR-PWA-06 | MUST | Audio streaming | Tidak unduh otomatis/offline tanpa clearance |

Catatan: persyaratan konten bertanda hak penggunaan harus melewati pemeriksaan lisensi. Ketersediaan endpoint tidak otomatis memberi hak cache atau redistribusi.

## 8. Non-functional requirements

- **Integritas:** teks, terjemahan, referensi dan audio dipetakan tanpa modifikasi AI.
- **Reliabilitas:** provider error memiliki fallback; data lama diberi label.
- **Performa:** pembaca/listing efisien; request dan bundle diukur.
- **Aksesibilitas:** keyboard, kontras, label kontrol, fokus terlihat.
- **Responsif:** nyaman di ponsel dan tetap berfungsi di desktop.
- **Privasi:** progres lokal tidak dikirim ke server pada MVP.
- **Keamanan:** validasi server-side, auth admin, authorization per aksi, CSRF/XSS/SQLi mitigation, audit.
- **Maintainability:** adapter, domain service, automated tests, dokumentasi.
- **Kompatibilitas:** versi browser/runtime ditetapkan berdasarkan audit.

## 9. Business rules

1. Publik tanpa login; panel admin wajib autentikasi.
2. Bookmark dan progres berada di perangkat pada MVP.
3. Nomor surat 1–114; ayat divalidasi sesuai jumlah surat dari sumber.
4. Identitas ayat tidak memuat nomor halaman/baris mushaf.
5. Mapping MSI hanya berasal dari edisi dan data tervalidasi; Mushaf Madinah bukan pengganti.
6. Audio/teks berhak cipta tidak diunduh, disimpan atau didistribusikan sebelum izin jelas.
7. Hadis/konten agama perlu rujukan dan review editorial.
8. Draft/archived tidak terekspos sebagai konten publik aktif.
9. Audit log tidak diedit/dihapus melalui UI normal.
10. API tidak dipanggil berlebihan; timeout, retry terbatas, cache sesuai hak dan rate control wajib.

## 10. Acceptance criteria tingkat produk

MVP baru dianggap selesai jika semua lima pilar mempunyai alur fungsional; semua alur inti telah diuji pada ponsel dan desktop; daftar surat dan validasi ayat lulus; progres lokal bertahan saat reload; jadwal ibadah menampilkan lokasi/periode/sumber; konten dakwah memiliki sumber; admin terlindungi dan audit berfungsi; PWA installable dengan app shell offline; tidak ada konten ter-cache tanpa izin; serta tidak ada bug kritis integritas/keamanan.

## 11. Risiko dan mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Lisensi terjemahan/tafsir/audio tidak jelas | Pelanggaran hak | Inventaris hak per komponen; nonaktifkan persistensi/offline |
| API upstream berubah/gagal | Fitur tidak tersedia | Adapter, timeout, cache sah, monitoring |
| Kesalahan teks/nomor ayat | Kepercayaan terganggu | Validasi silang, review, larangan AI transformation |
| Mushaf Madinah disamakan dengan MSI | Layout salah | Edisi dan mapping dipisah |
| Search seluruh ayat membebani API | Gangguan provider | Verifikasi izin bulk; sumber/index alternatif |
| Tanggal Hijriah berbeda | Informasi tanggal tidak seragam | Metode/sumber dan disclaimer terlihat |
| IndexedDB terhapus | Progres hilang | Jelaskan data lokal; ekspor dapat dipertimbangkan |
| Konten dakwah keliru | Misinformasi | Sumber wajib, reviewer, koreksi tercatat |

## 12. Asumsi, batasan, pertanyaan terbuka

Asumsi: Laravel, Vue, Inertia, MySQL tersedia; EQuran.id adalah provider awal. Batasan: versi environment belum diputuskan; tidak ada akun publik/sinkronisasi multi-device pada MVP.

**Pending Decisions:** hak dan batas cache; izin terjemahan/tafsir/audio; sumber corpus pencarian seluruh ayat; dataset dan font MSI; metode kalender Hijriah; pilihan lokasi manual/GPS; role admin/editor; kondisi repository/environment aktual.

---
**Versi:** 1.1.0 · **Tanggal:** 19 Desember 2026 · **Status:** PRD rancangan.


## 13. Identitas brand dan komunikasi produk

Nama brand yang digunakan pada antarmuka publik adalah **NURTALA**. Nama “Al-Qur'an Digital & Dakwah” merupakan deskripsi ruang lingkup proyek, bukan brand utama. Implementasi judul browser/PWA, logo, warna, tagline, tone of voice, dan elemen visual mengikuti `BRAND_GUIDELINES.md`. Tagline “Cahaya Ilmu, Teman Ibadah.” dan palet visual berstatus PROPOSED hingga disetujui melalui review desain. Branding tidak boleh mengubah kebutuhan fungsional, sumber agama, atau ketentuan integritas data.


## 12. Persyaratan desain UI, responsivitas, motion, dan banner (v1.2.0)

### 12.1 Acuan desain yang wajib

Tujuh gambar dalam `references/ui/` menjadi referensi visual utama. Struktur dan hierarki halaman Home, Quran Reader, Belajar, Dakwah, Ibadah, Tasbih, dan Admin Dashboard harus mengikuti `UI_REFERENCE_SPEC.md`. Ketidaksamaan hanya boleh terjadi bila diperlukan untuk reflow responsif, aksesibilitas, keamanan, atau keterbatasan teknis yang dijelaskan.

### 12.2 Functional requirements — Banner Beranda

- **FR-HOME-001:** Home wajib menampilkan hero banner bergambar pada bagian atas sesuai referensi.
- **FR-HOME-002:** Admin berwenang dapat membuat, mengubah, mengganti gambar, mengatur teks/CTA, mengubah urutan, menjadwalkan, publish, dan archive banner.
- **FR-HOME-003:** Banner publik hanya mengambil status published dan periode aktif.
- **FR-HOME-004:** Sistem mendukung varian gambar mobile dan desktop atau strategi responsive source set.
- **FR-HOME-005:** Sistem menampilkan fallback brand yang disetujui bila data banner tidak tersedia/gagal dimuat; admin diberi peringatan.
- **FR-HOME-006:** Setiap gambar banner published memiliki alt text, hak penggunaan yang jelas, serta lolos validasi file.
- **FR-HOME-007:** Perubahan banner dari admin terlihat di Home tanpa perubahan source code/deployment frontend setelah cache invalidation yang benar.

### 12.3 Non-functional requirements — Layout

- **NFR-UI-001:** Public dan admin memiliki layout berbeda yang disesuaikan untuk mobile, tablet, dan desktop.
- **NFR-UI-002:** UI mobile tidak boleh memiliki horizontal page scroll atau nested horizontal scroll pada rentang viewport yang ditetapkan dalam `RESPONSIVE_LAYOUT_SPEC.md`.
- **NFR-UI-003:** Layout tetap berfungsi mulai lebar 320 px; tidak boleh menyembunyikan konten penting untuk menghilangkan overflow.
- **NFR-UI-004:** Browser zoom tetap aktif; jangan mengunci zoom melalui viewport meta.
- **NFR-UI-005:** Tabel admin reflow menjadi card/list pada mobile.
- **NFR-UI-006:** Semua gambar, teks Arab, tombol, dan navigasi tetap berada di dalam viewport dan dapat diakses.

### 12.4 Non-functional requirements — Motion

- **NFR-MOTION-001:** Halaman utama memakai animasi transisi route, scroll reveal, dan micro-interactions sesuai `MOTION_DESIGN_SPEC.md`.
- **NFR-MOTION-002:** Motion tidak menghambat input, tilawah, navigasi browser, atau interaksi tasbih.
- **NFR-MOTION-003:** `prefers-reduced-motion` dihormati.
- **NFR-MOTION-004:** Animasi tidak boleh menyebabkan horizontal overflow, layout shift yang mengganggu, atau penurunan performa nyata pada perangkat menengah.
- **NFR-MOTION-005:** Konten tetap terlihat bila IntersectionObserver/animasi gagal.

### 12.5 Acceptance criteria tambahan

- Setiap halaman cocok secara visual dengan referensi yang sesuai.
- Home menampilkan image banner yang dapat diganti dari Admin.
- Tidak ada horizontal overflow pada lebar 320, 344, 360, 375, 390, 393, 414, 430, 480, 768, 820, 1024, 1280, 1440 dan 1920 px.
- Desktop dan mobile dinilai sebagai layout berbeda yang konsisten, bukan satu layout yang diskalakan.
- Animasi route, scroll, hero, card, audio, tasbih dan dashboard mengikuti spesifikasi motion.
- Pengujian reduced motion dan browser Back/Forward lulus.
