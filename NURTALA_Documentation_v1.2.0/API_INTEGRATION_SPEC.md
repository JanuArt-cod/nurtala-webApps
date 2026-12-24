# API Integration Specification — EQuran.id

## 1. Status dan prinsip

Provider awal: EQuran.id. Base URL Al-Qur'an v2: `https://equran.id/api/v2`. Dokumentasi diperiksa pada 19 Desember 2026. Endpoint di bawah berasal dari dokumentasi provider. Contoh JSON pada halaman provider merupakan cuplikan statis dengan nilai placeholder, bukan jaminan payload aktual. Developer harus melakukan request uji dan menyimpan fixture aktual yang telah diperiksa sebelum mengunci DTO.

Jangan membuat endpoint berdasarkan tebakan. Jangan menyatukan response wrapper semua layanan karena kontraknya berbeda.

## 2. Al-Qur'an API v2

### 2.1 Base URL dan dokumentasi

- Base URL: `https://equran.id/api/v2`
- Dokumentasi: `https://equran.id/apidev/v2`

### 2.2 Endpoint terdokumentasi

| Method | Path | Parameter | Fungsi |
|---|---|---|---|
| GET | `/surat` | Tidak ditampilkan parameter pada dokumentasi utama | Daftar semua surat dengan audio lengkap |
| GET | `/surat/{id}` | `id` path, integer 1–114 | Detail surat beserta ayat dan audio per ayat |
| GET | `/tafsir/{id}` | `id` path, nomor surat 1–114 | Tafsir lengkap format enhanced |

Contoh request terdokumentasi:

```bash
curl 'https://equran.id/api/v2/surat/1'
```

### 2.3 Struktur response yang dipublikasikan

Wrapper:
- `code`: number.
- `message`: string.
- `data`: objek atau array sesuai endpoint.

Cuplikan detail surat memuat `data.nomor`, `data.namaLatin`, `data.jumlahAyat`, `data.ayat[]`. Item ayat memperlihatkan `nomorAyat`, `teksArab`, `teksLatin`, `teksIndonesia`, dan objek `audio`. `data.audioFull` adalah objek pemetaan ID qari 01–06 ke URL audio penuh.

Cuplikan statis dokumentasi menampilkan elipsis (`…`) dan placeholder (`<url-audio>`). Jangan menganggapnya sebagai response aktual. Tipe dan field tambahan harus ditinjau dari response live sebelum implementasi.

### 2.4 Model internal konseptual

```json
{
  "source": "equran.id",
  "source_contract": "quran-v2",
  "surah": {"number": 1, "latin_name": "Al-Fatihah", "ayah_count": 7},
  "verses": [{
    "surah_number": 1,
    "ayah_number": 1,
    "arabic_text": "<nilai dari response aktual>",
    "transliteration": "<nilai aktual bila ada>",
    "translation_id": "<nilai aktual bila ada>",
    "audio_by_reciter": {}
  }],
  "retrieved_at": "<timestamp ISO-8601>"
}
```

**Contoh konseptual internal, bukan response EQuran.id.** Nama field internal bukan kontrak provider. Placeholder tidak boleh ditampilkan kepada pengguna.

### 2.5 Mapping internal

- `data.nomor` → `surah.number`.
- `data.namaLatin` → `surah.latin_name`.
- `data.jumlahAyat` → `surah.ayah_count`.
- `data.ayat[].nomorAyat` → `verse.ayah_number`.
- `teksArab` → `verse.arabic_text` tanpa transformasi isi.
- `teksLatin` → `verse.transliteration` bila ada dan hak tampil jelas.
- `teksIndonesia` → `verse.translation_id` bila ada dan hak tampil jelas.
- `audio` dan `audioFull` → URL audio ayat/penuh; qari ID disimpan apa adanya sampai mapping ID→nama tervalidasi.

Dokumentasi mencantumkan enam nama qari: Abdullah Al-Juhany, Abdul Muhsin Al-Qasim, Abdurrahman As-Sudais, Ibrahim Al-Dossari, Misyari Rasyid Al-Afasy, dan Yasser Al-Dosari. Mapping nama ke ID 01–06 harus diverifikasi dari data aktual/dokumentasi lengkap; jangan menebak berdasarkan urutan daftar.

## 3. Doa & Dzikir API

- Dokumentasi: `https://equran.id/apidev/doa`
- Base URL: `https://equran.id/api/doa`
- `GET /api/doa` — daftar doa/zikir.
- `GET /api/doa/{id}` — detail berdasar ID.
- Query opsional daftar: `grup` dan `tag`.

Dokumentasi menyebut rentang ID 1–228, tetapi overview menyarankan mengambil ID dari endpoint daftar dan tidak mengandalkan rentang tetap. Gunakan ID yang dikembalikan provider; validasi sebagai nilai numerik yang tidak kosong. Dokumentasi menyebut teks Arab berharakat, transliterasi, terjemahan Indonesia, referensi hadis, grup dan tag. Overview menyebut wrapper `status/data`. Bentuk field detail belum boleh dikunci tanpa response live. Jangan menggunakan wrapper `code/message/data` Quran v2 untuk doa.

Contoh request:

```bash
curl 'https://equran.id/api/doa'
curl 'https://equran.id/api/doa?grup=<url-encoded-group>&tag=<url-encoded-tag>'
curl 'https://equran.id/api/doa/1'
```

