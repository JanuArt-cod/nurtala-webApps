# Product Documentation

## 1. Identitas produk

**Nama brand:** NURTALA  
**Nama deskriptif proyek:** Al-Qur'an Digital & Dakwah  
**Jenis:** Platform Digital Islami berbasis Web App dan Progressive Web App (PWA)  
**Tagline rekomendasi:** “Cahaya Ilmu, Teman Ibadah.” (PROPOSED)  
**Status:** Definisi produk untuk pengembangan MVP; identitas brand diatur pada `BRAND_GUIDELINES.md`.

NURTALA menggabungkan sarana membaca Al-Qur'an, pembelajaran bacaan/hafalan, kebutuhan ibadah harian, konten dakwah, serta pengelolaan konten oleh admin. Al-Qur'an adalah fungsi inti; empat pilar lain memperluas manfaat tanpa menggeser fokus tersebut.

## 2. Visi, misi, dan nilai

**Visi:** membangun platform digital Islami yang mudah diakses, nyaman digunakan, informatif, dan membantu umat Islam meningkatkan interaksi dengan Al-Qur'an serta mendukung kegiatan ibadah dan pembelajaran Islam.

**Misi produk:**
- Menyediakan pengalaman membaca Al-Qur'an yang jelas, konsisten, dan dapat dipercaya.
- Membantu pengguna membangun kebiasaan membaca dan menghafal secara mandiri.
- Menyediakan alat bantu ibadah yang praktis dan transparan mengenai sumber datanya.
- Menyajikan materi dakwah yang memiliki referensi dan proses editorial.
- Memudahkan admin mengelola konten dengan jejak audit.

**Nilai:** integritas teks dan sumber, keterbukaan, privasi, aksesibilitas, kesederhanaan, dan kesinambungan.

## 3. Lima pilar resmi

### 3.1 Al-Qur'an Digital

Mencakup katalog 114 surat, detail surat dan ayat, teks Arab, terjemahan Indonesia, tafsir bila tersedia, audio murottal, pencarian surat/ayat, bookmark, terakhir dibaca, dan navigasi surat/juz/ayat. Mode daftar ayat adalah baseline. Mode halaman Mushaf MSI merupakan fitur bersyarat pada data pemetaan halaman/baris dan font yang sah serta tervalidasi. Mushaf Madinah tidak boleh diperlakukan sebagai MSI.

Posisi baca disimpan lokal; perpindahan mode mempertahankan surat dan ayat; URL setiap surat unik; riwayat Back mengikuti browser.

### 3.2 Pembelajaran Al-Qur'an

MVP menyediakan latihan hafalan dengan sembunyikan/tampilkan ayat, pengulangan manual, status hafalan, target bacaan harian, target khatam, dan statistik dasar. Progres bersifat lokal pada perangkat. Sistem tidak boleh mengklaim pengukuran kualitas tajwid atau pengenalan suara.

### 3.3 Ibadah Harian

MVP menyediakan jadwal salat, imsak, doa harian, zikir, tasbih digital, dan kalender Hijriah. Jadwal salat harus menampilkan wilayah dan sumber. Imsakiyah Ramadhan dibedakan dari jadwal salat sepanjang tahun. Sumber kalender Hijriah dan kebijakan penyesuaian tanggal masih perlu dipastikan.

### 3.4 Dakwah Islam Digital

MVP menyediakan artikel, hadis dengan referensi, informasi kajian, konten edukasi Islam, kategori, pencarian, dan berbagi konten. Konten dikelola melalui status draft/published/archived dan memiliki atribusi atau sumber yang dapat ditelusuri.

### 3.5 Panel Admin

MVP meliputi autentikasi, dashboard, manajemen artikel/hadis/kajian, kategori/tag, referensi sumber, pengaturan aplikasi, pengguna dan hak akses, serta audit log aktivitas. Perubahan penting dicatat; audit log tidak dapat diedit melalui antarmuka normal.

## 4. Sasaran pengguna dan kebutuhan

| Segmen | Kebutuhan inti | Keberhasilan |
|---|---|---|
| Pembaca Al-Qur'an | Menemukan surat/ayat dan membaca tanpa hambatan | Surat terbuka pada URL konsisten dan posisi baca dapat dipulihkan |
| Penghafal/pelajar | Mengulang ayat dan melacak progres | Status dan target tersimpan di perangkat |
| Pengguna ibadah | Mengetahui jadwal dan mengakses doa/zikir | Lokasi, tanggal, sumber, dan kondisi data jelas |
| Pembaca dakwah | Menemukan materi terpercaya | Konten memiliki kategori dan sumber yang bisa diperiksa |
| Admin/editor | Mengelola materi dan publikasi | CRUD, hak akses, dan audit bekerja |

## 5. Platform dan prinsip teknis

- Laravel sebagai backend.
- Vue.js sebagai frontend.
- Inertia.js untuk alur aplikasi server/client.
- MySQL sebagai database server.
- PWA dengan Service Worker, Cache Storage, dan IndexedDB.
- Mobile-first; tetap mendukung desktop.
- Versi framework/runtime/package ditentukan melalui audit environment.
- Publik tidak wajib login; admin wajib autentikasi.

## 6. Prinsip data

**Data server:** akun admin, role/permission, konten editorial, kategori/tag, referensi, konfigurasi, dan audit log.

