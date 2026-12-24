# Quran Data Validation Specification

## 1. Tujuan

Menjaga integritas data Al-Qur'an pada proses pengambilan, normalisasi, penyimpanan sementara, rendering, navigasi dan validasi. Sistem boleh menolak data yang meragukan, tetapi tidak boleh memperbaiki atau mengarang teks religius.

## 2. Identitas dan struktur

Identitas ayat direpresentasikan dengan `surah_number` (integer 1–114) dan `ayah_number` (integer dalam rentang surat tersebut). Metadata edisi mushaf (halaman, baris, posisi) bukan bagian dari identitas ayat. Pemetaan MSI disimpan sebagai relasi edisi terpisah.

## 3. Validasi metadata surat

- Tepat 114 nomor unik tersedia sebelum katalog dinyatakan lengkap.
- Nomor surat berurutan 1–114.
- `namaLatin` tidak boleh kosong.
- `jumlahAyat` harus integer positif.
- Nama tidak menjadi unique identifier; slug adalah URL internal stabil.
- Perubahan metadata provider dicatat dan dibandingkan saat kontrak berubah.
- Jumlah ayat per surat tidak di-hardcode dari ingatan; gunakan data provider tervalidasi dan/atau sumber otoritatif lain untuk cross-check.

## 4. Validasi ayat

Setiap detail surat diperiksa:
- Nomor ayat berurutan sesuai jumlah ayat yang dilaporkan.
- Tidak ada nomor duplikat atau hilang.
- Jumlah item ayat konsisten dengan `jumlahAyat`, kecuali kontrak provider menjelaskan hal lain.
- Teks Arab tidak null/kosong.
- Karakter Arab, harakat, tanda waqaf, dan karakter khusus tidak dihapus oleh normalisasi.
- Teks Latin dan terjemahan merupakan field terpisah; field yang tidak tersedia tidak dibuat-buat.
- Sanitasi HTML tidak boleh mengubah isi teks; tampilkan sebagai text node.
- Unicode normalization harus diuji hati-hati; jangan mengubah bentuk atau urutan karakter Qur'an.

## 5. Terjemahan dan tafsir

- Catat sumber/edisi/penerbit, bahasa, versi dan hak penggunaan bila tersedia.
- Jangan gabungkan terjemahan dengan teks Arab.
- Tafsir adalah konten penjelasan tersendiri, bukan bagian ayat.
- Jika tafsir tidak tersedia, tampilkan “belum tersedia”; jangan membuat ringkasan AI.
- Perubahan versi terjemahan/tafsir dicatat, tidak ditimpa tanpa jejak.

## 6. Audio

- `audio` per ayat dan `audioFull` adalah struktur terpisah.
- Validasi format map qari ID dari response aktual.
- Mapping ID qari ke nama harus diverifikasi; jangan menyamakan berdasarkan urutan daftar.
- Pastikan URL HTTPS, hostname diizinkan, dan content-type sesuai.
- Audio tidak diunduh otomatis; persistensi/offline ditutup sampai hak audio jelas.
- Audio gagal tidak boleh mengganggu tampilan teks.

## 7. Mushaf Standar Indonesia (MSI)

Target produk adalah MSI tipe Usmani. Sebelum mode halaman aktif, pastikan:
1. Dataset secara eksplisit menyatakan edisi MSI dan jenis rasm.
2. Sumber, penerbit, versi, dan lisensi tercatat.
3. Jumlah halaman/baris berasal dari spesifikasi dataset, bukan asumsi.
4. Setiap ayat terpetakan ke halaman/baris menurut aturan data sumber.
5. Ayat awal/akhir halaman dan batas halaman diuji manual.
6. Font yang dipakai sesuai dataset dan berlisensi web embedding.
7. RTL, tanda waqaf, basmalah, sajdah, dan simbol khusus diuji.
8. Sampel diverifikasi reviewer yang memahami standar mushaf.
9. Tidak ada substitusi mapping Mushaf Madinah.

Jika syarat gagal, fitur halaman MSI tetap nonaktif. Mode daftar ayat terus menjadi baseline.

## 8. Mode baca dan posisi

State pembaca minimal memiliki `surah_number`, `ayah_number`, `reader_mode`. Saat berpindah mode, identitas surat/ayat tetap; scroll target dihitung ulang sesuai layout. Jika ayat tidak ditemukan pada mapping edisi, tetap buka daftar ayat. URL dan browser Back tidak boleh rusak.

## 9. Strategi verifikasi kualitas

- Contract validation otomatis terhadap fixture.
- Cross-check seluruh 114 surat dan semua nomor ayat dengan sumber pembanding yang diizinkan.
- Sampling manual karakter/harakat pada beberapa perangkat/browser.
- Visual QA font, pemenggalan, RTL.
- Regression test saat versi API berubah.
- Checksum dataset hanya jika metode dan hak penyimpanannya diperbolehkan.

## 10. Kesalahan yang memblokir rilis

Teks Arab terpotong/berubah/tertukar; nomor surat/ayat salah; duplikasi/ayat hilang; terjemahan/tafsir salah mapping; audio qari salah; mapping halaman MSI berasal dari Mushaf Madinah atau tidak tervalidasi; data tanpa izin di-cache offline/didistribusikan.

## 11. Larangan AI

AI coding assistant tidak boleh membuat, merekonstruksi, mengoreksi, melengkapi, menormalisasi isi, atau menerjemahkan teks Al-Qur'an. AI boleh membantu menulis validator, tetapi data harus bersumber dari provider/sumber sah dan review manusia.

---
**Versi:** 1.0 · **Tanggal:** 19 Desember 2026.
