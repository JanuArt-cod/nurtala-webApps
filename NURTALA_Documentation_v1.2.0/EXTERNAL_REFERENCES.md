# External References and Verification Register

Tanggal pemeriksaan dokumentasi: **19 Desember 2026**. Referensi ini titik awal; periksa ulang sebelum integrasi/rilis karena halaman dan ketentuan dapat berubah.

## 1. EQuran.id

| Referensi | URL | Yang diverifikasi |
|---|---|---|
| API Hub | https://equran.id/apidev | Katalog layanan dan pemisahan API |
| Overview | https://equran.id/apidev/overview | Perbedaan kontrak API, format response, informasi cache |
| Al-Qur'an API v2 | https://equran.id/apidev/v2 | Base URL, endpoint surat/tafsir, struktur respons dan audio |
| Terms of Service | https://equran.id/terms | Versi/berlaku sejak, penggunaan wajar, rate limit, larangan jual data, hak cipta |
| Doa & Dzikir API | https://equran.id/apidev/doa | Endpoint daftar/detail, filter grup/tag, konten dan referensi |
| Jadwal Shalat API | https://equran.id/apidev/shalat | Endpoint provinsi/kabkota/jadwal, GET terbaru dan penghentian POST terjadwal |
| Imsakiyah Ramadhan API | https://equran.id/apidev/imsakiyah | Endpoint wilayah dan jadwal imsakiyah Ramadhan |
| EQuran NPM SDK | https://equran.id/apidev/npm | SDK Node untuk referensi; tidak diwajibkan pada arsitektur Laravel |

### Ringkasan bukti

- Quran v2 base URL: `https://equran.id/api/v2`.
- Endpoints: `GET /surat`, `GET /surat/{id}`, `GET /tafsir/{id}`.
- Quran v2 response wrapper: `code/message/data`.
- Doa API base URL: `https://equran.id/api/doa`, endpoint list/detail dan query `grup`/`tag`.
- Jadwal salat base URL: `https://equran.id/api/v2/shalat`; dokumentasi terbaru menyatakan GET. POST dan POST kabkota akan dinonaktifkan 31 Januari 2027.
- Imsakiyah base URL: `https://equran.id/api/v2/imsakiyah`.
- Terms yang terlihat: versi 1.0 berlaku sejak 15 Juni 2025; menyebut penggunaan wajar, rate limiting, larangan menjual data, dan hak cipta terjemahan/tafsir/audio.

## 2. Sumber terkait Mushaf

- Kementerian Agama RI / Lajnah Pentashihan Mushaf Al-Qur'an: https://quran.kemenag.go.id/

Situs tersebut disebut EQuran.id sebagai sumber data Al-Qur'an pada dokumentasi API. Paket ini belum memverifikasi ketersediaan dataset mapping halaman/baris MSI atau lisensi font untuk integrasi aplikasi. Keberadaan situs bukan bukti izin redistribusi dataset.

## 3. Status referensi

| Topik | Status |
|---|---|
| Quran v2 endpoints utama | Diperiksa dari dokumentasi provider |
| Payload live dan seluruh field | PENDING VERIFICATION melalui request aktual |
| Qari ID ke nama | PENDING VERIFICATION |
| Lisensi/display/cache terjemahan | PENDING VERIFICATION |
| Lisensi/display/cache tafsir | PENDING VERIFICATION |
| Hak streaming/cache/download audio | PENDING VERIFICATION |
| Retensi data permanen | Tidak diasumsikan diizinkan |
| Full corpus search | Endpoint pencarian full-corpus tidak terkonfirmasi pada Quran v2 docs yang ditinjau |
| Mapping halaman/baris MSI | PENDING VERIFICATION |
| Font MSI web embedding | PENDING VERIFICATION |
| Kalender Hijriah tahunan | PENDING VERIFICATION |

## 4. Praktik verifikasi ulang

1. Buka dokumentasi resmi dan bandingkan perubahan.
2. Periksa endpoint/parameter di halaman spesifik, bukan hanya API hub.
3. Uji endpoint aktual di environment dev tanpa membebani provider.
4. Simpan fixture response dengan tanggal dan versi schema.
5. Periksa Terms/lisensi sebelum mengaktifkan cache, offline, download atau publikasi.
6. Perbarui `DECISIONS.md`, `DATA_SOURCE_SPEC.md` dan `CHANGELOG.md` bila berubah.

## 5. Referensi internal

`DATA_SOURCE_SPEC.md`, `API_INTEGRATION_SPEC.md`, `QURAN_DATA_VALIDATION_SPEC.md`, dan `DECISIONS.md`.

---
**Versi:** 1.1.0 · **Tanggal pemeriksaan:** 19 Desember 2026.


## 6. Identitas brand dan penelusuran merek

| Referensi | URL | Tujuan |
|---|---|---|
| Pangkalan Data Kekayaan Intelektual (PDKI) | https://pdki-indonesia.dgip.go.id/ | Penelusuran merek terdaftar/dimohonkan; lakukan pencarian exact, variasi ejaan, pelafalan, dan kelas relevan |
| FAQ Merek DJKI | https://www.dgip.go.id/index.php/faq/daftar-faq/merek/Merek-Publikasi | Petunjuk resmi bahwa merek dapat ditelusuri melalui PDKI |
| PANDI | https://pandi.id/en/search-domain | Referensi pencarian domain .id; konfirmasi status akhir melalui registrar saat pendaftaran |

Status pemeriksaan NURTALA: **PENDING VERIFICATION**. Paket ini tidak menyatakan nama merek atau domain telah tersedia/clear.
