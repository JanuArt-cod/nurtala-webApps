<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers\EQuran;

use App\Domain\Quran\Contracts\QuranProvider;
use App\Domain\Quran\DTOs\AudioTrack;
use App\Domain\Quran\DTOs\ProviderSourceMeta;
use App\Domain\Quran\DTOs\QuranVerse;
use App\Domain\Quran\DTOs\SurahCollection;
use App\Domain\Quran\DTOs\SurahDetail;
use App\Domain\Quran\DTOs\SurahRef;
use App\Domain\Quran\DTOs\SurahSummary;
use App\Domain\Quran\DTOs\TafsirCollection;
use App\Domain\Quran\DTOs\TafsirItem;
use App\Domain\Quran\Support\PlainTextNormalizer;
use App\Domain\Quran\Support\SurahSlugger;
use App\Domain\Quran\Validators\QuranDataValidator;
use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Shared\Http\ExternalJsonResponse;
use App\Domain\Shared\Http\SafeExternalHttpClient;
use Illuminate\Support\Facades\Log;

final class EQuranQuranV2Adapter implements QuranProvider
{
    private const CONTRACT_KEY = 'quran-v2';

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly SafeExternalHttpClient $httpClient,
        private readonly QuranDataValidator $validator,
        private readonly array $config,
    ) {}

    public function listSurahs(): SurahCollection
    {
        $response = $this->request('/surat');
        $data = $this->validator->assertEnvelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validateSurahListPayload($data, $response->provider, $response->endpointPath);

        $surahs = [];
        $totalAyahs = 0;

        foreach ($data as $item) {
            /** @var array<string, mixed> $item */
            $summary = $this->mapSurahSummary($item, $response->endpointPath);
            $surahs[] = $summary;
            $totalAyahs += $summary->ayahCount;
        }

        return new SurahCollection(
            source: $this->mapSourceMeta($response),
            surahs: $surahs,
            totalSurahs: count($surahs),
            totalAyahs: $totalAyahs,
        );
    }

    public function getSurah(int $surahNumber): SurahDetail
    {
        $this->validator->assertValidSurahNumber($surahNumber);

        $response = $this->request("/surat/{$surahNumber}");
        $data = $this->validator->assertEnvelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validateSurahDetailPayload($data, $surahNumber, $response->provider, $response->endpointPath);

        /** @var array<string, mixed> $data */
        $verses = [];
        foreach ($data['ayat'] as $verse) {
            /** @var array<string, mixed> $verse */
            $verses[] = new QuranVerse(
                surahNumber: $surahNumber,
                ayahNumber: $verse['nomorAyat'],
                // Diteruskan apa adanya tanpa trim(), normalisasi Unicode, atau strip_tags()
                arabicText: $verse['teksArab'],
                transliteration: $this->nullableVerbatimString($verse, 'teksLatin'),
                translationId: $this->nullableVerbatimString($verse, 'teksIndonesia'),
                audio: $this->mapAudioMap($verse['audio'], $response->endpointPath),
            );
        }

        return new SurahDetail(
            source: $this->mapSourceMeta($response),
            surah: $this->mapSurahSummary($data, $response->endpointPath),
            verses: $verses,
            previousSurah: $this->mapSurahRef($data['suratSebelumnya'] ?? null),
            nextSurah: $this->mapSurahRef($data['suratSelanjutnya'] ?? null),
        );
    }

    public function getTafsir(int $surahNumber): ?TafsirCollection
    {
        $this->validator->assertValidSurahNumber($surahNumber);

        try {
            $response = $this->request("/tafsir/{$surahNumber}");
        } catch (ProviderException $e) {
            if ($e->errorType === ProviderException::TYPE_NOT_FOUND) {
                return null;
            }

            throw $e;
        }

        $data = $this->validator->assertEnvelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validateTafsirPayload($data, $surahNumber, $response->provider, $response->endpointPath);

        /** @var array<string, mixed> $data */
        $items = [];
        foreach ($data['tafsir'] as $item) {
            /** @var array<string, mixed> $item */
            $items[] = new TafsirItem(
                surahNumber: $surahNumber,
                ayahNumber: $item['ayat'],
                // Diteruskan apa adanya tanpa mutasi teks tafsir
                text: $item['teks'],
            );
        }

        return new TafsirCollection(
            source: $this->mapSourceMeta($response),
            surah: $this->mapSurahSummary($data, $response->endpointPath),
            items: $items,
            previousSurah: $this->mapSurahRef($data['suratSebelumnya'] ?? null),
            nextSurah: $this->mapSurahRef($data['suratSelanjutnya'] ?? null),
        );
    }

    private function request(string $path): ExternalJsonResponse
    {
        $provider = (string) ($this->config['provider_key'] ?? 'equran.id');
        $baseUrl = rtrim((string) ($this->config['base_urls']['quran_v2'] ?? 'https://equran.id/api/v2'), '/');
        /** @var list<string> $allowedHosts */
        $allowedHosts = array_values((array) ($this->config['allowed_api_hosts'] ?? ['equran.id']));
        $http = (array) ($this->config['http'] ?? []);

        return $this->httpClient->getJson(
            provider: $provider,
            url: $baseUrl . $path,
            query: [],
            allowedHosts: $allowedHosts,
            connectTimeout: (int) ($http['connect_timeout'] ?? 5),
            timeout: (int) ($http['timeout'] ?? 15),
            maxRetries: (int) ($http['max_retries'] ?? 1),
            retryBaseDelayMs: (int) ($http['retry_base_delay_ms'] ?? 150),
            maxRequestsPerMinute: (int) ($http['max_requests_per_minute'] ?? 30),
            userAgent: (string) ($http['user_agent'] ?? 'NURTALA/1.0'),
        );
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function mapSurahSummary(array $item, string $endpointPath): SurahSummary
    {
        return new SurahSummary(
            number: $item['nomor'],
            slug: SurahSlugger::fromLatinName($item['namaLatin']),
            arabicName: $item['nama'],
            latinName: $item['namaLatin'],
            ayahCount: $item['jumlahAyat'],
            revelationPlace: $item['tempatTurun'],
            meaningId: $item['arti'],
            descriptionPlain: PlainTextNormalizer::htmlToPlainText($item['deskripsi']),
            audioFull: $this->mapAudioMap($item['audioFull'], $endpointPath),
        );
    }

    private function mapSurahRef(mixed $raw): ?SurahRef
    {
        if (! is_array($raw)) {
            return null;
        }

        return new SurahRef(
            number: $raw['nomor'],
            slug: SurahSlugger::fromLatinName($raw['namaLatin']),
            arabicName: $raw['nama'],
            latinName: $raw['namaLatin'],
            ayahCount: $raw['jumlahAyat'],
        );
    }

    /**
     * @param  array<array-key, mixed>  $audioMap
     * @return array<string, AudioTrack>
     */
    private function mapAudioMap(array $audioMap, string $endpointPath): array
    {
        $provider = (string) ($this->config['provider_key'] ?? 'equran.id');
        /** @var list<string> $allowedAudioHosts */
        $allowedAudioHosts = array_values((array) ($this->config['allowed_audio_hosts'] ?? ['cdn.equran.id']));
        $reciters = (array) ($this->config['reciters'] ?? []);

        $tracks = [];
        foreach ($audioMap as $rawId => $rawUrl) {
            $reciterId = trim((string) $rawId);
            if ($reciterId === '' || ! is_string($rawUrl)) {
                continue;
            }

            if (! $this->httpClient->isValidMediaUrl($rawUrl, $allowedAudioHosts)) {
                Log::warning('External Quran audio URL rejected by media policy.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'reciter_id' => $reciterId,
                ]);
                continue;
            }

            $meta = is_array($reciters[$reciterId] ?? null) ? $reciters[$reciterId] : [];
            $labelVerified = (bool) ($meta['label_verified'] ?? false);
            $rawLabel = $meta['label'] ?? null;
            $rawSlug = $meta['slug'] ?? null;

            $tracks[$reciterId] = new AudioTrack(
                reciterId: $reciterId,
                reciterSlug: is_string($rawSlug) && $rawSlug !== '' ? $rawSlug : null,
                reciterLabel: ($labelVerified && is_string($rawLabel) && $rawLabel !== '') ? $rawLabel : null,
                labelVerified: $labelVerified,
                url: $rawUrl,
            );
        }

        return $tracks;
    }

    private function mapSourceMeta(ExternalJsonResponse $response): ProviderSourceMeta
    {
        $attribution = (array) ($this->config['attribution'] ?? []);
        $cache = (array) ($this->config['cache'] ?? []);

        return new ProviderSourceMeta(
            provider: $response->provider,
            contract: self::CONTRACT_KEY,
            endpointPath: $response->endpointPath,
            retrievedAt: $response->retrievedAt,
            attributionName: (string) ($attribution['name'] ?? 'EQuran.id'),
            attributionUrl: (string) ($attribution['url'] ?? 'https://equran.id'),
            cachePolicyVersion: (string) ($cache['policy_version'] ?? 'conservative'),
            contentCacheAllowed: (bool) ($cache['enabled'] ?? false),
            offlineAllowed: (bool) ($cache['offline_allowed'] ?? false),
            etag: $response->headers['etag'] ?? null,
            cacheControl: $response->headers['cache_control'] ?? null,
            lastModified: $response->headers['last_modified'] ?? null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function nullableVerbatimString(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data) || ! is_string($data[$key])) {
            return null;
        }

        return trim($data[$key]) === '' ? null : $data[$key];
    }
}