# Decision Log

Dokumen ini memisahkan keputusan final dari usulan dan hal yang belum diverifikasi. Keputusan tidak boleh diubah diam-diam.

## 1. Keputusan final (DECIDED)

| ID | Keputusan | Konsekuensi |
|---|---|---|
| D-001 | Nama brand produk: NURTALA; “Al-Qur'an Digital & Dakwah” menjadi nama deskriptif proyek | NURTALA tampil pada antarmuka publik, PWA, dan materi brand; nama deskriptif dipertahankan untuk konteks proyek/dokumentasi |
| D-002 | Lima pilar wajib: Al-Qur'an Digital, Pembelajaran Al-Qur'an, Ibadah Harian, Dakwah Islam Digital, Panel Admin | Semua berfungsi pada MVP, bukan placeholder |
| D-003 | Backend Laravel | Versi setelah audit environment |
| D-004 | Frontend Vue.js | Versi/package setelah audit |
| D-005 | Integrasi Inertia.js | Ikuti struktur proyek aktual |
| D-006 | Database MySQL | Audit schema existing sebelum migration |
| D-007 | Web App + PWA, mobile-first dan desktop-supported | Responsive design |
| D-008 | Publik tidak wajib login; admin wajib autentikasi | Tidak ada akun pembaca pada MVP |
| D-009 | Bookmark, last read, target, progres hafalan, statistik dasar disimpan lokal | IndexedDB atau mekanisme setara; belum sync multi-device |
| D-010 | Target mushaf: MSI tipe Usmani | Jangan menyamakan dengan Mushaf Madinah |
| D-011 | Identitas ayat dipisah dari mapping halaman/baris | Data edisi mushaf domain terpisah |
| D-012 | Daftar ayat adalah baseline | Pembaca tetap berjalan meski mode halaman belum tersedia |
| D-013 | Halaman MSI hanya aktif setelah mapping dan font tervalidasi | Tidak boleh membuat mapping asumsi |
| D-014 | Mode daftar dan halaman mempertahankan posisi ayat | State memakai identitas surat/ayat |
| D-015 | URL detail surat unik, contoh `/quran/surah/yasin` | Deep-link dan browser Back benar |
| D-016 | EQuran.id API v2 sumber integrasi awal Al-Qur'an | Adapter, verifikasi kontrak dan hak |
| D-017 | Audio tidak diunduh otomatis | Streaming dahulu; offline menunggu clearance |
| D-018 | Fitur pasca-MVP ditunda | Tidak masuk scope tanpa keputusan baru |

### Keputusan/arah identitas brand terkait

- Nama brand NURTALA dipilih oleh product owner pada 19 Desember 2026.
- Nama NURTALA adalah nama kreasi brand; jangan mengklaimnya sebagai kata Arab atau memberinya arti leksikal Arab.
- Tagline “Cahaya Ilmu, Teman Ibadah.”, deskripsi “Platform Digital Islami”, palet warna, dan konsep logo buku/cahaya merupakan rekomendasi awal yang berstatus PROPOSED.
- Rincian identitas brand berada pada `BRAND_GUIDELINES.md`.

## 2. Temuan hasil verifikasi eksternal

- EQuran.id v2 mendokumentasikan GET `/api/v2/surat`, `/api/v2/surat/{id}`, `/api/v2/tafsir/{id}` pada base URL `https://equran.id/api/v2`.
- Quran v2 menggunakan wrapper `code/message/data`.
- Terms yang terlihat berlaku 15 Juni 2025, versi 1.0; penggunaan API disebut wajar, rate limiting diberlakukan, data tidak boleh dijual, dan terjemahan/tafsir/audio dilindungi hak cipta.
- API Doa merupakan layanan terpisah `https://equran.id/api/doa`.
- Jadwal salat memakai GET pada dokumentasi terbaru; POST dijadwalkan nonaktif 31 Januari 2027.
- Imsakiyah Ramadhan merupakan layanan terpisah.

Temuan dapat berubah; periksa ulang sebelum rilis.

## 3. Pending Decisions (PENDING VERIFICATION)

