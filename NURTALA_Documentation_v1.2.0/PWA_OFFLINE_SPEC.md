# PWA dan Offline Specification

## 1. Tujuan

PWA memberi pengalaman installable, app shell yang dapat dibuka offline, serta penyimpanan progres lokal. Offline tidak berarti seluruh konten pihak ketiga otomatis boleh disimpan.

## 2. Kapabilitas MVP

- Web App Manifest dengan nama, short name, icon, display mode, start URL, theme/background colors.
- Service Worker pada origin HTTPS.
- App shell dan aset statis milik aplikasi dapat di-cache.
- IndexedDB menyimpan bookmark, terakhir dibaca, target, progres hafalan, statistik dasar dan preferensi.
- Status online/offline terlihat.
- Request online dapat dicoba ulang ketika koneksi pulih; bukan sinkronisasi akun.
- Audio tidak diunduh otomatis.

## 3. Cache policy

### 3.1 Boleh dipertimbangkan

- HTML/app shell dan JS/CSS build aplikasi.
- Icon, logo, font yang dimiliki atau berlisensi jelas.
- Aset navigasi publik yang hak cachenya jelas.
- Response API hanya jika kontrak dan Terms mengizinkan cache di lokasi serta durasinya.

### 3.2 Jangan cache sebelum izin jelas

Terjemahan Al-Qur'an, tafsir, audio murottal, materi doa/zikir pihak ketiga yang haknya belum ditentukan, font Mushaf MSI eksternal, dan konten artikel pihak ketiga tanpa izin offline.

### 3.3 Aturan teknis

- Cache key mencakup provider, endpoint, parameter wilayah/periode dan versi schema.
- Pisahkan cache app shell dari cache API.
- TTL eksplisit; jangan memakai cache-first untuk data yang harus selalu fresh.
- Jangan cache error sebagai data sukses.
- Invalidasi saat versi aplikasi/schema berubah.
- Tampilkan waktu update ketika memakai cache yang diizinkan.

## 4. IndexedDB

Object store dirinci di `ERD.md`. Database lokal mempunyai `dbVersion`, migration path dan fallback. Operasi write memakai transaction. Jika kuota penuh atau browser menolak storage, beri tahu pengguna bahwa progres mungkin tidak tersimpan. Jangan menyimpan kredensial admin, password, token session atau secret pada IndexedDB.

## 5. Strategi Service Worker

- App shell/local assets: precache atau cache-first dengan versioning.
- Navigasi halaman: network-first atau strategi sesuai server rendering; fallback offline informatif.
- API publik dinamis: network-first dengan timeout dan fallback cache hanya jika policy mengizinkan.
- Audio: bypass cache pada MVP.
- Admin routes/data: jangan cache response privat/admin secara umum; cegah kebocoran antar-session.

Jangan membuat aturan cache global `Cache everything`.

## 6. Perilaku offline MVP

| Fitur | Offline |
|---|---|
| App shell | Tersedia setelah kunjungan online awal |
| Halaman publik yang sudah ter-render | Fallback sesuai cache dan policy |
| Bookmark/progres/target | Dapat dibaca/diubah lokal |
| Tasbih digital | Dapat berfungsi lokal |
| Jadwal salat | Hanya jika cache sah dan belum kedaluwarsa; selain itu pesan offline |
| Doa/ayat/tafsir | Tergantung izin cache dan data yang pernah dimuat; jangan janjikan offline penuh |
| Audio | Tidak tersedia offline pada MVP |
| Admin | Offline tidak mendukung operasi tulis; tampilkan status koneksi |

## 7. Installability dan update

- Manifest valid dan icon tersedia.
- HTTPS wajib production.
- Service worker update tidak mengganggu proses baca.
- Beri pemberitahuan update; jangan reload otomatis di tengah sesi tanpa keputusan UX.
- Cegah pengguna terjebak versi cache lama setelah deploy.

## 8. Privacy dan storage

Data lokal dapat terhapus ketika pengguna membersihkan data browser, menggunakan mode privat, atau sistem mengosongkan storage. Aplikasi harus menyampaikan bahwa progres MVP berada di perangkat dan belum sinkron antarperangkat. Sinkronisasi cloud adalah pasca-MVP.

## 9. Testing

Uji first visit online, repeat visit offline, reload offline, upgrade service worker, IndexedDB migration, quota exceeded, private mode, cache expiry, API outage, browser restart, beberapa viewport, dan pastikan tidak ada response admin dalam cache publik.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 10. Motion dan banner dalam kondisi offline

- App shell dapat menyediakan fallback hero brand lokal yang memiliki hak penggunaan jelas.
- Banner dinamis hanya disimpan/cache jika kebijakan storage aplikasi dan kebutuhan PWA mengizinkan; konten editorial eksternal tetap mengikuti hak sumber masing-masing.
- Jika banner terbaru tidak tersedia saat offline, tampilkan banner cache hanya bila aturan cache internal yang berlaku memperbolehkan; beri state offline bila relevan.
- Animasi tidak boleh menjadi prasyarat agar konten muncul. `prefers-reduced-motion` dihormati baik online maupun offline.
