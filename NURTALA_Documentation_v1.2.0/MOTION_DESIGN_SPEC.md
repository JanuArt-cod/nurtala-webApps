# MOTION_DESIGN_SPEC.md — Motion, Animasi, dan Transisi NURTALA

**Versi:** 1.0.0 · **Paket:** NURTALA Documentation v1.2.0  
**Status:** Animasi yang kaya dan terarah menjadi persyaratan desain; detail timing adalah baseline teknis yang dapat dituning melalui uji.

## 1. Tujuan motion

NURTALA harus terasa hidup, halus, premium, dan responsif. Animasi digunakan untuk memperjelas hubungan antarkomponen, memberi feedback interaksi, membantu orientasi saat navigasi, dan membuat halaman terasa lebih halus. Animasi bukan dekorasi tanpa fungsi.

Prinsip: **rich but restrained** — banyak detail motion kecil yang konsisten, tetapi tidak mengganggu tilawah, hafalan, ibadah, aksesibilitas, atau performa perangkat.

## 2. Motion tokens awal

| Token | Durasi awal | Penggunaan |
|---|---:|---|
| `motion.instant` | 100–140 ms | Tap feedback, icon toggle, tasbih count response |
| `motion.fast` | 150–200 ms | Hover, focus, badge, small state changes |
| `motion.normal` | 220–320 ms | Route/page transition, card state, dropdown |
| `motion.emphasis` | 350–500 ms | Scroll reveal, hero content, dialog |
| `motion.carousel` | 450–650 ms | Fade banner antar-slide |
| `motion.stagger` | 40–80 ms | Delay bertahap antar-card/kelompok |

Easing baseline:
- Masuk: `cubic-bezier(0.22, 1, 0.36, 1)`.
- Keluar: `cubic-bezier(0.4, 0, 1, 1)`.
- State sederhana: `ease-out`.

Jangan memanjangkan transisi hanya agar terlihat mewah; interaksi harus tetap terasa cepat.

## 3. Animasi yang diharapkan

### 3.1 Transisi pindah halaman

- Setiap perubahan route Inertia dapat menggunakan fade + translateY ringan (sekitar 6–12 px) atau scale sangat kecil (sekitar 0.99 → 1).
- Durasi baseline 220–320 ms.
- Konten baru muncul dengan jelas; jangan menahan navigasi atau menunggu animasi sebelum memulai load.
- Hindari animasi horizontal slide antarhalaman karena berpotensi memberi kesan page dapat digeser ke samping.
- Back/Forward browser harus tetap natural dan tidak menambah history entry palsu.
- Untuk Quran Reader, gunakan transisi lebih subtle agar posisi bacaan dan fokus tidak terasa hilang.

### 3.2 Scroll reveal

- Section Home, kartu fitur, jadwal, progres, artikel dan panel dashboard boleh muncul melalui opacity 0→1 dan translateY ringan 10–18 px.
- Gunakan `IntersectionObserver`, bukan handler scroll berat yang menghitung layout setiap frame.
- Animasi dimulai ketika elemen mendekati viewport dan hanya sekali per elemen/kelompok kecuali memang perlu.
- Kelompok kartu dapat memakai stagger 40–80 ms.
- Konten tidak boleh tetap `opacity:0` bila observer gagal; fallback harus menampilkan semua konten.
- Jangan animasikan setiap baris teks/ayat satu per satu saat pengguna scroll Quran. Kartu ayat harus stabil dan fokus baca terjaga.

### 3.3 Hero banner Home

- Banner wajib menggunakan media dinamis dari admin.
- Jika ada lebih dari satu banner published, perpindahan antar-banner menggunakan cross-fade yang halus (sekitar 450–650 ms) dengan teks/CTA ikut berganti konsisten.
- Autoplay, jika aktif, memiliki jeda yang cukup (rekomendasi 6–8 detik), berhenti saat hover/focus, tab tidak aktif, atau pengguna memilih pause.
- Sediakan dot/button kontrol yang accessible dan dapat dioperasikan keyboard.
- Jangan mengandalkan swipe horizontal sebagai satu-satunya interaksi.
- `prefers-reduced-motion` mematikan autoplay atau mengubahnya menjadi pergantian instan/manual.

### 3.4 Kartu dan pintasan fitur

- Hover desktop: elevasi kecil 2–4 px dan shadow sedikit bertambah.
- Tap mobile: scale kecil (sekitar 0.98) dan state pressed yang singkat.
- Ikon dapat berubah warna/gerak kecil, tetapi tidak perlu animasi berulang tanpa interaksi.
- Fokus keyboard mendapat outline yang jelas; jangan hanya memberi animasi warna.

### 3.5 Jadwal salat dan progres

- Progress bar terisi dengan transisi halus ketika data valid dimuat.
- Waktu salat berikutnya dapat diberi highlight/fade ringan.
- Count-up boleh dipakai untuk KPI admin setelah nilai nyata diterima.
- Jangan menampilkan angka fiktif demi animasi. Jika prefers-reduced-motion aktif, tampilkan nilai langsung.

### 3.6 Quran Reader dan audio

