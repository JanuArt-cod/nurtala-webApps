# UI_REFERENCE_SPEC.md — Spesifikasi Acuan Desain NURTALA

**Versi:** 1.0.0  
**Paket dokumentasi:** 1.2.0  
**Status:** Referensi visual utama ditetapkan oleh product owner pada 19 Desember 2026.

## 1. Tujuan dan otoritas referensi

Dokumen ini menetapkan tujuh gambar UI yang disertakan di `references/ui/` sebagai acuan visual utama untuk struktur layar, komposisi, hierarki, navigasi, kartu, dan karakter visual NURTALA. Developer dan AI coding wajib menggunakan gambar tersebut saat merancang ulang atau mengimplementasikan UI.

**Aturan utama:** jangan mengganti desain dengan template Islami generik, dashboard SaaS generik, atau interpretasi visual yang tidak mengikuti referensi. Perubahan hanya dilakukan untuk kebutuhan responsivitas, aksesibilitas, keterbacaan, keamanan, atau keterbatasan teknis, dan harus mempertahankan bahasa visual serta hierarki aslinya.

Gambar adalah referensi desain, **bukan sumber data produksi**, bukan bukti lisensi aset, dan bukan pembuktian bahwa contoh angka/klaim yang tertulis di dalamnya benar.

## 2. Daftar file referensi

| File di paket | Area | Viewport referensi | Peran |
|---|---|---|---|
| `references/ui/01-home-mobile.png` | Beranda | Mobile | Acuan utama Home publik, banner, pintasan, jadwal, progres, konten pilihan, bottom nav |
| `references/ui/02-quran-reader-mobile.png` | Al-Qur'an Digital | Mobile | Acuan detail surat, kartu ayat, terjemahan, bookmark, audio player bawah |
| `references/ui/03-learning-mobile.png` | Belajar Al-Qur'an | Mobile | Acuan header hijau, progres, lanjutkan materi, kurikulum, bottom nav |
| `references/ui/04-dakwah-mobile.webp` | Dakwah Digital | Mobile | Acuan hero editorial, tab kategori, hadis pilihan, daftar artikel/kajian |
| `references/ui/05-worship-mobile.webp` | Ibadah Harian | Mobile | Acuan jadwal salat/imsak, doa, tasbih, bottom nav |
| `references/ui/06-tasbih-mobile.webp` | Tasbih Digital | Mobile | Acuan layar penuh gelap, zikir Arab, hitungan emas, tombol hitung, aksi sesi |
| `references/ui/07-admin-dashboard-desktop.png` | Panel Admin | Desktop | Acuan sidebar, top bar, KPI cards, tabel moderasi, panel integritas |
| `references/ui/00-reference-overview.jpg` | Ringkasan | Gabungan | Kontak visual untuk review cepat; bukan pengganti gambar asli |

## 3. Ketentuan visual bersama

- Identitas dominan: emerald/dark green dan teal, permukaan warm white/ivory, aksen gold, teks hijau arang.
- Gunakan kartu rounded dengan border halus dan shadow lembut. Radius, shadow, dan spacing harus konsisten.
- Gunakan ikon sederhana yang jelas; warna ikon dapat berbeda per kategori, tetapi sistem ikon harus seragam.
- Motif Islami, ilustrasi tasbih, lengkungan, dan ornamen digunakan secukupnya. Hindari ornamen di belakang teks ayat.
- Judul, metadata, label, angka, teks Arab, dan terjemahan memiliki hierarki yang jelas.
- Header/hero berwarna emerald tetap menjadi identitas halaman; isi utama umumnya memakai permukaan warm white.
- Hindari kepadatan berlebihan, gradient/glow berlebihan, dan dekorasi yang mengganggu tugas utama.

## 4. Spesifikasi per layar

### 4.1 Beranda — `01-home-mobile.png`

Urutan visual wajib dipertahankan:

1. Header dengan identitas/profil/greeting dan tombol notifikasi.
2. **Hero banner gambar** di bagian atas, dominan emerald/teal, memuat label kecil, headline, CTA dan indikator slide.
3. Panel konten warm white dengan judul fitur utama.
4. Grid pintasan 3 kolom × 2 baris untuk Al-Qur'an, Tasbih, Doa, Hadis, Jadwal Salat, dan Belajar Al-Qur'an.
5. Kartu jadwal salat berwarna emerald/teal, menampilkan lokasi, tanggal dan waktu yang bersumber dinamis.
6. Kartu progres Al-Qur'an harian.
7. Bagian inspirasi/ilmu hari ini dengan kartu konten.
8. Bottom navigation: Beranda, Al-Qur'an, Ibadah, Belajar. Dakwah tetap dapat diakses dari Home/fitur Jelajahi dan navigasi desktop.

