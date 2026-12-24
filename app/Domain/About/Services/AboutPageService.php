<?php

declare(strict_types=1);

namespace App\Domain\About\Services;

use App\Models\AppSetting;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use JsonException;

class AboutPageService
{
    public const SETTING_KEY = 'about_page_content';

    private const MAX_JSON_BYTES = 60000;

    /**
     * Konten bawaan netral tanpa klaim/kontak fiktif.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [
            'page_title' => 'About me || NURTALA',
            'subtitle' => "Platform digital Islami untuk Al-Qur'an Digital, pembelajaran, ibadah harian, dan berbagi kebaikan.",
            'description' => "NURTALA membantu pengguna membaca Al-Qur'an, berlatih hafalan, memantau jadwal ibadah harian, serta membaca artikel dan hadis dengan rujukan yang jelas dalam satu aplikasi web yang ringan.",
            'vision' => '',
            'missions' => [
                "Menyajikan pengalaman membaca Al-Qur'an dan ibadah harian yang bersih, nyaman, dan mudah diakses di perangkat mobile maupun desktop.",
                'Menampilkan konten edukasi dan hadis yang dilengkapi rujukan yang dapat ditelusuri.',
                'Menjaga privasi pengguna dengan menyimpan data aktivitas personal di browser perangkat pada versi saat ini.',
            ],
            'sources' => [
                [
                    'category' => "Al-Qur'an & Tafsir",
                    'name' => 'EQuran.id',
                    'url' => 'https://equran.id',
                    'note' => 'Sumber data teks surat, ayat, transliterasi, terjemahan Indonesia, dan tafsir. Ketentuan penggunaan dan hak cipta masing-masing jenis konten mengikuti kebijakan penyedia.',
                ],
                [
                    'category' => 'Audio Murottal',
                    'name' => 'EQuran.id',
                    'url' => 'https://equran.id',
                    'note' => 'Audio murottal dialirkan (streaming) langsung dari layanan penyedia tanpa pengunduhan otomatis.',
                ],
                [
                    'category' => 'Jadwal Salat & Imsakiyah',
                    'name' => 'EQuran.id',
                    'url' => 'https://equran.id',
                    'note' => 'Data wilayah, jadwal salat harian per kabupaten/kota di Indonesia, dan jadwal imsakiyah khusus Ramadan.',
                ],
                [
                    'category' => 'Doa & Zikir',
                    'name' => 'EQuran.id',
                    'url' => 'https://equran.id',
                    'note' => 'Kumpulan doa harian dari layanan penyedia.',
                ],
                [
                    'category' => 'Artikel & Hadis',
                    'name' => 'Tim Editorial NURTALA',
                    'url' => '',
                    'note' => 'Artikel dan hadis yang dikurasi melalui Panel Admin beserta rujukan kitab atau sumber terkait.',
                ],
            ],
            'privacy_title' => 'Privasi & Penyimpanan Data Lokal',
            'privacy_body' => "Pada versi saat ini, bookmark, terakhir dibaca, target bacaan harian, target khatam, progres hafalan, hitungan tasbih, dan preferensi bacaan disimpan langsung di browser perangkat Anda tanpa perlu login.\n\nData tersebut tidak dikirim ke server dan tidak berpindah otomatis antarperangkat. Jika data browser dibersihkan, penyimpanan perangkat dihapus, atau Anda berganti perangkat, data lokal tersebut dapat hilang.",
            'disclaimer_body' => "Jadwal salat dan imsakiyah ditampilkan sebagai acuan informasi sesuai data penyedia. Untuk kepastian waktu ibadah setempat, tetap merujuk pada ketetapan otoritas keagamaan dan jadwal resmi wilayah Anda.\n\nTafsir merupakan penjelasan terpisah dari teks ayat Al-Qur'an.",
            'maintainer_name' => '',
            'contact_email' => '',
            'contact_links' => [],
            'meta_title' => 'Terms of Service | Nurtala-Apps',
            'meta_description' => "Informasi aplikasi NURTALA, daftar sumber data Al-Qur'an, audio, doa, jadwal salat, serta kebijakan privasi data lokal.",
        ];
    }

    /**
     * Data mentah untuk form admin (tanpa mengisi fallback email dari Pengaturan Umum).
     *
     * @return array<string, mixed>
     */
    public function getRawContent(): array
    {
        $row = AppSetting::query()->where('key', self::SETTING_KEY)->first();

        return $this->mergeWithDefaults($row?->value);
    }