## 4. Jadwal Salat API

- Dokumentasi: `https://equran.id/apidev/shalat`
- Base URL: `https://equran.id/api/v2/shalat`

Dokumentasi terbaru menyatakan POST deprecated dan akan dinonaktifkan pada 31 Januari 2027. Integrasi baru harus menggunakan GET.

| Method | Path | Query | Fungsi |
|---|---|---|---|
| GET | `/provinsi` | — | Daftar provinsi |
| GET | `/kabkota` | `provinsi` wajib | Daftar kabupaten/kota |
| GET | `/` | `provinsi`, `kabkota` wajib; `bulan`, `tahun` opsional | Jadwal satu bulan |

Contoh:

```bash
curl 'https://equran.id/api/v2/shalat/provinsi'
curl 'https://equran.id/api/v2/shalat/kabkota?provinsi=Jawa%20Barat'
curl 'https://equran.id/api/v2/shalat?provinsi=Jawa%20Barat&kabkota=Kota%20Bogor&bulan=10&tahun=2026'
```

Response yang dipublikasikan memakai `code`, `message`, `data`. Data jadwal meliputi lokasi, bulan/tahun, dan `jadwal[]`; field waktu yang didokumentasikan meliputi `imsak`, `subuh`, `terbit`, `dhuha`, `dzuhur`, `ashar`, `maghrib`, `isya`, serta metadata tanggal/hari pada contoh halaman. Jam pada cuplikan hanyalah ilustrasi.

Gunakan nama wilayah persis seperti dikembalikan endpoint. Kirim bulan dan tahun secara eksplisit untuk menghindari default berubah serta memudahkan cache key.

## 5. Imsakiyah Ramadhan API

- Dokumentasi: `https://equran.id/apidev/imsakiyah`
- Base URL: `https://equran.id/api/v2/imsakiyah`
- `GET /provinsi`.
- `GET /kabkota` dengan query `provinsi`.
- `GET /` dengan query wajib `provinsi` dan `kabkota`.

Contoh:

```bash
curl 'https://equran.id/api/v2/imsakiyah?provinsi=Jawa%20Barat&kabkota=Kota%20Bogor'
```

Cuplikan statis memakai wrapper `code/message/data` dan field `provinsi`, `kabkota`, `hijriah`, `masehi`, serta `imsakiyah[]` dengan tanggal, tanggal Masehi, imsak dan Subuh. Validasi response aktual dan parameter periode/tahun yang tersedia. Layanan ini khusus Ramadhan, bukan pengganti jadwal salat bulanan sepanjang tahun.

## 6. Timeout, retry, cache dan rate control

Rekomendasi awal (nilai final disetel setelah uji latency):
- Timeout koneksi dan total eksplisit; hindari request menggantung.
- Retry maksimal 1–2 kali hanya untuk timeout/network/5xx pada GET idempotent, memakai exponential backoff dan jitter.
- Jangan retry 4xx secara otomatis.
- Terapkan request deduplication dan rate limiter internal per endpoint/provider.
- Periksa HTTP status, wrapper `code/status`, dan tipe response; keduanya tidak selalu identik.
- Overview provider menyebut cache REST 24 jam; ini tidak otomatis memberi hak penyimpanan permanen. Gunakan TTL yang paling ketat dari dokumentasi teknis dan izin penggunaan.
- Hindari cache permanen, browser offline cache, atau mirror materi berhak cipta tanpa izin.

## 7. Error handling

| Kondisi | Perilaku |
|---|---|
| DNS/connect timeout | Provider unavailable; tampilkan retry |
| HTTP 429 | Hormati Retry-After bila ada; backoff dan kurangi request |
| HTTP 5xx | Retry terbatas; cache fallback hanya jika allowed dan berlabel |
| HTTP 4xx | Jangan retry otomatis; periksa parameter/endpoint |
| JSON invalid | Catat contract error; jangan render payload parsial |
| Wrapper error meski HTTP 200 | Periksa `code`/`status`; perlakukan sebagai kegagalan |
| Field wajib hilang | Gagalkan validasi; jangan membuat teks pengganti |
| Audio URL invalid | Nonaktifkan audio item tersebut; teks tetap tersedia |

## 8. Security dan privasi integrasi

Validasi parameter; allowlist host provider; hindari open proxy/SSRF; jangan menerima arbitrary audio URL dari input; jangan log seluruh payload tanpa kebutuhan; render teks sebagai text node; jangan menyimpan secret di client.

## 9. Pengujian integrasi

Contract tests dengan fixture aktual; schema tests untuk semua layanan; boundary tests ID 1, 114, 0, 115, negatif dan nonangka; field kosong; qari tidak lengkap; URL audio malformed; timeout/429/5xx/invalid JSON; cache TTL; attribution; regresi saat schema berubah.

## 10. Hak penggunaan

Terms yang terlihat menyatakan data tidak boleh dijual/diperjualbelikan dan terjemahan, tafsir, audio serta fitur aplikasi EQuran.id dilindungi hak cipta. API gratis bukan berarti bebas tanpa batas. Sebelum rilis, dokumentasikan izin/interpretasi untuk display, caching, offline, streaming dan distribusi.

---
**Versi:** 1.0 · **Tanggal pemeriksaan:** 19 Desember 2026 · **Status:** kontrak payload live masih perlu diuji.
