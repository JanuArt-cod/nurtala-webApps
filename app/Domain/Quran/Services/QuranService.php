<?php

declare(strict_types=1);

namespace App\Domain\Quran\Services;

use App\Domain\Quran\Contracts\QuranProvider;
use App\Domain\Shared\Exceptions\ProviderException;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;

final class QuranService
{
    private const CACHE_PREFIX = 'nurtala:equran:quran-v2';

    private const CACHE_SCHEMA_VERSION = 'v1';

    public function __construct(
        private readonly QuranProvider $quranProvider,
        private readonly ConfigRepository $config,
        private readonly CacheRepository $cache,
    ) {}

    public function isCacheAllowed(): bool
    {
        return (bool) data_get($this->equranConfig(), 'cache.enabled', false);
    }

    public function isTafsirEnabled(): bool
    {
        return (bool) data_get($this->equranConfig(), 'quran_features.display_tafsir', true);
    }

    /**
     * @return array{name: string, url: string}
     */
    public function attribution(): array
    {
        $attribution = (array) data_get($this->equranConfig(), 'attribution', []);

        return [
            'name' => (string) ($attribution['name'] ?? 'EQuran.id'),
            'url' => (string) ($attribution['url'] ?? 'https://equran.id'),
        ];
    }

    /**
     * @return array{
     *     display_transliteration: bool,
     *     display_translation: bool,
     *     display_tafsir: bool,
     *     audio_streaming: bool,
     *     audio_download_allowed: bool,
     *     msi_page_mode_enabled: bool,
     *     content_cache_allowed: bool,
     *     offline_allowed: bool
     * }
     */
    public function featureFlags(): array
    {
        $cfg = $this->equranConfig();
        $cacheEnabled = (bool) data_get($cfg, 'cache.enabled', false);

        return [
            'display_transliteration' => (bool) data_get($cfg, 'quran_features.display_transliteration', true),
            'display_translation' => (bool) data_get($cfg, 'quran_features.display_translation', true),
            'display_tafsir' => (bool) data_get($cfg, 'quran_features.display_tafsir', true),
            'audio_streaming' => (bool) data_get($cfg, 'quran_features.audio_streaming', true),
            // Terkunci mati sesuai SKILL.md §4.3 & §8.4 sampai izin audio & validasi MSI selesai.
            'audio_download_allowed' => false,
            'msi_page_mode_enabled' => false,
            'content_cache_allowed' => $cacheEnabled,
            'offline_allowed' => false,
        ];
    }

    /**
     * Mengambil data katalog mentah 114 surat (tervalidasi adapter).
     * Di-cache hanya jika config('equran.cache.enabled') === true.
     *
     * @return array<string, mixed>
     */
    public function getSurahListData(): array
    {
        return $this->rememberIfAllowed(
            key: $this->cacheKey('surahs'),
            resolver: fn (): array => $this->quranProvider->listSurahs()->toArray(),
        );
    }

    /**
     * Payload ringkas untuk halaman /quran (tanpa audio_full & deskripsi panjang agar ringan).
     *
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        $listData = $this->getSurahListData();

        $surahs = array_map(
            static fn (array $surah): array => [
                'number' => $surah['number'],
                'slug' => $surah['slug'],
                'arabic_name' => $surah['arabic_name'],
                'latin_name' => $surah['latin_name'],
                'ayah_count' => $surah['ayah_count'],
                'revelation_place' => $surah['revelation_place'],
                'meaning_id' => $surah['meaning_id'],
            ],
            $listData['surahs'],
        );

        return [
            'source' => $this->publicSourceMeta($listData['source']),
            'total_surahs' => $listData['total_surahs'],
            'total_ayahs' => $listData['total_ayahs'],
            'surahs' => $surahs,
            'features' => $this->featureFlags(),
        ];
    }

    /**
     * @param  array<string, mixed>  $listData
     * @return array<string, mixed>|null
     */
    public function findSurahInList(string $slug, array $listData): ?array
    {
        foreach ($listData['surahs'] as $surah) {
            if (($surah['slug'] ?? null) === $slug) {
                return $surah;
            }
        }

        return null;
    }

    /**
     * Membangun payload halaman pembaca /quran/surah/{slug} tanpa memanggil ulang /surat.
     *
     * @param  array<string, mixed>  $summary
     * @param  array<string, mixed>  $listData
     * @return array{detail: array<string, mixed>, surah_options: list<array<string, int|string>>}
     */
    public function buildSurahPage(array $summary, array $listData): array
    {
        $surahNumber = (int) $summary['number'];
        $rawDetail = $this->fetchSurahDetail($surahNumber);
        $features = $this->featureFlags();

        $surah = $rawDetail['surah'];
        if (! $features['audio_streaming']) {
            $surah['audio_full'] = [];
        }

        $verses = array_map(
            static function (array $verse) use ($features): array {
                return [
                    'surah_number' => $verse['surah_number'],
                    'ayah_number' => $verse['ayah_number'],
                    // Verbatim byte-for-byte tanpa normalisasi/trim.
                    'arabic_text' => $verse['arabic_text'],
                    'transliteration' => $features['display_transliteration'] ? $verse['transliteration'] : null,
                    'translation_id' => $features['display_translation'] ? $verse['translation_id'] : null,
                    'audio' => $features['audio_streaming'] ? $verse['audio'] : [],
                ];
            },
            $rawDetail['verses'],
        );

        $surahOptions = array_map(
            static fn (array $item): array => [
                'number' => $item['number'],
                'slug' => $item['slug'],
                'latin_name' => $item['latin_name'],
                'ayah_count' => $item['ayah_count'],
            ],
            $listData['surahs'],
        );

        return [
            'detail' => [
                'source' => $this->publicSourceMeta($rawDetail['source']),
                'surah' => $surah,
                'verses' => $verses,
                'previous_surah' => $rawDetail['previous_surah'],
                'next_surah' => $rawDetail['next_surah'],
                'features' => $features,
            ],
            'surah_options' => $surahOptions,
        ];
    }

