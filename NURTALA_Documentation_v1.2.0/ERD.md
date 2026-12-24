# Entity Relationship Design (ERD)

## 1. Prinsip pemisahan data

Database MySQL menyimpan akun admin, role/permission, konten editorial, taxonomy, referensi, konfigurasi dan audit. Bookmark serta progres pembaca disimpan pada IndexedDB perangkat untuk MVP. Data Al-Qur'an dari provider tidak otomatis disalin ke MySQL; persistensi tergantung izin provider dan keputusan data.

Identitas ayat dipisahkan dari edisi mushaf. Kunci identitas ayat adalah pasangan `surah_number + ayah_number`. Pemetaan halaman/baris MSI menjadi model terpisah dan hanya dibuat setelah data valid.

## 2. Entitas server

### `users`

Akun admin/editor: `id` PK, `name`, `email` atau identifier login yang diputuskan setelah audit, `password` hash, `is_active`, `email_verified_at` nullable bila diperlukan, `last_login_at` nullable, timestamps. Identifier login harus unique. Password tidak pernah disimpan plaintext.

### RBAC

- `roles`: `id` PK, `name`, `slug` unique, `description`, timestamps.
- `permissions`: `id` PK, `name`, `slug` unique, `module`, `description`.
- `role_user`: `user_id` FK → users, `role_id` FK → roles; unique gabungan.
- `permission_role`: `role_id` FK → roles, `permission_id` FK → permissions; unique gabungan.

Nama role final (misalnya super admin/editor) ditentukan setelah kebutuhan admin dipetakan. Authorization tidak boleh ditanam hanya di frontend.

### `categories`

`id` PK, `name`, `slug` unique, `description` nullable, `parent_id` nullable FK self-reference bila hierarki diperlukan, `is_active`, timestamps.

### `tags`

`id` PK, `name`, `slug` unique, timestamps.

### `articles`

`id` PK, `author_id` FK → users, `title`, `slug` unique, `excerpt`, `body`, `status` (draft/published/archived), `featured_image_path` nullable, `published_at` nullable, timestamps. Index pada status + published_at, slug, author_id.

### `hadiths`

`id` PK, `title` nullable, `arabic_text`, `translation` nullable, `transliteration` nullable, `narrator` nullable, `collection_name`, `reference_number` nullable, `grading` nullable, `verification_status` (unreviewed/reviewed/needs_correction konseptual), `status`, `author_id` FK → users, `published_at`, timestamps. Item tidak boleh dipublikasikan tanpa referensi minimum dan review sesuai kebijakan editorial.

### `study_events`

`id` PK, `title`, `slug` unique, `description`, `speaker` nullable, `organizer` nullable, `starts_at`, `ends_at` nullable, `timezone`, `location_text` nullable, `registration_url` nullable, `status`, `published_at`, `author_id` FK → users, timestamps.

### Pivot taxonomy

`article_category`, `article_tag`, `hadith_category`, `study_event_category`: FK ke konten dan taxonomy, unique gabungan untuk mencegah relasi ganda. Cascade harus dirancang hati-hati supaya data referensi/audit tidak hilang.

### `source_references`

`id` PK, `title`, `publisher` nullable, `author` nullable, `source_type` (book, official_website, journal, API, audio, other), `url` nullable, `identifier` nullable (ISBN/nomor kitab/DOI), `accessed_at` nullable, `license_note` nullable, `attribution_text` nullable, `verification_status`, `verified_by` FK → users nullable, `verified_at` nullable, timestamps.

Relasi konten dapat memakai pivot domain-spesifik `content_source` dengan `content_type`, `content_id`, `source_reference_id`, `relationship_note`. Jika polymorphic, validasi dan cascade harus ditangani eksplisit karena database mungkin tidak menegakkan FK polymorphic.

### `app_settings`

`id` PK, `key` unique, `value` text/JSON, `type`, `description`, `updated_by` FK → users nullable, timestamps. Jangan simpan secret di setting yang dapat dibaca frontend.

### `audit_logs`

`id` PK, `actor_user_id` FK → users nullable (system actor), `action`, `entity_type`, `entity_id` nullable, `before_snapshot` JSON nullable, `after_snapshot` JSON nullable, `request_id`, `created_at`. Minimalkan data sensitif; jangan merekam password/token. Append-only pada level aplikasi; perubahan maintenance dibatasi dan dicatat.

## 3. Data lokal IndexedDB

