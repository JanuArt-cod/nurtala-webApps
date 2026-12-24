# Release Checklist

Gunakan checklist sebelum release candidate dan ulangi pada perubahan besar. Item yang tidak relevan harus diberi alasan, bukan dihapus diam-diam.

## Brand and product identity

- [ ] Nama NURTALA konsisten pada header, title, PWA, dan halaman admin.
- [ ] Tagline hanya dipakai jika sudah disetujui.
- [ ] Logo, font, gambar, dan aset visual memiliki sumber/hak penggunaan yang jelas.
- [ ] Penelusuran merek PDKI dan domain/akun sosial telah dicatat sebelum peluncuran publik.
- [ ] Brand tidak mengesankan afiliasi resmi atau membuat klaim agama tanpa dasar.

## 1. Product scope

- [ ] Lima pilar memiliki fungsi yang benar-benar berjalan.
- [ ] Fitur pasca-MVP tidak masuk tanpa persetujuan.
- [ ] Acceptance criteria PRD ditinjau satu per satu.
- [ ] Tidak ada placeholder yang diklaim sebagai fitur selesai.

## 2. Quran integrity

- [ ] Daftar 114 surat tervalidasi.
- [ ] Nomor dan jumlah ayat tiap surat tervalidasi.
- [ ] Tidak ada ayat duplikat/hilang.
- [ ] Teks Arab diuji pada beberapa browser/perangkat.
- [ ] Harakat/tanda waqaf tidak terpotong atau berubah.
- [ ] Terjemahan/tafsir memiliki sumber dan hak tampil.
- [ ] Audio mapping qari diverifikasi.
- [ ] Tidak ada AI rewriting atau auto-correct teks religius.
- [ ] Mode MSI nonaktif kecuali dataset dan font MSI lulus validasi.
- [ ] Tidak ada mapping Mushaf Madinah yang dipakai sebagai MSI.

## 3. Data source and legal checks

- [ ] Dokumentasi API diperiksa ulang.
- [ ] Terms of Service diperiksa ulang.
- [ ] Izin display, attribution, cache, retensi, offline, dan audio didokumentasikan.
- [ ] Tidak ada data provider yang dijual/diperjualbelikan.
- [ ] Rate limiting dan batas penggunaan dipatuhi.
- [ ] API jadwal salat memakai GET.
- [ ] Sumber kalender Hijriah ditetapkan dan ditampilkan.
- [ ] Konten dakwah/hadis memiliki referensi.

## 4. Public UX

- [ ] URL surat unik dan shareable.
- [ ] Browser Back berjalan normal.
- [ ] Posisi surat/ayat bertahan ketika pindah mode.
- [ ] Loading, empty, error, offline dan stale state tersedia.
- [ ] Bookmark/progres tersimpan lokal dan dapat dipulihkan.
- [ ] Kegagalan IndexedDB tidak menampilkan konfirmasi palsu.
- [ ] Jadwal ibadah menunjukkan wilayah dan periode.
- [ ] Pencarian hanya mengklaim corpus yang benar-benar dapat dicari.
- [ ] Tampilan mobile dan desktop diperiksa.

## 5. Admin and content governance

- [ ] Login, logout, session dan rate limit diuji.
- [ ] Route admin dilindungi server-side.
- [ ] Permission diperiksa per operasi.
- [ ] Draft/archived tidak bocor ke publik.
- [ ] Slug unik dan validasi form bekerja.
- [ ] Hadis tidak dapat dipublish tanpa referensi yang diwajibkan.
- [ ] Audit log mencatat aksi sensitif dan tidak dapat diedit melalui UI normal.
- [ ] Rich text di-sanitize.
- [ ] Upload diuji tipe, ukuran dan penyimpanannya.

## 6. PWA and offline

- [ ] Manifest dan icon valid.
- [ ] HTTPS production.
- [ ] Service worker terdaftar dan dapat diperbarui.
- [ ] App shell dapat dibuka offline setelah first load.
- [ ] IndexedDB migration diuji.
- [ ] Quota exceeded dan storage unavailable ditangani.
- [ ] Cache hanya berisi data yang diizinkan.
- [ ] Audio tidak di-cache/diunduh otomatis.
- [ ] Admin/private responses tidak masuk cache publik.

## 7. Security and operations

- [ ] Dependency/security scan dilakukan.
- [ ] Tidak ada secret pada repository/frontend.
- [ ] CSRF/XSS/SQLi/IDOR/privilege escalation diuji.
- [ ] Security headers ditinjau.
- [ ] Backup database/media berhasil.
- [ ] Restore drill berhasil.
- [ ] Migration dan rollback diuji pada staging.
- [ ] Log tidak mengandung password/token/payload sensitif.
- [ ] Error monitoring dan provider monitoring tersedia.

## 8. SEO and accessibility

- [ ] Title, description, canonical, Open Graph tersedia.
- [ ] Sitemap hanya memuat konten publik layak indeks.
- [ ] Admin/noindex routes tidak masuk sitemap.
- [ ] 404/redirect dan URL casing/trailing slash diuji.
- [ ] Keyboard focus dan accessible labels diperiksa.
- [ ] Kontras/RTL/font/zoom/responsive diuji.
- [ ] Tidak ada overflow horizontal yang tidak disengaja.

## 9. Final sign-off

| Peran | Nama | Tanggal | Status/catatan |
|---|---|---|---|
| Product owner |  |  |  |
| Technical lead |  |  |  |
| Quran/content reviewer |  |  |  |
| Security/ops reviewer |  |  |  |

Release hanya boleh dilakukan jika blocker kritis ditutup atau ada keputusan tertulis yang menyetujui risiko.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 10. UI reference, responsive, banner, dan motion

- [ ] Ketujuh referensi pada `references/ui/` telah dibandingkan dengan implementasi.
- [ ] Home hero image wajib tampil dan kontennya diambil dari admin-managed banner.
- [ ] Admin dapat membuat/mengganti gambar mobile/desktop, teks, CTA, urutan dan jadwal banner.
- [ ] Alt text, izin gambar, upload validation dan audit log tersedia.
- [ ] Layout Home, Quran, Belajar, Dakwah, Ibadah, Tasbih dan Admin dibuat khusus untuk mobile dan desktop.
- [ ] Tidak ada horizontal page scroll/nested horizontal scroll pada viewport 320 px ke atas.
- [ ] Admin table reflow menjadi card list pada mobile.
- [ ] Browser zoom tetap aktif.
- [ ] Route transitions, scroll reveal, hero cross-fade, card/audio/tasbih micro-interactions telah diuji.
- [ ] `prefers-reduced-motion` dihormati.
- [ ] Animasi tidak mengganggu ayat, audio, input atau browser history.
- [ ] Visual regression dan responsive viewport matrix tersedia sebagai bukti.
