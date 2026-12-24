# Glossary

| Istilah | Definisi dalam proyek |
|---|---|
| NURTALA | Nama brand platform digital Islami; bukan istilah Arab baku dan bukan akronim |
| Al-Qur'an Digital & Dakwah | Nama deskriptif proyek dan dokumentasi historis NURTALA |
| Al-Qur'an Digital | Pilar membaca dan menavigasi surat/ayat, terjemahan, tafsir dan audio |
| Ayat | Unit bacaan yang diidentifikasi dengan nomor surat dan nomor ayat |
| Mushaf | Edisi/tata letak fisik atau digital dari teks Al-Qur'an |
| MSI | Mushaf Standar Indonesia |
| Usmani | Jenis/karakter penulisan rasm yang menjadi target sesuai keputusan proyek |
| Mushaf Madinah | Edisi berbeda; tidak boleh dianggap sama dengan MSI |
| Mapping halaman/baris | Data yang menghubungkan ayat ke posisi halaman/baris edisi tertentu |
| Provider | Layanan eksternal sumber data |
| Provider adapter | Lapisan yang menerjemahkan kontrak provider ke kontrak internal |
| DTO | Data Transfer Object; representasi data terstruktur antar-lapisan |
| API | Application Programming Interface |
| REST | Gaya komunikasi API melalui HTTP resource dan method |
| PWA | Progressive Web App, aplikasi web dengan kapabilitas instalasi/offline |
| Service Worker | Script browser yang mengendalikan caching dan request tertentu |
| Cache Storage | Penyimpanan response web terkelola service worker |
| IndexedDB | Database lokal browser untuk data terstruktur |
| App shell | Struktur inti aplikasi yang dapat dimuat tanpa seluruh konten dinamis |
| Offline-first | Pendekatan yang merancang fitur untuk koneksi terputus |
| Inertia.js | Lapisan integrasi navigasi/server response antara Laravel dan Vue |
| RBAC | Role-Based Access Control; hak akses melalui role dan permission |
| Permission | Izin spesifik untuk melakukan aksi |
| Audit log | Catatan tindakan penting dan aktor/waktu terkait |
| Draft | Konten belum dipublikasikan |
| Published | Konten aktif untuk pembaca publik |
| Archived | Konten diarsipkan dan tidak tampil pada listing aktif |
| Slug | Bagian URL yang mudah dibaca dan stabil |
| Canonical URL | URL utama untuk mengurangi duplikasi indeks |
| RTL | Right-to-left, arah teks dari kanan ke kiri |
| Qari | Pelantun bacaan Al-Qur'an |
| Murottal | Rekaman bacaan Al-Qur'an |
| Imsak | Waktu pengingat berhenti makan sebelum Subuh sesuai jadwal; bukan pengganti masuknya waktu Subuh |
| Hijriah | Sistem kalender Islam |
| Khatam | Menyelesaikan bacaan Al-Qur'an |
| Hafalan | Proses mengingat/menghafal ayat |
| Contract test | Pengujian agar request/response sesuai kontrak provider |
| Acceptance criteria | Kondisi terukur agar kebutuhan diterima |
| MVP | Minimum Viable Product; rilis awal dengan fungsi inti yang berjalan |
| Post-MVP | Fitur yang sengaja ditunda setelah MVP |
| PENDING VERIFICATION | Belum terbukti/terkonfirmasi dan tidak boleh dianggap final |
| VERIFIED | Telah diuji dan tersedia bukti yang dapat diperiksa |

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 5. Istilah UI dan motion

- **Hero banner:** panel gambar utama berisi pesan/CTA pada bagian atas Home; di NURTALA harus dinamis dan dikelola admin.
- **Responsive asset:** gambar berbeda/bervariasi untuk viewport mobile dan desktop.
- **Scroll reveal:** animasi elemen saat memasuki viewport ketika pengguna scroll.
- **Page/route transition:** transisi visual saat berpindah route/halaman.
- **Micro-interaction:** feedback animasi kecil ketika tombol, kartu, player, atau tasbih digunakan.
- **Reduced motion:** mode yang mengurangi/menghapus animasi berdasarkan preferensi aksesibilitas perangkat.
- **Horizontal overflow:** konten lebih lebar daripada viewport/kontainer sehingga pengguna harus menggeser ke samping.
- **Visual regression:** proses membandingkan screenshot implementasi dengan gambar acuan untuk mendeteksi perubahan tampilan.