| Object store | Key utama | Field konseptual |
|---|---|---|
| `bookmarks` | `id` | `surah_number`, `ayah_number`, `created_at`, `note` opsional |
| `last_read` | singleton | `surah_number`, `ayah_number`, `mode`, `updated_at` |
| `reading_goals` | `id` | `target_type`, `target_value`, `period`, `started_at`, `active` |
| `khatam_goals` | `id` | `start_date`, `target_date`, `plan_type`, `progress_state` |
| `memorization_progress` | compound key | `surah_number`, `ayah_number`/range, `status`, `updated_at` |
| `local_activity` | `id` | `activity_type`, `surah_number`, `ayah_number`, `occurred_at` |
| `preferences` | `key` | preferensi tampilan/pembaca |
| `cached_provider_data` | `cache_key` | hanya jika diizinkan; `source`, `retrieved_at`, `expires_at`, `payload` |

IndexedDB tidak disinkronkan ke server pada MVP. Informasikan bahwa membersihkan data browser dapat menghapus progres.

## 4. Identitas ayat dan edisi mushaf

### Identitas kanonik ayat

`quran_verse_identity` adalah model konseptual (tidak harus tabel server) dengan `surah_number` (1–114) dan `ayah_number` sesuai batas surat; unique gabungan `(surah_number, ayah_number)`. Metadata teks provider disimpan/di-cache terpisah sesuai izin.

### Edisi Mushaf

Model masa depan yang terpisah:
- `mushaf_editions`: `id`, `code` (misalnya MSI_USMANI), `name`, `script_style`, `publisher/source`, `version`, `license_status`, `verified_at`.
- `mushaf_page_mappings`: `id`, `edition_id` FK, `surah_number`, `ayah_number`, `page_number`, `line_start`/`line_end` nullable dan metadata posisi sesuai spesifikasi sumber.

Jangan mengasumsikan jumlah halaman/baris MSI. Field harus mengikuti definisi dataset yang sah, bukan estimasi.

## 5. Relasi ringkas

```text
users ──< role_user >── roles ──< permission_role >── permissions
users ──< articles / hadiths / study_events / audit_logs
articles ──< article_category >── categories
articles ──< article_tag >── tags
hadiths ──< hadith_category >── categories
study_events ──< study_event_category >── categories
content ──< content_source >── source_references
users ──< app_settings (updated_by)

Browser IndexedDB: bookmarks, last_read, goals, memorization_progress,
local_activity, preferences
```

## 6. Index, constraint, dan integritas

- Semua FK menggunakan tipe yang sama dengan PK.
- Slug dan identifier login unique; pivot memakai unique gabungan.
- `status` dibatasi pada nilai yang dikenal; `published_at` wajib untuk status published.
- Waktu kajian divalidasi terhadap zona waktu.
- Audit log tidak terkena cascade delete aktor; gunakan nullable actor atau soft-delete.
- Gunakan transaction pada operasi database multi-langkah.

## 7. Catatan migrasi

Sebelum migration dibuat, audit skema repository. Jika sudah ada tabel sepadan, lakukan mapping dan migration tambahan; jangan mengganti atau menghapus skema existing tanpa analisis dampak dan backup.

---
**Versi:** 1.2.0 · **Tanggal:** 19 Desember 2026.


## 8. Entitas `home_banners` (wajib untuk Home dinamis)

Home membutuhkan hero image yang dapat diubah dari admin. Rancangan tabel konseptual:

`home_banners`: `id` PK, `label` nullable, `title`, `subtitle` nullable, `image_mobile_path`, `image_desktop_path` nullable, `image_alt`, `cta_label` nullable, `cta_type` (`none/internal/external`), `cta_target` nullable, `sort_order`, `status` (`draft/scheduled/published/archived`), `starts_at` nullable, `ends_at` nullable, `created_by` FK → `users`, `updated_by` FK → `users`, timestamps.

Aturan:
- `title`, `image_mobile_path` (atau media responsive yang disetujui), dan `image_alt` wajib saat publish.
- `ends_at` harus lebih besar dari `starts_at` bila keduanya tersedia.
- CTA external hanya HTTPS dan divalidasi; internal harus mengarah ke route yang diizinkan.
- Index pada `status`, `starts_at`, `ends_at`, `sort_order`.
- `created_by`/`updated_by` tetap nullable sesuai kebijakan user/system actor, tetapi jika terhubung harus menjaga audit history.
- Media tidak disimpan sebagai blob besar di row; simpan path/storage key dan metadata file pada storage yang aman.
- `home_banners` terhubung ke users melalui created_by/updated_by. Audit perubahan dicatat di `audit_logs`.
- Minimal satu banner aktif atau fallback brand harus tersedia untuk Home production.

Jika repository sudah memiliki tabel banners/media/settings yang sepadan, petakan model existing dan hindari membuat entitas duplikat. Migration hanya disiapkan setelah audit schema.

### Relasi tambahan

```text
users ──< home_banners (created_by / updated_by)
home_banners ──> media storage (path/key; bukan blob di row)
home_banners ──< audit_logs (entity_type/entity_id)
```