    /**
     * Data aman untuk halaman publik /tentang (termasuk fallback dari Pengaturan Umum).
     *
     * @return array<string, mixed>
     */
    public function getPublicContent(): array
    {
        $row = AppSetting::query()->where('key', self::SETTING_KEY)->first();
        $content = $this->mergeWithDefaults($row?->value);

        $siteName = trim((string) (AppSetting::getValue('site_name', 'NURTALA') ?? 'NURTALA'));
        if ($siteName === '') {
            $siteName = 'NURTALA';
        }

        $siteTagline = trim((string) (AppSetting::getValue('site_tagline', '') ?? ''));
        $generalEmail = trim((string) (AppSetting::getValue('contact_email', '') ?? ''));

        $subtitle = trim((string) ($content['subtitle'] ?? ''));
        if ($subtitle === '' && $siteTagline !== '') {
            $subtitle = $siteTagline;
        }

        $contactEmail = trim((string) ($content['contact_email'] ?? ''));
        if ($contactEmail === '' && $generalEmail !== '' && filter_var($generalEmail, FILTER_VALIDATE_EMAIL)) {
            $contactEmail = $generalEmail;
        }

        $updatedAtLabel = null;
        if ($row?->updated_at !== null) {
            $updatedAtLabel = $row->updated_at
                ->copy()
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('d F Y, H:i') . ' WIB';
        }

        return [
            'site_name' => $siteName,
            'page_title' => $content['page_title'],
            'subtitle' => $subtitle,
            'description' => $content['description'],
            'vision' => $content['vision'],
            'missions' => $content['missions'],
            'sources' => array_values(array_map(function (array $item): array {
                return [
                    'category' => $item['category'],
                    'name' => $item['name'],
                    'url' => $this->normalizeHttpsUrl($item['url'] ?? ''),
                    'note' => $item['note'],
                ];
            }, $content['sources'])),
            'privacy_title' => $content['privacy_title'],
            'privacy_body' => $content['privacy_body'],
            'disclaimer_body' => $content['disclaimer_body'],
            'maintainer_name' => $content['maintainer_name'],
            'contact_email' => $contactEmail,
            'contact_links' => array_values(array_filter(
                array_map(function (array $item): array {
                    return [
                        'label' => $item['label'],
                        'url' => $this->normalizeHttpsUrl($item['url'] ?? ''),
                    ];
                }, $content['contact_links']),
                fn (array $item): bool => $item['label'] !== '' && $item['url'] !== ''
            )),
            'meta_title' => $content['meta_title'],
            'meta_description' => $content['meta_description'],
            'updated_at_label' => $updatedAtLabel,
        ];
    }

    public function getUpdatedAtIso(): ?string
    {
        $row = AppSetting::query()->where('key', self::SETTING_KEY)->first(['updated_at']);

        return $row?->updated_at?->toIso8601String();
    }

    public function getLastModifiedAtom(): ?string
    {
        $row = AppSetting::query()->where('key', self::SETTING_KEY)->first(['updated_at']);

        return $row?->updated_at?->toAtomString();
    }

    /**
     * Normalisasi data tervalidasi sebelum disimpan.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public function normalize(array $validated): array
    {
        $missions = [];
        foreach ((array) ($validated['missions'] ?? []) as $mission) {
            $trimmed = trim((string) $mission);
            if ($trimmed !== '') {
                $missions[] = $trimmed;
            }
        }

        $sources = [];
        foreach ((array) ($validated['sources'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $category = trim((string) ($item['category'] ?? ''));
            $name = trim((string) ($item['name'] ?? ''));
            if ($category === '' || $name === '') {
                continue;
            }
            $sources[] = [
                'category' => $category,
                'name' => $name,
                'url' => $this->normalizeHttpsUrl((string) ($item['url'] ?? '')),
                'note' => trim((string) ($item['note'] ?? '')),
            ];
        }

        $contactLinks = [];
        foreach ((array) ($validated['contact_links'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $label = trim((string) ($item['label'] ?? ''));
            $url = $this->normalizeHttpsUrl((string) ($item['url'] ?? ''));
            if ($label === '' || $url === '') {
                continue;
            }
            $contactLinks[] = [
                'label' => $label,
                'url' => $url,
            ];
        }

        return [
            'page_title' => trim((string) ($validated['page_title'] ?? 'Tentang NURTALA')),
            'subtitle' => trim((string) ($validated['subtitle'] ?? '')),
            'description' => trim((string) ($validated['description'] ?? '')),
            'vision' => trim((string) ($validated['vision'] ?? '')),
            'missions' => array_values($missions),
            'sources' => array_values($sources),
            'privacy_title' => trim((string) ($validated['privacy_title'] ?? 'Privasi & Penyimpanan Data Lokal')),
            'privacy_body' => trim((string) ($validated['privacy_body'] ?? '')),
            'disclaimer_body' => trim((string) ($validated['disclaimer_body'] ?? '')),
            'maintainer_name' => trim((string) ($validated['maintainer_name'] ?? '')),
            'contact_email' => trim((string) ($validated['contact_email'] ?? '')),
            'contact_links' => array_values($contactLinks),
            'meta_title' => trim((string) ($validated['meta_title'] ?? '')),
            'meta_description' => trim((string) ($validated['meta_description'] ?? '')),
        ];
    }

    /**
     * Encode ke JSON dan pastikan muat pada kolom TEXT MySQL.
     *
     * @param  array<string, mixed>  $normalized
     *
     * @throws ValidationException
     */
    public function encodeForStorage(array $normalized): string
    {
        try {
            $json = json_encode(
                $normalized,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'description' => 'Data halaman Tentang gagal diproses menjadi JSON yang valid.',
            ]);
        }