**Banner bukan gambar dekorasi statis yang ditempel ke source code.** Konten dan media banner diambil dari data terbit yang dikelola melalui admin. Lihat `HOME_BANNER_MANAGEMENT_SPEC.md`.

Desktop Home harus mempertahankan urutan informasi dan identitas hero, tetapi dapat menyusun pintasan, jadwal, progres, dan inspirasi dalam grid beberapa kolom. Jangan membentangkan komponen hingga sulit dibaca.

### 4.2 Pembaca Al-Qur'an — `02-quran-reader-mobile.png`

Urutan dan elemen:

1. Header navigasi kembali, identitas surat, metadata ringkas, pemilih rentang ayat, bookmark surat.
2. Kartu header surat berwarna emerald/teal yang memuat nomor/jenis surat, nama Latin, nama Arab dan jumlah ayat.
3. Daftar kartu ayat putih dengan nomor ayat, state audio, bookmark, teks Arab rata kanan, dan terjemahan Indonesia di bawahnya.
4. Ayat aktif dapat diberi state lembut dan kontrol yang terlihat jelas.
5. Mini/full-width audio player tetap di bagian bawah pada konteks pembaca, dengan qari, surat/ayat, progress, previous/play-next.

Jangan mengurangi ukuran atau jarak teks Arab demi menampung kontrol. Kontrol tidak boleh menutupi ayat. Mode halaman MSI tetap bersyarat pada dataset/font yang tervalidasi.

Pada desktop, gunakan area baca terpusat dengan lebar baca terukur; kontrol navigasi/daftar surat dapat berada pada panel samping jika ruang cukup. Jangan mengubahnya menjadi dashboard padat.

### 4.3 Belajar Al-Qur'an — `03-learning-mobile.png`

Urutan:
1. Header/pilar edukasi hijau dengan judul dan indikator streak bila fitur telah tersedia.
2. Panel level/progres dan progress bar emas.
3. Permukaan konten warm white.
4. Kartu Lanjutkan Materi dengan kategori, judul, contoh bacaan yang sumbernya valid, estimasi dan CTA.
5. Kurikulum terstruktur berupa daftar jalur belajar dengan ikon kategori, jumlah materi dan status/progres.
6. Bottom navigation dengan Belajar sebagai tab aktif.

Desktop dapat menampilkan progres ringkas dan kartu lanjutkan di baris atas, lalu kurikulum dalam grid/daftar dua kolom. Jangan mengubah kurikulum menjadi tabel lebar.

### 4.4 Dakwah Digital — `04-dakwah-mobile.webp`

Urutan:
1. Header emerald berisi navigasi kembali, label inspirasi Islam, judul, dan pencarian.
2. Hero editorial bergambar masjid/arsitektur atau gambar kajian berlisensi, dengan label pilihan, durasi bila audio tersedia, judul dan pemateri.
3. Tab kategori: Semua, Kajian, Artikel, Hadis.
4. Hadis pilihan hari ini dalam kartu terpisah dengan teks Arab/terjemahan, label kategori, bookmark, share, dan referensi.
5. Daftar materi/kajian terbaru dengan jenis konten, durasi, judul, ringkasan dan ikon/aksi.

Gambar masjid harus merupakan aset berlisensi/diizinkan. Jangan memakai teks hadis atau kutipan contoh gambar sebagai konten produksi sebelum verifikasi sumber dan atribusi.

### 4.5 Ibadah Harian — `05-worship-mobile.webp`

Urutan:
1. Header emerald dengan label Ibadah Harian, judul Jadwal & Doa, pemilih lokasi.
2. Kartu gelap/emerald tua berisi tanggal Hijriah, waktu salat berikutnya dan hitung mundur dinamis.
3. Panel warm white berisi daftar Imsak, Subuh, Dzuhur, Ashar, Maghrib dan Isya; status waktu berikutnya disorot.
4. Kartu Doa Harian dengan teks Arab, terjemahan dan referensi.
5. CTA Tasbih & Zikir Digital.
6. Bottom navigation dengan Ibadah aktif.

Semua lokasi, tanggal, dan waktu pada screenshot adalah contoh visual. Produksi wajib memakai sumber, lokasi, zona waktu, metode dan tanggal aktual yang diverifikasi.

### 4.6 Tasbih Digital — `06-tasbih-mobile.webp`

Gunakan layar penuh dark green/emerald gelap, tanpa bottom navigation publik biasa. Elemen:

1. Tombol kembali dan akses pilihan zikir.
2. Informasi putaran/set dan pemilih target.
3. Teks zikir Arab besar, transliterasi/arti Indonesia bila sesuai sumber.
4. Timer sesi.
5. Label hitungan dan angka besar berwarna gold.
6. Tombol lingkaran besar “Ketuk Zikir” dengan ring aksen emas.
7. Aksi bawah: Ulangi, Simpan, Getar.

