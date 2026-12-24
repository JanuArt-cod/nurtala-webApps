<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Quran\Contracts\QuranProvider;
use App\Domain\Quran\DTOs\AudioTrack;
use App\Domain\Quran\DTOs\ProviderSourceMeta;
use App\Domain\Quran\DTOs\QuranVerse;
use App\Domain\Quran\DTOs\SurahSummary;
use App\Domain\Shared\Exceptions\ProviderException;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class LearningController extends Controller
{
    public function __construct(
        private readonly QuranProvider $quranProvider,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Public/Learning/Index', [
            'meta' => [
                'title' => "Belajar Al-Qur'an",
                'description' => 'Latihan hafalan Al-Qur\'an mandiri, target bacaan harian, rencana khatam, serta ringkasan progres belajar Anda.',
                'canonical' => route('learning.index'),
            ],
            'features' => $this->resolveFeatureFlags(),
        ]);
    }

    public function surahs(): JsonResponse
    {
        try {
            $collection = $this->quranProvider->listSurahs();

            $surahs = array_map(
                static fn (SurahSummary $item): array => [
                    'number' => $item->number,
                    'slug' => $item->slug,
                    'arabic_name' => $item->arabicName,
                    'latin_name' => $item->latinName,
                    'ayah_count' => $item->ayahCount,
                    'revelation_place' => $item->revelationPlace,
                    'meaning_id' => $item->meaningId,
                ],
                $collection->surahs,
            );

            return $this->noStoreNoIndexJson([
                'status' => 'ok',
                'data' => [
                    'total_surahs' => $collection->totalSurahs,
                    'total_ayahs' => $collection->totalAyahs,
                    'surahs' => array_values($surahs),
                    'source' => $this->mapSourceMeta($collection->source),
                    'features' => $this->resolveFeatureFlags(),
                ],
            ]);
        } catch (ProviderException $e) {
            return $this->handleProviderException($e, '/belajar-al-quran/surat');
        } catch (Throwable $e) {
            return $this->handleUnexpectedException($e, '/belajar-al-quran/surat');
        }
    }

    public function surah(string $slug): JsonResponse
    {
        if (preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
            return $this->noStoreNoIndexJson([
                'status' => 'not_found',
                'message' => 'Surat tidak ditemukan.',
                'retryable' => false,
            ], 404);
        }

        try {
            $collection = $this->quranProvider->listSurahs();
            $matched = null;

            foreach ($collection->surahs as $item) {
                if ($item->slug === $slug) {
                    $matched = $item;
                    break;
                }
            }

            if ($matched === null) {
                return $this->noStoreNoIndexJson([
                    'status' => 'not_found',
                    'message' => 'Surat tidak ditemukan.',
                    'retryable' => false,
                ], 404);
            }

            $detail = $this->quranProvider->getSurah($matched->number);
            $features = $this->resolveFeatureFlags();

            $verses = array_map(
                function (QuranVerse $verse) use ($features): array {
                    $audio = [];
                    if ($features['audio_streaming']) {
                        foreach ($verse->audio as $track) {
                            /** @var AudioTrack $track */
                            $audio[] = [
                                'reciter_id' => $track->reciterId,
                                'reciter_label' => $track->labelVerified ? $track->reciterLabel : null,
                                'label_verified' => $track->labelVerified,
                                'url' => $track->url,
                            ];
                        }
                    }

                    return [
                        'surah_number' => $verse->surahNumber,
                        'ayah_number' => $verse->ayahNumber,
                        // Diteruskan verbatim tanpa normalisasi Unicode, trim(), atau strip_tags()
                        'arabic_text' => $verse->arabicText,
                        'transliteration' => $features['display_transliteration'] ? $verse->transliteration : null,
                        'translation_id' => $features['display_translation'] ? $verse->translationId : null,
                        'audio' => $audio,
                    ];
                },
                $detail->verses,
            );

            return $this->noStoreNoIndexJson([
                'status' => 'ok',
                'data' => [
                    'surah' => [
                        'number' => $detail->surah->number,
                        'slug' => $detail->surah->slug,
                        'arabic_name' => $detail->surah->arabicName,
                        'latin_name' => $detail->surah->latinName,
                        'ayah_count' => $detail->surah->ayahCount,
                        'revelation_place' => $detail->surah->revelationPlace,
                        'meaning_id' => $detail->surah->meaningId,
                    ],
                    'verses' => array_values($verses),
                    'source' => $this->mapSourceMeta($detail->source),
                    'features' => $features,
                ],
            ]);
        } catch (ProviderException $e) {
            return $this->handleProviderException($e, '/belajar-al-quran/surah', $slug);
        } catch (Throwable $e) {
            return $this->handleUnexpectedException($e, '/belajar-al-quran/surah', $slug);
        }
    }

    /**
     * @return array<string, bool>
     */
    private function resolveFeatureFlags(): array
    {
        return [
            'display_transliteration' => (bool) config('equran.quran_features.display_transliteration', true),
            'display_translation' => (bool) config('equran.quran_features.display_translation', true),
            'audio_streaming' => (bool) config('equran.quran_features.audio_streaming', true),
            'content_cache_allowed' => (bool) config('equran.cache.enabled', false),
            'offline_allowed' => (bool) config('equran.cache.offline_allowed', false),
            'audio_download_allowed' => false,
            'msi_page_mode_enabled' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSourceMeta(ProviderSourceMeta $source): array
    {
        return [
            'provider' => $source->provider,
            'contract' => $source->contract,
            'retrieved_at' => $source->retrievedAt,
            'attribution' => [
                'name' => $source->attributionName,
                'url' => $source->attributionUrl,
            ],
            'content_cache_allowed' => $source->contentCacheAllowed && (bool) config('equran.cache.enabled', false),
            'offline_allowed' => $source->offlineAllowed && (bool) config('equran.cache.offline_allowed', false),
        ];
    }

    private function handleProviderException(
        ProviderException $e,
        string $endpoint,
        ?string $slug = null,
    ): JsonResponse {
        Log::warning('Learning Quran provider request failed.', [
            'endpoint' => $endpoint,
            'slug' => $slug,
            'error_type' => $e->errorType,
            'http_status' => $e->httpStatus,
        ]);

        if ($e->errorType === ProviderException::TYPE_NOT_FOUND) {
            return $this->noStoreNoIndexJson([
                'status' => 'not_found',
                'message' => 'Data surat tidak ditemukan.',
                'retryable' => false,
            ], 404);
        }

        if ($e->errorType === ProviderException::TYPE_RATE_LIMITED) {
            $response = $this->noStoreNoIndexJson([
                'status' => 'provider_rate_limited',
                'message' => 'Terlalu banyak permintaan dalam waktu singkat. Silakan coba lagi sebentar lagi.',
                'retryable' => true,
                'retry_after_seconds' => $e->retryAfterSeconds,
            ], 429);

            if ($e->retryAfterSeconds !== null && $e->retryAfterSeconds > 0) {
                $response->headers->set('Retry-After', (string) $e->retryAfterSeconds);
            }

            return $response;
        }

        $isDataInvalid = in_array($e->errorType, [
            ProviderException::TYPE_CONTRACT_VIOLATION,
            ProviderException::TYPE_INVALID_JSON,
            ProviderException::TYPE_DISALLOWED_HOST,
        ], true);

        return $this->noStoreNoIndexJson([
            'status' => $isDataInvalid ? 'provider_data_invalid' : 'provider_unavailable',
            'message' => $isDataInvalid
                ? 'Data ayat belum dapat ditampilkan saat ini untuk memastikan keakuratan bacaan. Silakan coba beberapa saat lagi.'
                : 'Koneksi sedang terganggu sehingga ayat belum dapat dimuat. Target, status hafalan, dan riwayat belajar Anda tetap dapat digunakan.',
            'retryable' => ! $isDataInvalid,
        ], 503);
    }

    private function handleUnexpectedException(
        Throwable $e,
        string $endpoint,
        ?string $slug = null,
    ): JsonResponse {
        Log::error('Unexpected error while loading learning Quran data.', [
            'endpoint' => $endpoint,
            'slug' => $slug,
            'exception_class' => $e::class,
        ]);

        return $this->noStoreNoIndexJson([
            'status' => 'provider_unavailable',
            'message' => 'Terjadi gangguan saat memuat data surat. Silakan coba kembali nanti.',
            'retryable' => true,
        ], 503);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function noStoreNoIndexJson(array $payload, int $status = 200): JsonResponse
    {
        $response = response()->json($payload, $status);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}