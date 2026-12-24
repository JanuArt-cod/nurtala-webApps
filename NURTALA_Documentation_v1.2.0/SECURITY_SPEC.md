# Security and Privacy Specification

## 1. Sasaran dan threat model

Lindungi panel admin, konten editorial, konfigurasi, dan komunikasi provider. MVP tidak memiliki akun publik; bookmark/progres disimpan lokal. Aset utama: kredensial admin, konten draft, permission, audit, konfigurasi provider, unggahan gambar, referensi dan data lokal. Ancaman: brute force, session theft, privilege escalation, XSS, CSRF, SQL injection, upload abuse, cache leakage, dependency vulnerability, SSRF dan manipulasi konten.

## 2. Authentication

- Gunakan mekanisme autentikasi Laravel yang diaudit, bukan sistem custom tanpa kebutuhan.
- Password di-hash memakai algoritma yang direkomendasikan framework/runtime saat implementasi.
- Throttle login dan reset credential.
- Pesan login gagal tidak mengungkap apakah identifier terdaftar.
- Regenerasi session ID setelah login/perubahan privilege.
- Cookie session: Secure, HttpOnly, SameSite sesuai arsitektur.
- Logout menginvalidasi session di server.
- Kebijakan password/recovery final setelah threat review.

## 3. Authorization

Terapkan deny-by-default. Role/permission diperiksa server-side pada setiap endpoint/aksi. Lindungi object-level access untuk mencegah perubahan record di luar wewenang. Perubahan role/permission memerlukan izin lebih tinggi dan audit. Uji IDOR dan privilege escalation.

## 4. Input, output, dan HTML

- Validasi semua input server-side.
- Escape output secara default.
- Rich text disanitasi dengan allowlist tag/attribute.
- Tolak script, event handler dan embed berbahaya.
- Gunakan ORM/prepared statements; jangan concatenation input ke SQL.
- Validasi URL eksternal sesuai konteks.
- Jangan render payload API sebagai raw HTML.

## 5. CSRF, CORS, dan HTTP

CSRF protection pada operasi state-changing berbasis cookie/session. CORS sesempit kebutuhan; jangan wildcard credentials. HTTPS wajib production. Terapkan CSP, HSTS, frame restrictions, nosniff dan referrer policy setelah audit kompatibilitas. Admin response tidak boleh disimpan di cache publik.

## 6. File upload

Jika artikel/kajian menggunakan gambar: validasi MIME dan ekstensi pada server, batasi ukuran/dimensi, buat nama acak, simpan di lokasi non-executable, scan/validasi sesuai fasilitas hosting, cegah SVG/script berbahaya atau sanitasi ketat, dan batasi akses untuk file privat.

## 7. Provider integration

Host outbound provider di-allowlist. Hindari SSRF melalui URL input pengguna. Batasi timeout, retry dan volume request. Validasi schema sebelum render. Jangan mempercayai teks sebagai HTML. Log error tanpa menyimpan seluruh payload bila tidak diperlukan.

## 8. Data lokal dan privasi

- Bookmark/progres berada di IndexedDB pada MVP.
- Jelaskan data dapat hilang jika data browser dibersihkan/perangkat diganti.
- Jangan kirim data lokal ke server tanpa keputusan produk baru.
- Jangan simpan password admin, token atau secret di IndexedDB.
- Minimalisasi analytics/log; data pribadi tidak dikumpulkan tanpa kebutuhan dan kebijakan jelas.

## 9. Audit log

Catat tindakan sensitif: login dalam bentuk aman, create/update/publish/archive/delete konten, perubahan role/permission, setting dan maintenance. Hindari password/token/secret atau data personal yang tidak diperlukan. Log append-only pada alur aplikasi dan aksesnya terbatas.

## 10. Backup dan recovery

Tetapkan backup database/media berkala sesuai fasilitas hosting; uji restore, bukan hanya status backup; simpan salinan terpisah bila tersedia; batasi akses dan retensi backup; siapkan rollback migration/rilis.

## 11. Security testing

Authentication/authorization; CSRF/XSS/SQLi/IDOR; upload; session fixation/logout; dependency audit/secret scan; cache leakage; rate limit/abuse; backup restore drill.

## 12. Incident response

Catat tanggal, dampak, sistem terpengaruh, containment, kredensial yang perlu dirotasi, data terpapar, pemulihan dan tindakan pencegahan. Jika ada kebocoran, ikuti kewajiban hukum/kontrak yang berlaku dan komunikasikan secara bertanggung jawab.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 13. Security khusus banner dan media UI

- Upload gambar banner memakai validasi server-side atas MIME content, ekstensi, ukuran dan dimensi; nama file dibuat acak dan disimpan pada storage non-executable.
- Tolak SVG upload secara default kecuali ada sanitasi dan pipeline yang telah diuji.
- Validasi alt text, CTA target, skema URL, periode publikasi dan permission admin.
- CTA external hanya menerima URL HTTPS yang valid; tolak `javascript:`, `data:` dan skema lain yang tidak diperlukan.
- Jangan menampilkan gambar/logo pihak ketiga tanpa hak penggunaan; catat asal/lisensi aset bila relevan.
- Audit create/update/publish/archive/reorder banner; jangan hapus aset yang masih direferensikan.
- Sanitasi title/subtitle/CTA seperti data konten biasa; jangan render sebagai raw HTML.
- Cache gambar harus diperbarui saat asset diganti, tanpa menyajikan konten lama yang menyesatkan.
