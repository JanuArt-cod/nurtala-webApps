# Data Source Specification

## 1. Tujuan dan prinsip

Dokumen ini menginventarisasi sumber data, tujuan penggunaan, kebijakan penyimpanan, dan status verifikasinya. Satu provider dapat mempunyai ketentuan berbeda antarjenis konten.

1. Ketersediaan endpoint tidak sama dengan lisensi menampilkan, menyimpan, mengunduh, atau mendistribusikan data.
2. Catat sumber dan atribusi pada level dataset/konten.
3. Jangan menganggap teks, terjemahan, tafsir, audio, doa, jadwal, font, dan pemetaan mushaf memiliki lisensi sama.
4. Jangan mengubah teks Al-Qur'an menggunakan AI, auto-correct, transliterasi otomatis, atau transformasi yang mengubah isi.
5. Jika hak atau bentuk data tidak pasti, tandai `PENDING VERIFICATION` dan jangan aktifkan operasi yang membutuhkan kepastian.

## 2. Sumber utama awal: EQuran.id

**Al-Qur'an API v2:** `https://equran.id/api/v2`  
**Dokumentasi:** `https://equran.id/apidev/v2`  
**Overview:** `https://equran.id/apidev/overview`

Dokumentasi v2 yang diperiksa menyebut sumber data Al-Qur'an dari Kementerian Agama RI dan endpoint `GET /api/v2/surat`, `GET /api/v2/surat/{id}`, serta `GET /api/v2/tafsir/{id}`. Respons memakai wrapper `code`, `message`, `data`. Detail surat memiliki metadata seperti `nomor`, `namaLatin`, `jumlahAyat`, array `ayat`, teks Arab/Latin/Indonesia, audio per ayat, dan `audioFull` untuk audio surat penuh. Struktur wajib divalidasi melalui request aktual sebelum DTO dianggap final.

### 2.1 Hak penggunaan menurut Terms yang diperiksa

Terms of Service yang terlihat berlaku sejak 15 Juni 2025, versi 1.0. Halaman itu menyebut:
- Penggunaan pribadi dan edukasi diizinkan.
- Berbagi konten dengan mencantumkan sumber EQuran.id diizinkan.
- API boleh digunakan untuk pengembangan aplikasi.
- API gratis untuk penggunaan wajar; terdapat rate limiting dan akses dapat dibatasi jika disalahgunakan.
- Data yang diperoleh tidak boleh dijual atau diperjualbelikan.
- Teks Al-Qur'an disebut bebas digunakan; terjemahan, tafsir, audio, dan fitur aplikasi EQuran.id disebut dilindungi hak cipta dan penggunaannya harus sesuai ketentuan.

**Interpretasi konservatif proyek:** atribusi EQuran.id wajib disiapkan; larangan penjualan data dipatuhi; terjemahan/tafsir/audio diperlakukan sebagai materi berhak cipta; tidak ada asumsi hak permanen, redistribusi, mirror, download, atau offline. Minta klarifikasi tertulis bila model penggunaan produk tidak jelas. Ketentuan dapat berubah; periksa ulang sebelum rilis.

## 3. Sumber layanan EQuran terpisah

| Data | Dokumentasi | Base URL / endpoint terdokumentasi | Catatan |
|---|---|---|---|
| Doa & zikir | `https://equran.id/apidev/doa` | `https://equran.id/api/doa`; GET `/api/doa`, GET `/api/doa/{id}` | Filter query `grup`, `tag`; detail struktur wajib dicek pada response aktual |
| Jadwal salat | `https://equran.id/apidev/shalat` | `https://equran.id/api/v2/shalat`; GET `/provinsi`, GET `/kabkota?provinsi=...`, GET root dengan `provinsi`, `kabkota`, `bulan`, `tahun` | GET adalah metode integrasi baru; POST deprecated dan dijadwalkan nonaktif 31 Januari 2027 |
| Imsakiyah Ramadhan | `https://equran.id/apidev/imsakiyah` | `https://equran.id/api/v2/imsakiyah`; GET `/provinsi`, GET `/kabkota`, GET root dengan `provinsi`, `kabkota` | Khusus Ramadhan; bukan pengganti jadwal salat sepanjang tahun |

Doa API menggunakan format respons yang dideskripsikan overview sebagai `status/data`; jangan paksakan wrapper Quran v2. Jadwal salat/imsakiyah memakai wrapper `code/message/data` menurut dokumentasi masing-masing.

