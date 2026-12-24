<?php

declare(strict_types=1);

namespace App\Domain\Worship\Services;

use App\Domain\Shared\DTOs\ProviderSourceMeta;
use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Worship\Contracts\DuaProvider;
use App\Domain\Worship\Contracts\PrayerScheduleProvider;
use App\Domain\Worship\Contracts\RamadanImsakiyahProvider;
use App\Domain\Worship\DTOs\DuaItem;
use App\Domain\Worship\DTOs\ImsakiyahDay;
use App\Domain\Worship\DTOs\PrayerScheduleDay;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;

final class WorshipService
{
    private const CACHE_PREFIX = 'nurtala:equran:worship';

    private const CACHE_SCHEMA_VERSION = 'v1';

    public function __construct(
        private readonly PrayerScheduleProvider $prayerProvider,
        private readonly RamadanImsakiyahProvider $imsakiyahProvider,
        private readonly DuaProvider $duaProvider,
        private readonly ConfigRepository $config,
        private readonly CacheRepository $cache,
    ) {}

    public function isCacheAllowed(): bool
    {
        return (bool) data_get($this->equranConfig(), 'cache.enabled', false);
    }

    public function isOfflineAllowed(): bool
    {
        return (bool) data_get($this->equranConfig(), 'cache.offline_allowed', false);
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
     * @return array{content_cache_allowed: bool, offline_allowed: bool, attribution: array{name: string, url: string}}
     */
    public function policyMeta(): array
    {
        return [
            'content_cache_allowed' => $this->isCacheAllowed(),
            'offline_allowed' => $this->isOfflineAllowed(),
            'attribution' => $this->attribution(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listPrayerProvinces(): array
    {
        return $this->rememberIfAllowed(
            contract: 'shalat_v2',
            key: $this->cacheKey('shalat-v2', 'provinces'),
            resolver: function (): array {
                $collection = $this->prayerProvider->listProvinces();

                return [
                    'source' => $this->mapSourceMeta($collection->source),
                    'level' => $collection->level,
                    'parent_province' => $collection->parentProvince,
                    'total' => count($collection->items),
                    'items' => $collection->items,
                ];
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function listPrayerRegencies(string $province): array
    {
        return $this->rememberIfAllowed(
            contract: 'shalat_v2',
            key: $this->cacheKey('shalat-v2', 'regencies:' . $this->paramHash([$province])),
            resolver: function () use ($province): array {
                $collection = $this->prayerProvider->listRegencies($province);

                return [
                    'source' => $this->mapSourceMeta($collection->source),
                    'level' => $collection->level,
                    'parent_province' => $collection->parentProvince,
                    'total' => count($collection->items),
                    'items' => $collection->items,
                ];
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getMonthlyPrayerSchedule(string $province, string $regency, int $month, int $year): array
    {
        return $this->rememberIfAllowed(
            contract: 'shalat_v2',
            key: $this->cacheKey('shalat-v2', "schedule:{$year}-{$month}:" . $this->paramHash([$province, $regency])),
            resolver: function () use ($province, $regency, $month, $year): array {
                $schedule = $this->prayerProvider->getMonthlySchedule($province, $regency, $month, $year);

                return [
                    'source' => $this->mapSourceMeta($schedule->source),
                    'province' => $schedule->province,
                    'regency' => $schedule->regency,
                    'month' => $schedule->month,
                    'month_name' => $schedule->monthName,
                    'year' => $schedule->year,
                    'days' => array_map(
                        static fn (PrayerScheduleDay $day): array => [
                            'day' => $day->day,
                            'date' => $day->date,
                            'day_name' => $day->dayName,
                            'imsak' => $day->imsak,
                            'subuh' => $day->subuh,
                            'terbit' => $day->terbit,
                            'dhuha' => $day->dhuha,
                            'dzuhur' => $day->dzuhur,
                            'ashar' => $day->ashar,
                            'maghrib' => $day->maghrib,
                            'isya' => $day->isya,
                        ],
                        $schedule->days,
                    ),
                ];
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function listImsakiyahProvinces(): array
    {
        return $this->rememberIfAllowed(
            contract: 'imsakiyah_v2',
            key: $this->cacheKey('imsakiyah-v2', 'provinces'),
            resolver: function (): array {
                $collection = $this->imsakiyahProvider->listProvinces();

                return [
                    'source' => $this->mapSourceMeta($collection->source),
                    'level' => $collection->level,
                    'parent_province' => $collection->parentProvince,
                    'total' => count($collection->items),
                    'items' => $collection->items,
                ];
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function listImsakiyahRegencies(string $province): array
    {
        return $this->rememberIfAllowed(
            contract: 'imsakiyah_v2',
            key: $this->cacheKey('imsakiyah-v2', 'regencies:' . $this->paramHash([$province])),
            resolver: function () use ($province): array {
                $collection = $this->imsakiyahProvider->listRegencies($province);

                return [
                    'source' => $this->mapSourceMeta($collection->source),
                    'level' => $collection->level,
                    'parent_province' => $collection->parentProvince,
                    'total' => count($collection->items),
                    'items' => $collection->items,
                ];
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getImsakiyah(string $province, string $regency): array
    {
        return $this->rememberIfAllowed(
            contract: 'imsakiyah_v2',
            key: $this->cacheKey('imsakiyah-v2', 'schedule:' . $this->paramHash([$province, $regency])),
            resolver: function () use ($province, $regency): array {
                $schedule = $this->imsakiyahProvider->getImsakiyah($province, $regency);

                return [
                    'source' => $this->mapSourceMeta($schedule->source),
                    'province' => $schedule->province,
                    'regency' => $schedule->regency,
                    'hijri_year' => $schedule->hijriYear,
                    'gregorian_year' => $schedule->gregorianYear,
                    'status' => $schedule->status,
                    'is_estimate' => $schedule->isEstimate,
                    'note' => $schedule->note,
                    'start_date' => $schedule->startDate,
                    'end_date' => $schedule->endDate,
                    'days' => array_map(
                        static fn (ImsakiyahDay $day): array => [
                            'ramadan_day' => $day->ramadanDay,
                            'gregorian_date' => $day->gregorianDate,
                            'day_name' => $day->dayName,
                            'imsak' => $day->imsak,
                            'subuh' => $day->subuh,
                            'terbit' => $day->terbit,
                            'dhuha' => $day->dhuha,
                            'dzuhur' => $day->dzuhur,
                            'ashar' => $day->ashar,
                            'maghrib' => $day->maghrib,
                            'isya' => $day->isya,
                        ],
                        $schedule->days,
                    ),
                ];
            },
        );
    }

    /**
     * Filtering dilakukan pada data hasil listDuas() tervalidasi karena query ?grup=&tag=
     * pada endpoint eksternal belum diverifikasi dengan fixture live.
     * Seluruh field teks Arab, transliterasi, terjemahan, dan rujukan diteruskan apa adanya.
     *
     * @return array<string, mixed>
     */
    public function listDuas(?string $group = null, ?string $tag = null, ?string $search = null): array
    {
        $catalog = $this->rememberIfAllowed(
            contract: 'doa',
            key: $this->cacheKey('doa', 'list'),
            resolver: function (): array {
                $collection = $this->duaProvider->listDuas();

                return [
                    'source' => $this->mapSourceMeta($collection->source),
                    'total' => $collection->total,
                    'groups' => $collection->groups,
                    'items' => array_map(
                        static fn (DuaItem $item): array => [
                            'id' => $item->id,
                            'group' => $item->group,
                            'title' => $item->title,
                            'arabic_text' => $item->arabicText,
                            'transliteration' => $item->transliteration,
                            'translation_id' => $item->translationId,
                            'about' => $item->about,
                            'tags' => $item->tags,
                        ],
                        $collection->items,
                    ),
                ];
            },
        );

        $filteredItems = array_values(array_filter(
            $catalog['items'],
            static function (array $item) use ($group, $tag, $search): bool {
                if ($group !== null && $group !== '' && $item['group'] !== $group) {
                    return false;
                }

                if ($tag !== null && $tag !== '' && ! in_array($tag, $item['tags'], true)) {
                    return false;
                }

                if ($search !== null && $search !== '') {
                    $haystack = [
                        $item['title'],
                        $item['group'],
                        $item['arabic_text'],
                        $item['transliteration'] ?? '',
                        $item['translation_id'] ?? '',
                        implode(' ', $item['tags']),
                    ];

                    foreach ($haystack as $field) {
                        if (is_string($field) && $field !== '' && mb_stripos($field, $search, 0, 'UTF-8') !== false) {
                            return true;
                        }
                    }

                    return false;
                }

                return true;
            },
        ));

        return [
            'source' => $catalog['source'],
            'total' => $catalog['total'],
            'filtered_total' => count($filteredItems),
            'groups' => $catalog['groups'],
            'items' => $filteredItems,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getDuaDetail(int $id): ?array
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('Nomor doa harus berupa bilangan bulat positif.');
        }

        $detail = $this->rememberIfAllowed(
            contract: 'doa',
            key: $this->cacheKey('doa', "detail:{$id}"),
            resolver: function () use ($id): ?array {
                $dto = $this->duaProvider->getDua($id);
                if ($dto === null) {
                    return null;
                }

                return [
                    'source' => $this->mapSourceMeta($dto->source),
                    'item' => [
                        'id' => $dto->item->id,
                        'group' => $dto->item->group,
                        'title' => $dto->item->title,
                        'arabic_text' => $dto->item->arabicText,
                        'transliteration' => $dto->item->transliteration,
                        'translation_id' => $dto->item->translationId,
                        'about' => $dto->item->about,
                        'tags' => $dto->item->tags,
                    ],
                ];
            },
            cacheNull: false,
        );

        return $detail;
    }

    /**
     * @return array{
     *     status: int,
     *     retry_after_seconds: ?int,
     *     payload: array{code: string, message: string, retryable: bool, retry_after_seconds: ?int}
     * }
     */
    public function mapProviderError(ProviderException $e, string $featureLabel = 'ibadah'): array
    {
        return match ($e->errorType) {
            ProviderException::TYPE_NOT_FOUND => [
                'status' => 404,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'not_found',
                    'message' => "Data {$featureLabel} yang diminta tidak ditemukan.",
                    'retryable' => false,
                    'retry_after_seconds' => null,
                ],
            ],
            ProviderException::TYPE_RATE_LIMITED => [
                'status' => 429,
                'retry_after_seconds' => $e->retryAfterSeconds,
                'payload' => [
                    'code' => 'provider_rate_limited',
                    'message' => "Permintaan data {$featureLabel} sedang dibatasi sementara. Silakan coba lagi beberapa saat.",
                    'retryable' => true,
                    'retry_after_seconds' => $e->retryAfterSeconds,
                ],
            ],
            ProviderException::TYPE_TIMEOUT => [
                'status' => 504,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_timeout',
                    'message' => "Koneksi ke sumber data {$featureLabel} memakan waktu terlalu lama. Silakan coba kembali.",
                    'retryable' => true,
                    'retry_after_seconds' => null,
                ],
            ],
            ProviderException::TYPE_CONNECTION => [
                'status' => 503,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_unreachable',
                    'message' => "Sumber data {$featureLabel} sedang tidak dapat dijangkau. Periksa koneksi internet lalu coba lagi.",
                    'retryable' => true,
                    'retry_after_seconds' => null,
                ],
            ],
            ProviderException::TYPE_SERVER_ERROR => [
                'status' => 502,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_server_error',
                    'message' => "Sumber data {$featureLabel} sedang mengalami gangguan sementara. Silakan coba kembali nanti.",
                    'retryable' => true,
                    'retry_after_seconds' => null,
                ],
            ],
            ProviderException::TYPE_CONTRACT_VIOLATION,
            ProviderException::TYPE_INVALID_JSON,
            ProviderException::TYPE_DISALLOWED_HOST => [
                'status' => 502,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_data_invalid',
                    'message' => "Data {$featureLabel} belum dapat ditampilkan karena respons dari sumber belum sesuai. Silakan coba kembali nanti.",
                    'retryable' => false,
                    'retry_after_seconds' => null,
                ],
            ],
            default => [
                'status' => 502,
                'retry_after_seconds' => null,
                'payload' => [
                    'code' => 'provider_unavailable',
                    'message' => "Data {$featureLabel} belum dapat dimuat saat ini. Silakan coba kembali.",
                    'retryable' => true,
                    'retry_after_seconds' => null,
                ],
            ],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSourceMeta(ProviderSourceMeta $source): array
    {
        $meta = $source->toArray();
        $meta['content_cache_allowed'] = $source->contentCacheAllowed && $this->isCacheAllowed();
        $meta['offline_allowed'] = $source->offlineAllowed && $this->isOfflineAllowed();

        return $meta;
    }

    /**
     * @template T
     * @param  callable(): T  $resolver
     * @return T
     */
    private function rememberIfAllowed(string $contract, string $key, callable $resolver, bool $cacheNull = true): mixed
    {
        if (! $this->isCacheAllowed()) {
            return $resolver();
        }

        $ttl = (int) data_get($this->equranConfig(), "cache.max_ttl_seconds.{$contract}", 0);
        if ($ttl <= 0) {
            return $resolver();
        }

        if ($this->cache->has($key)) {
            return $this->cache->get($key);
        }

        $value = $resolver();
        if ($value !== null || $cacheNull) {
            $this->cache->put($key, $value, $ttl);
        }

        return $value;
    }

    private function cacheKey(string $contract, string $suffix): string
    {
        return self::CACHE_PREFIX . ':' . $contract . ':' . self::CACHE_SCHEMA_VERSION . ':' . $suffix;
    }

    /**
     * @param  list<string>  $parts
     */
    private function paramHash(array $parts): string
    {
        return substr(hash('sha256', implode("\0", $parts)), 0, 24);
    }

    /**
     * @return array<string, mixed>
     */
    private function equranConfig(): array
    {
        return (array) $this->config->get('equran', []);
    }
}