Hitungan bertambah satu kali untuk setiap input yang sah. Reset memerlukan affordance jelas agar tidak terjadi reset tidak sengaja. Getar harus opsional dan hanya bila API/perangkat mendukung.

### 4.7 Admin Dashboard — `07-admin-dashboard-desktop.png`

Acuan desktop 16:9/landscape:

1. Sidebar tetap berwarna deep green, wordmark NURTALA dan menu Ringkasan, Al-Qur'an Digital, Belajar Al-Qur'an, Ibadah Harian, Dakwah Digital, Pengaturan Sistem.
2. Identitas admin di bagian bawah sidebar.
3. Header konten: judul Ringkasan Ekosistem NURTALA, tanggal/metadata, search, tombol Tambah Konten.
4. Satu baris kartu KPI (misalnya pengguna aktif, sesi tilawah/tasbih, modul belajar, konten dakwah) dengan ikon dan indikator.
5. Area utama dua kolom: tabel Moderasi & Publikasi Konten di kiri dan panel Integritas Sistem di kanan.
6. Latar utama warm white, kartu putih, garis pemisah halus, rounded corners, shadow lembut.

Angka 148.920, 412.350, 28.640, 1.284, nama editor, tanggal, dan status dalam gambar adalah **data contoh UI**. Jangan tampilkan sebagai angka nyata. Panel Integritas Sistem hanya boleh menampilkan klaim yang didukung hasil validasi aktual; jangan menyalin klaim “terverifikasi 100%” atau afiliasi Kemenag kecuali ada bukti dan izin yang sah.

Admin desktop dapat mengadaptasi grid sesuai lebar, tetapi sidebar, KPI, tabel moderasi, dan panel integritas harus tetap menjadi pola utama.

## 5. Variasi desktop yang belum memiliki screenshot publik

Gambar publik yang tersedia terutama memperlihatkan viewport smartphone. Karena itu, desktop publik adalah **adaptasi responsif yang setia** terhadap komposisi, warna, komponen, urutan informasi dan karakter mobile, bukan alasan untuk membuat visual baru yang tidak berhubungan.

- Home: hero banner tetap dominan; pintasan dan panel jadwal/progres/inspirasi disusun pada grid lebar.
- Quran: pembaca terpusat dan memiliki lebar baca maksimum; panel navigasi tambahan hanya bila membantu.
- Belajar: panel progres/lanjutkan dan kurikulum menjadi grid responsif.
- Dakwah: hero editorial lebar terukur; kategori dan list mengikuti card language yang sama.
- Ibadah: ringkasan waktu dan doa dapat disusun dua kolom tanpa mengubah urutan/hierarki.
- Tasbih: pertahankan layar fokus terpusat, angka counter besar dan tombol utama; jangan meregangkan elemen secara berlebihan.

## 6. Data dan klaim pada gambar

Isi screenshot dapat memuat contoh nama, angka, lokasi, jam, tanggal, sumber dan kutipan. Semua harus dianggap **placeholder desain** sampai terhubung ke sumber/record tervalidasi. Dilarang menjadikan contoh sebagai data produksi secara otomatis.

- Ayat, terjemahan, tafsir, hadis, doa, zikir dan nama qari perlu sumber yang benar serta hak penggunaan jelas.
- Jadwal salat harus dinamis berdasarkan lokasi, tanggal, zona waktu dan provider/metode yang ditetapkan.
- Angka dashboard hanya dari data nyata yang boleh dihitung dan ditampilkan.
- Banner/cover wajib memiliki lisensi atau izin yang sesuai dan alt text.

## 7. Kriteria penerimaan visual

- Setiap halaman utama dapat dibandingkan berdampingan dengan gambar referensinya.
- Dominasi warna, urutan konten, hierarki, jenis komponen, radius dan karakter ikon mengikuti acuan.
- Tidak ada penggantian struktur dengan template generik.
- Semua halaman memiliki layout desktop dan mobile yang disiapkan terpisah.
- Tidak ada horizontal page scroll atau horizontal child scroll pada mobile.
- Home selalu memiliki hero image banner yang berasal dari konten dinamis/admin.
- Animasi memperhalus pengalaman tanpa mengubah/menutupi konten dan mengikuti `MOTION_DESIGN_SPEC.md`.
- Screenshot visual regression direkam pada viewport yang ditetapkan dalam `RESPONSIVE_LAYOUT_SPEC.md`.

---
**Versi:** 1.0.0 · **Paket:** NURTALA Documentation v1.2.0.