- Perubahan state audio: play/pause icon morph/fade ringan; progress bar mengikuti playback aktual.
- Ayat yang sedang diputar dapat mendapat highlight lembut dan scroll-to-view yang tidak memaksa.
- Mini player bawah dapat expand/collapse dengan transisi vertical/opacity.
- Tidak ada parallax, floating decorations, atau motion berulang di belakang teks ayat.
- Jangan menggerakkan teks Arab, harakat, atau terjemahan saat scroll.

### 3.7 Pembelajaran

- Progress materi dapat mengisi secara halus.
- Penyelesaian materi memberi feedback singkat dan tidak berlebihan.
- Hide/show ayat menggunakan reveal/fade singkat; teks tetap berasal dari sumber tervalidasi.
- Streak/label tidak berkedip atau membuat tekanan psikologis.

### 3.8 Tasbih Digital

- Tombol lingkaran memberi ripple/scale singkat setiap hitungan.
- Angka counter dapat melakukan pulse kecil saat bertambah, tanpa mengubah angka atau menghilangkan fokus.
- Ring progress bergerak sesuai target jika target dipilih.
- State simpan/reset/getar memiliki feedback jelas.
- Haptic/vibration opsional, dapat dimatikan, dan hanya aktif jika perangkat mendukung.
- Tidak ada efek flash cepat atau getaran otomatis yang mengagetkan.

### 3.9 Admin dashboard

- KPI count-up singkat hanya dari data aktual.
- Sidebar active indicator berpindah dengan transisi ringkas.
- Table row/card hover lembut.
- Toast/modal masuk/keluar menggunakan opacity/transform.
- Skeleton shimmer boleh digunakan pada loading, tetapi tidak berjalan terus setelah data tersedia.

## 4. Strategi implementasi

- Utamakan CSS transitions/keyframes, Vue `<Transition>`/`<TransitionGroup>`, dan `IntersectionObserver`.
- Untuk Inertia, pastikan route lifecycle dan page component unmount/mount tidak merusak state, audio, URL atau browser history.
- Audit dependency yang sudah ada sebelum menambahkan motion library.
- GSAP atau library lain bersifat opsional, bukan kewajiban; tambahkan hanya bila manfaat jelas dan ukuran/performa dapat diterima.
- Jangan menambahkan smooth-scroll library yang mengambil alih seluruh scroll tanpa alasan dan pengujian.
- Gunakan transform/opacity bila memungkinkan; hindari animasi layout yang memicu reflow berulang.
- Lazy-load gambar/ilustrasi berat dan sediakan placeholder stabil untuk mencegah CLS.

## 5. Reduced motion dan aksesibilitas

Hormati `prefers-reduced-motion: reduce`:

- Matikan scroll reveal atau tampilkan konten langsung.
- Hilangkan parallax, bounce, pulse berulang dan autoplay carousel.
- Kurangi route transition menjadi fade instan/ringan.
- Tasbih tetap memberi perubahan angka tanpa gerakan berlebihan; haptic mengikuti setting perangkat/pengguna.
- Jangan menunda akses konten karena animasi.

Motion tidak boleh menjadi satu-satunya pembeda status. Fokus keyboard dan screen reader harus tetap benar.

## 6. Performance budget dan larangan

- Animasi utama harus terasa responsif dan tidak menurunkan scroll FPS secara nyata.
- Jangan menjalankan banyak animasi tak berujung bersamaan.
- Jangan memakai filter blur besar, box-shadow besar yang dianimasikan terus, video autoplay berat, atau canvas dekoratif tanpa kebutuhan.
- Jangan animasikan layout/height kompleks bila transform/opacity dapat digunakan.
- Jangan menambahkan scroll-jacking atau mematikan scroll vertikal alami.
- Jangan menahan route change, submit, play, bookmark atau tasbih demi animasi.
- Jangan animasikan tiap ayat saat pengguna sedang membaca.

## 7. Pengujian

Uji:
- Route enter/leave pada Home, Quran, Belajar, Ibadah, Dakwah, Tasbih dan Admin.
- Browser Back/Forward.
- Scroll reveal pada scroll cepat, slow scroll, resize dan content loaded setelah API.
- Carousel dengan hover, keyboard, pause, hidden tab dan reduced motion.
- Tasbih tap berulang cepat tanpa kehilangan hitungan.
- Audio state dan scroll-to-active-ayah.
- Device low/mid-range dan kondisi reduced motion.
- CLS, long task, scroll performance dan fallback saat JS/observer gagal.

## 8. Acceptance criteria

- Transisi halaman konsisten dan tidak terasa berat.
- Section penting memiliki scroll reveal yang halus pada mode normal.
- Interaksi kartu, tab, player dan tasbih memiliki feedback.
- Tidak ada animasi yang menghambat bacaan Al-Qur'an.
- Konten tetap tampil bila animasi tidak didukung.
- Reduced motion dihormati.
- Scroll tetap native, vertikal dan tidak diambil alih.
- Animasi tidak menyebabkan horizontal overflow.

---
**Versi:** 1.0.0 · **Paket:** NURTALA Documentation v1.2.0.
