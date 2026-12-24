# Content Governance Specification

## 1. Tujuan

Menetapkan proses editorial untuk artikel, hadis, kajian, konten edukasi, kategori, tag dan referensi. Konten dakwah harus dapat ditelusuri sumbernya dan tidak boleh dipublikasikan hanya karena dihasilkan/diringkas AI.

## 2. Tipe konten

### Artikel
Field minimum: judul, slug, ringkasan, isi, penulis, kategori, status, tanggal publikasi, sumber/atribusi bila mengutip atau mengadaptasi materi.

### Hadis
Field yang dianjurkan: matan Arab, terjemahan, transliterasi bila relevan, perawi, nama kitab/koleksi, nomor/penanda lokasi, derajat/status penilaian bila tersedia dari sumber tepercaya, catatan editor, referensi. Jangan menciptakan nomor hadis, sanad, derajat atau atribusi.

### Kajian
Field minimum: judul, deskripsi, pemateri, penyelenggara, tanggal/waktu, zona waktu, lokasi/tautan, status, kategori, dan info pendaftaran bila tersedia.

### Edukasi Islam
Dapat berupa panduan, infografik atau materi belajar. Klaim dari sumber luar perlu rujukan.

## 3. Status publikasi

- **Draft:** hanya author/reviewer/admin berizin.
- **Published:** tersedia untuk publik dan dapat masuk sitemap.
- **Archived:** tidak tampil sebagai konten aktif; tetap dapat diakses admin sesuai kebutuhan arsip.

Transisi status membutuhkan permission yang sesuai dan audit log.

## 4. Alur editorial

1. Author membuat draft.
2. Author menambahkan sumber dan metadata.
3. Reviewer memeriksa isi, kutipan, penulisan, tautan, sumber dan hak penggunaan.
4. Reviewer meminta revisi atau menyetujui.
5. Publisher mengubah status menjadi published.
6. Sistem mencatat aktor, waktu, entitas dan ringkasan perubahan.
7. Koreksi setelah publikasi dilakukan melalui revisi tercatat; jangan menghapus konteks perubahan penting.

Untuk MVP, satu admin dapat memegang beberapa permission, tetapi fungsi author/reviewer/publisher tetap dapat dipisahkan melalui RBAC tanpa memaksakan jumlah orang tertentu.

## 5. Aturan referensi

- Hadis tidak boleh published tanpa sumber yang cukup untuk ditelusuri.
- Kutipan ayat/hadis harus akurat dan tidak dipotong hingga mengubah maksud.
- Referensi eksternal menyimpan URL/identifikasi, tanggal akses, penerbit/penulis jika ada.
- Lisensi dan atribusi ditinjau saat memakai materi pihak ketiga.
- Jika sumber tidak dapat diverifikasi, tandai dan jangan publish.

## 6. Peran AI

AI boleh membantu draft bahasa, struktur, kelengkapan metadata atau proofreading non-substantif. AI tidak boleh menjadi otoritas tunggal untuk menetapkan keaslian hadis, derajat, tafsir, hukum agama, atau koreksi teks Al-Qur'an. Konten yang dibantu AI tetap harus ditinjau manusia dan memiliki sumber yang dapat ditelusuri.

## 7. Audit dan koreksi

Audit log mencatat create/update/publish/archive, perubahan sumber, dan perubahan status verifikasi. Konten yang dikoreksi setelah publikasi harus memiliki catatan internal alasan dan reviewer. Audit tidak dapat diubah melalui UI umum.

## 8. Moderasi dan hak penggunaan

Jangan memasukkan materi berhak cipta dari situs/buku lain tanpa izin atau dasar penggunaan yang sah. Jika ada laporan kesalahan, admin menandai konten untuk review, menahan publikasi jika risikonya tinggi, memeriksa sumber, memperbaiki dengan catatan, atau mengarsipkan.

---
**Versi:** 1.0 · **Tanggal:** 19 Desember 2026.