    /**
     * Mengambil tafsir per surat untuk endpoint lazy-load. Mengembalikan null jika surat/tafsir tidak ada.
     *
     * @return array<string, mixed>|null
     */
    public function getTafsirBySlug(string $slug): ?array
    {
        $listData = $this->getSurahListData();
        $summary = $this->findSurahInList($slug, $listData);

        if ($summary === null) {
            return null;
        }

        $rawTafsir = $this->fetchTafsir((int) $summary['number']);
        if ($rawTafsir === null) {
            return null;
        }

        return [
            'source' => $this->publicSourceMeta($rawTafsir['source']),
            'surah' => [
                'number' => $rawTafsir['surah']['number'],
                'slug' => $rawTafsir['surah']['slug'],
                'arabic_name' => $rawTafsir['surah']['arabic_name'],
                'latin_name' => $rawTafsir['surah']['latin_name'],
                'ayah_count' => $rawTafsir['surah']['ayah_count'],
            ],
            // Diteruskan apa adanya tanpa mutasi teks tafsir.
            'items' => $rawTafsir['items'],
            'features' => $this->featureFlags(),
        ];
    }

    /**
     * Memetakan ProviderException ke payload aman untuk publik (tanpa host internal/stack trace).
     *
     * @return array{
     *     status: int,
     *     retry_after_seconds: ?int,
     *     payload: array{code: string, message: string, retryable: bool, retry_after_seconds: ?int}
     * }
     */
    public function mapProviderError(ProviderException $e): array
    {
        return match ($e->errorType) {
            ProviderException::TYPE_RATE_LIMITED => [
                'status' => 429,
                'retry_after_seconds' => $e->retryAfterSeconds ?? 30,
                'payload' => [
                    'code' => 'provider_rate_limited',
                    'message' => "Layanan data Al-Qur'an sedang membatasi permintaan. Silakan coba lagi beberapa saat.",
                    'retryable' => true,
                    'retry_after_seconds' => $e->retryAfterSeconds ?? 30,
                ],
            ],
            ProviderException::TYPE_TIMEOUT, ProviderException::TYPE_CONNECTION => [
                'status' => 503,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_unavailable',
                    'message' => "Layanan data Al-Qur'an sedang tidak dapat dijangkau. Silakan coba beberapa saat lagi.",
                    'retryable' => true,
                    'retry_after_seconds' => null,
                ],
            ],
            ProviderException::TYPE_SERVER_ERROR => [
                'status' => 503,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_server_error',
                    'message' => "Sumber data Al-Qur'an sedang mengalami gangguan sementara. Silakan coba lagi nanti.",
                    'retryable' => true,
                    'retry_after_seconds' => null,
                ],
            ],
            ProviderException::TYPE_CONTRACT_VIOLATION, ProviderException::TYPE_INVALID_JSON => [
                'status' => 503,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_data_invalid',
                    'message' => "Data Al-Qur'an belum dapat ditampilkan saat ini demi menjaga keakuratan bacaan. Silakan coba kembali nanti.",
                    'retryable' => false,
                    'retry_after_seconds' => null,
                ],
            ],
            default => [
                'status' => 503,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_error',
                    'message' => "Data Al-Qur'an belum dapat dimuat saat ini. Silakan coba kembali.",
                    'retryable' => true,
                    'retry_after_seconds' => null,
                ],
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchSurahDetail(int $surahNumber): array
    {
        return $this->rememberIfAllowed(
            key: $this->cacheKey("surah:{$surahNumber}"),
            resolver: fn (): array => $this->quranProvider->getSurah($surahNumber)->toArray(),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchTafsir(int $surahNumber): ?array
    {
        if (! $this->isCacheAllowed()) {
            return $this->quranProvider->getTafsir($surahNumber)?->toArray();
        }

        $key = $this->cacheKey("tafsir:{$surahNumber}");
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $fresh = $this->quranProvider->getTafsir($surahNumber)?->toArray();
        if ($fresh !== null) {
            $this->cache->put($key, $fresh, $this->cacheTtlSeconds());
        }

        return $fresh;
    }

    /**
     * @param  callable(): array<string, mixed>  $resolver
     * @return array<string, mixed>
     */
    private function rememberIfAllowed(string $key, callable $resolver): array
    {
        if (! $this->isCacheAllowed()) {
            return $resolver();
        }

        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $fresh = $resolver();
        $this->cache->put($key, $fresh, $this->cacheTtlSeconds());

        return $fresh;
    }

    private function cacheKey(string $segment): string
    {
        return self::CACHE_PREFIX . ':' . $segment . ':' . self::CACHE_SCHEMA_VERSION;
    }

    private function cacheTtlSeconds(): int
    {
        $configured = (int) data_get($this->equranConfig(), 'cache.max_ttl_seconds.quran_v2', 3600);

        return max(1, min($configured, 86400));
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array<string, mixed>
     */
    private function publicSourceMeta(array $source): array
    {
        return [
            'provider' => $source['provider'],
            'contract' => $source['contract'],
            'retrieved_at' => $source['retrieved_at'],
            'attribution' => $source['attribution'] ?? $this->attribution(),
            'cache_policy_version' => $source['cache_policy_version'],
            'content_cache_allowed' => $this->isCacheAllowed(),
            'offline_allowed' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function equranConfig(): array
    {
        return (array) $this->config->get('equran', []);
    }
}