| ID | Pertanyaan | Dampak | Owner disarankan |
|---|---|---|---|
| P-001 | Batas cache API dan retensi per tipe konten | Server/browser cache dan offline | Product + source reviewer |
| P-002 | Izin/atribusi terjemahan Indonesia | Konten pembaca | Product + source reviewer |
| P-003 | Izin/cakupan tafsir | Tampilan/cache tafsir | Product + source reviewer |
| P-004 | Hak streaming/cache/download audio | Player/PWA | Product + source reviewer |
| P-005 | Izin corpus search seluruh ayat | Pencarian full-corpus | Architect + source reviewer |
| P-006 | Dataset pemetaan MSI halaman/baris | Mode halaman Mushaf | Product + reviewer Mushaf |
| P-007 | Font MSI dan lisensi embedding | Rendering Mushaf | UI + source reviewer |
| P-008 | Metode/sumber kalender Hijriah | Akurasi tanggal | Product |
| P-009 | Lokasi jadwal: manual/GPS opsional | Privasi dan UX | Product |
| P-010 | Role admin/editor/reviewer dan izin detail | RBAC | Product + admin owner |
| P-011 | Retensi audit log dan backup | Operasional/privasi | Product + ops |
| P-012 | Versi runtime/framework/package | Kompatibilitas | Developer setelah audit |
| P-013 | SSR/prerender pada hosting | Crawlability | Architect setelah audit |
| P-014 | Ketersediaan merek NURTALA, variasi bunyi/ejaan, domain, dan akun sosial | Risiko konflik merek dan identitas digital | Product owner; telusuri PDKI/PANDI dan registrar |
| P-015 | Persetujuan tagline, palet warna, dan konsep logo | Konsistensi tampilan publik | Product owner + UI designer |

## 4. Proposal teknis (PROPOSED)

- Provider adapter per domain API.
- Laravel sebagai application boundary untuk normalisasi, throttling dan cache yang sah.
- IndexedDB versioned untuk data lokal.
- Admin RBAC deny-by-default.
- Konten publik memakai draft/published/archived dan sumber tertaut.

Proposal baru menjadi implementasi setelah audit dan persetujuan teknis.

## 5. Prosedur mengubah keputusan

1. Catat kebutuhan/masalah.
2. Jelaskan dampak pada lima pilar, data, keamanan, lisensi, biaya dan kompatibilitas.
3. Bandingkan alternatif.
4. Minta persetujuan product owner.
5. Buat ID keputusan baru atau revisi dengan alasan/tanggal; jangan hilangkan jejak lama.
6. Perbarui PRD, architecture, ERD, roadmap, progress dan changelog.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 6. Keputusan UI/UX dan responsivitas (ditambahkan v1.2.0)

| ID | Keputusan | Konsekuensi |
|---|---|---|
| D-019 | Tujuh gambar UI yang dilampirkan product owner menjadi referensi visual utama NURTALA | Struktur, hierarki dan visual tiap halaman wajib mengikuti `UI_REFERENCE_SPEC.md`; bukan desain generik |
| D-020 | NURTALA wajib mempunyai layout public mobile dan desktop serta layout admin yang terpisah | Breakpoint/reflow mengikuti `RESPONSIVE_LAYOUT_SPEC.md`; screenshot admin menjadi referensi desktop utama |
| D-021 | Tidak boleh ada horizontal page scroll maupun nested horizontal scroll pada UI mobile mulai lebar 320 px | Tabel/tab/konten harus reflow; zoom browser tetap diizinkan |
| D-022 | Hero image banner Home wajib dan harus dinamis dikelola melalui Panel Admin | Data banner bukan file hardcoded; ada upload, urutan, jadwal/status, alt text, CTA, audit dan fallback |
| D-023 | Motion kaya dan halus menjadi bagian pengalaman NURTALA | Route transition, scroll reveal, hero fade, micro-interaction dan reduced-motion wajib mengikuti `MOTION_DESIGN_SPEC.md` |
| D-024 | Gambar referensi disertakan dalam paket dokumentasi | `references/ui/` adalah aset acuan resmi; konten contoh tidak dianggap data produksi |

### Status detail visual

Arah desain yang ditetapkan: **Modern Islamic Lifestyle** dengan dominasi emerald/teal, warm white, gold accents, kartu rounded, ikon fitur berwarna, ornamen Islami terukur. Token warna adalah PROPOSED FOR DESIGN VALIDATION dan harus diuji kontras. Layout halaman dan urutan komponennya mengikuti screenshot user. Detail desktop publik yang tidak memiliki screenshot merupakan responsive adaptation yang setia, bukan desain ulang.

### Clarification tentang “tidak bisa digeser ke samping”

Keputusan D-021 mengunci scroll halaman/konten ke arah vertikal pada mobile dan mencegah overflow horizontal. Keputusan ini tidak melarang pinch-zoom browser, demi aksesibilitas. Carousel banner tidak membutuhkan swipe horizontal; kontrol dot/tombol dan cross-fade disediakan.