**Data lokal:** bookmark, posisi terakhir dibaca, target, progres hafalan, preferensi baca, dan statistik lokal.

**Data provider:** teks, terjemahan, tafsir, audio, doa, dan jadwal dari layanan eksternal. Data provider tidak otomatis menjadi hak milik aplikasi. Cache, retensi, distribusi ulang, dan offline mengikuti ketentuan sumber yang telah diverifikasi.

**Identitas ayat vs edisi mushaf:** identitas ayat menggunakan nomor surat dan nomor ayat. Pemetaan halaman/baris adalah data edisi mushaf terpisah dan tidak boleh diturunkan dari layout Mushaf Madinah.

## 7. Lingkup MVP dan batas pasca-MVP

MVP harus menjalankan fungsi dasar pada kelima pilar. Fitur lanjutan yang ditunda termasuk akun pengguna publik, sinkronisasi multi-device, multi-mushaf, multi-qari lanjutan, unduhan audio offline penuh, analisis hafalan AI/pengenalan suara, komunitas/komentar, live streaming, pengingat lanjutan, dan personalisasi lanjutan.

Ketergantungan sumber yang belum jelas (misalnya hak cache penuh untuk pencarian seluruh ayat, pemetaan MSI, dan kalender Hijriah) harus diperlakukan sebagai gerbang verifikasi, bukan diisi dengan asumsi.

## 8. Prinsip pengalaman

- Baca dahulu: antarmuka pembaca memprioritaskan teks Arab dan kontrol baca.
- Hindari gangguan visual yang tidak mendukung tugas utama.
- Sediakan keadaan loading, kosong, gagal, offline, dan data usang.
- Kontrol audio tidak boleh memulai unduhan massal otomatis.
- Jangan memaksa pembuatan akun untuk aktivitas pembaca.
- Konten agama yang dipublikasikan harus memiliki sumber dan proses peninjauan.

## 9. Ukuran keberhasilan produk

Metrik MVP yang dapat dihitung tanpa mengumpulkan data pribadi berlebihan:
- Persentase alur inti yang lulus acceptance test.
- Keberhasilan membuka surat dan memulihkan posisi baca.
- Keberhasilan menyimpan dan memulihkan data lokal.
- Keberhasilan fungsi utama dalam kondisi offline yang direncanakan.
- Persentase konten publik yang memiliki sumber dan metadata lengkap.
- Jumlah kesalahan integritas data Al-Qur'an pada validasi (target rilis: nol).
- Ketersediaan dashboard/admin CRUD dan audit log.

Metrik penggunaan agregat hanya boleh diterapkan setelah dasar privasi, kebutuhan, dan retensi disetujui.

## 10. Asumsi dan hal pending

- EQuran.id v2 adalah sumber awal, bukan jaminan hak redistribusi.
- Ketersediaan teks/terjemahan/tafsir/audio dapat berubah dan harus diperiksa.
- Pemetaan MSI dan font MSI belum dianggap tersedia.
- Pencarian seluruh ayat membutuhkan sumber/strategi indeks yang legal dan tidak membebani API.
- Sumber kalender Hijriah dan kebijakan otoritatif perlu ditetapkan.
- Kategori dan struktur konten dakwah dapat disempurnakan setelah audit kebutuhan editorial.

---
**Versi dokumentasi:** 1.0 · **Tanggal:** 19 Desember 2026 · **Status:** Pedoman rancangan.


## 11. Identitas brand

NURTALA adalah nama brand yang dipilih untuk ditampilkan kepada pengguna. “Al-Qur'an Digital & Dakwah” tetap digunakan sebagai nama deskriptif proyek. Pernyataan positioning, karakter, pesan, suara bahasa, konsep logo, palet warna, dan checklist aset dijelaskan dalam `BRAND_GUIDELINES.md`. Tagline dan arah visual pada dokumen tersebut masih berstatus PROPOSED sampai divalidasi melalui desain/prototype. Pemeriksaan merek dagang, domain, dan akun media sosial belum dinyatakan selesai.


## 12. Arah UI yang menjadi acuan produk (v1.2.0)

NURTALA menggunakan arah **Modern Islamic Lifestyle** berdasarkan tujuh gambar acuan dari product owner yang disimpan di `references/ui/`. Beranda, Quran Reader, Belajar, Dakwah, Ibadah, Tasbih, dan Admin Dashboard harus mengikuti struktur visual pada `UI_REFERENCE_SPEC.md`.

Public dan admin memiliki layout berbeda untuk mobile/tablet/desktop. Pada mobile, tidak boleh ada horizontal page scroll maupun nested horizontal scroll mulai lebar 320 px; browser zoom tetap diizinkan. Detail ada pada `RESPONSIVE_LAYOUT_SPEC.md`.

Animasi scroll reveal, route transition, hero cross-fade, card micro-interactions, audio transition, tasbih feedback dan interaksi dashboard menjadi bagian pengalaman produk, dengan prinsip performa dan reduced-motion pada `MOTION_DESIGN_SPEC.md`.

Hero image banner pada Home adalah fitur wajib dan dikelola dinamis melalui admin. Pengelolaan konten, jadwal, media, CTA, alt text dan fallback berada pada `HOME_BANNER_MANAGEMENT_SPEC.md`.