## 4. Data Mushaf MSI

Target produk: Mushaf Standar Indonesia (MSI), tipe Usmani. Belum ada bukti terverifikasi bahwa EQuran API menyediakan pemetaan halaman/baris MSI atau font MSI yang boleh digunakan/disalin.

Sebelum mode halaman MSI diaktifkan, wajib memperoleh:
- Sumber dataset resmi/tepercaya dan versi edisi.
- Definisi halaman, baris, rentang ayat, tanda waqaf/ornamen yang relevan.
- Identitas font, lisensi, redistribusi web, embedding, dan penggunaan offline.
- Cara pemetaan ayat ke halaman/baris.
- Bukti validasi silang dan prosedur koreksi.

Mushaf Madinah tidak boleh digunakan sebagai substitusi MSI. Jika sumber MSI belum tersedia, mode daftar ayat tetap menjadi baseline yang berjalan.

## 5. Kalender Hijriah

Tidak ada endpoint kalender Hijriah tahunan yang dipastikan dalam kontrak Quran v2, doa, jadwal salat, atau imsakiyah yang ditinjau. Response imsakiyah dapat membawa label Hijriah untuk Ramadhan, tetapi itu tidak membuktikan adanya API kalender harian sepanjang tahun.

**PENDING VERIFICATION:** pilih provider/metode; tentukan apakah menggunakan kalender tabular, hisab lokal, atau penetapan otoritas setempat; putuskan penyesuaian tanggal lokal; tampilkan metode dan disclaimer.

## 6. Pencarian ayat

Dokumentasi endpoint Quran v2 yang diverifikasi tidak memperlihatkan endpoint pencarian teks ayat full-corpus. Endpoint daftar surat/detail surat/tafsir bukan endpoint search. Karena itu:
- Pencarian surat dapat berjalan pada metadata daftar surat.
- Pencarian ayat full-corpus memerlukan indeks/corpus yang sumber, hak pemrosesan, cache, dan distribusinya jelas.
- Jangan memanggil 114 endpoint secara berlebihan tanpa memastikan kebijakan provider dan mekanisme pemuatan yang disetujui.
- Jangan mengklaim full-corpus search selesai bila hanya mencari pada surat yang sedang terbuka.

## 7. Sumber konten dakwah

Artikel, kajian, dan edukasi dapat berupa konten original tim editorial atau materi pihak ketiga berlisensi. Hadis wajib mencatat sumber kitab/kompilasi dan metadata rujukan. Setiap item sebaiknya memiliki judul/jenis sumber, penulis/penerbit/perawi bila tersedia, URL atau identifikasi buku/kitab/nomor, tanggal akses, catatan lisensi/izin dan atribusi, status verifikasi, serta reviewer. Konten dengan sumber meragukan tidak boleh diterbitkan sebagai fakta agama.

## 8. Data audio dan font Arab

Audio bersumber eksternal; streaming hanya setelah hak penggunaan dan atribusi dipastikan. Jangan mengambil file ke server/CDN, membuat download button, atau menyimpan di Cache Storage/IndexedDB sebelum izin jelas. Validasi HTTPS, hostname, content-type, dan tangani URL gagal.

Font Arab harus memiliki lisensi untuk web embedding dan penggunaan aplikasi. Jangan mengemas ulang font dari situs pihak ketiga tanpa lisensi. Catat nama, versi, lisensi, sumber, bentuk penggunaan, dan atribusi.

## 9. Freshness, attribution, retention

Setiap sumber wajib memiliki `retrieval_method`, endpoint, `retrieved_at`, `expires_at`, `allowed_cache_location` (memory/server/browser/none), `allowed_retention`, `offline_allowed`, `redistribution_allowed`, `attribution_text`, dan `license_review_status`.

Sampai hak dikonfirmasi, jangan menjadikan data cache sebagai arsip permanen. Gunakan data sesaat dan cache minimum sesuai dokumentasi teknis serta izin yang berlaku.

## 10. Jadwal review sumber

Periksa ulang Terms dan dokumentasi sebelum integrasi pertama, sebelum rilis MVP, sebelum mengaktifkan cache/offline/unduhan, ketika endpoint berubah, dan secara berkala saat pemeliharaan.

---
**Versi:** 1.0 · **Tanggal pemeriksaan:** 19 Desember 2026 · **Status:** beberapa hak penggunaan masih pending.