        if (strlen($json) > self::MAX_JSON_BYTES) {
            throw ValidationException::withMessages([
                'description' => 'Ukuran total konten halaman Tentang melebihi batas penyimpanan. Ringkas beberapa teks atau daftar sumber.',
            ]);
        }

        return $json;
    }

    /**
     * Ringkasan aman untuk audit_logs.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function snapshot(array $content): array
    {
        return [
            'page_title' => (string) ($content['page_title'] ?? ''),
            'sources_count' => count((array) ($content['sources'] ?? [])),
            'missions_count' => count((array) ($content['missions'] ?? [])),
            'contact_email' => (string) ($content['contact_email'] ?? ''),
            'contact_links_count' => count((array) ($content['contact_links'] ?? [])),
            'meta_title' => (string) ($content['meta_title'] ?? ''),
            'content_hash' => substr(hash('sha256', (string) json_encode($content)), 0, 16),
        ];
    }

    public function isValidHttpsUrl(string $raw): bool
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return true;
        }

        return $this->normalizeHttpsUrl($trimmed) !== '';
    }

    private function normalizeHttpsUrl(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return '';
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if ($scheme !== 'https' || $host === '') {
            return '';
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return '';
        }

        return $trimmed;
    }

    /**
     * @return array<string, mixed>
     */
    private function mergeWithDefaults(?string $rawJson): array
    {
        $defaults = $this->defaults();

        if ($rawJson === null || trim($rawJson) === '') {
            return $defaults;
        }

        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $missions = array_key_exists('missions', $decoded) && is_array($decoded['missions'])
            ? array_values(array_filter(array_map(fn ($v): string => trim((string) $v), $decoded['missions']), fn (string $v): bool => $v !== ''))
            : $defaults['missions'];

        $sources = $defaults['sources'];
        if (array_key_exists('sources', $decoded) && is_array($decoded['sources'])) {
            $sources = [];
            foreach ($decoded['sources'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $category = trim((string) ($item['category'] ?? ''));
                $name = trim((string) ($item['name'] ?? ''));
                if ($category === '' || $name === '') {
                    continue;
                }
                $sources[] = [
                    'category' => $category,
                    'name' => $name,
                    'url' => $this->normalizeHttpsUrl((string) ($item['url'] ?? '')),
                    'note' => trim((string) ($item['note'] ?? '')),
                ];
            }
        }

        $contactLinks = [];
        if (array_key_exists('contact_links', $decoded) && is_array($decoded['contact_links'])) {
            foreach ($decoded['contact_links'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $label = trim((string) ($item['label'] ?? ''));
                $url = $this->normalizeHttpsUrl((string) ($item['url'] ?? ''));
                if ($label === '' || $url === '') {
                    continue;
                }
                $contactLinks[] = [
                    'label' => $label,
                    'url' => $url,
                ];
            }
        }

        return [
            'page_title' => array_key_exists('page_title', $decoded) ? trim((string) $decoded['page_title']) : $defaults['page_title'],
            'subtitle' => array_key_exists('subtitle', $decoded) ? trim((string) $decoded['subtitle']) : $defaults['subtitle'],
            'description' => array_key_exists('description', $decoded) ? trim((string) $decoded['description']) : $defaults['description'],
            'vision' => array_key_exists('vision', $decoded) ? trim((string) $decoded['vision']) : $defaults['vision'],
            'missions' => $missions,
            'sources' => $sources,
            'privacy_title' => array_key_exists('privacy_title', $decoded) ? trim((string) $decoded['privacy_title']) : $defaults['privacy_title'],
            'privacy_body' => array_key_exists('privacy_body', $decoded) ? trim((string) $decoded['privacy_body']) : $defaults['privacy_body'],
            'disclaimer_body' => array_key_exists('disclaimer_body', $decoded) ? trim((string) $decoded['disclaimer_body']) : $defaults['disclaimer_body'],
            'maintainer_name' => array_key_exists('maintainer_name', $decoded) ? trim((string) $decoded['maintainer_name']) : $defaults['maintainer_name'],
            'contact_email' => array_key_exists('contact_email', $decoded) ? trim((string) $decoded['contact_email']) : $defaults['contact_email'],
            'contact_links' => $contactLinks,
            'meta_title' => array_key_exists('meta_title', $decoded) ? trim((string) $decoded['meta_title']) : $defaults['meta_title'],
            'meta_description' => array_key_exists('meta_description', $decoded) ? trim((string) $decoded['meta_description']) : $defaults['meta_description'],
        ];
    }
}