<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers\EQuran;

use App\Domain\Shared\DTOs\ProviderSourceMeta;
use App\Domain\Shared\Http\ExternalJsonResponse;
use App\Domain\Shared\Http\SafeExternalHttpClient;
use App\Domain\Worship\Contracts\PrayerScheduleProvider;
use App\Domain\Worship\DTOs\PrayerScheduleCollection;
use App\Domain\Worship\DTOs\PrayerScheduleDay;
use App\Domain\Worship\DTOs\RegionCollection;
use App\Domain\Worship\Validators\WorshipDataValidator;

final class EQuranPrayerAdapter implements PrayerScheduleProvider
{
    private const CONTRACT_KEY = 'shalat-v2';

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly SafeExternalHttpClient $httpClient,
        private readonly WorshipDataValidator $validator,
        private readonly array $config,
    ) {}

    public function listProvinces(): RegionCollection
    {
        $response = $this->request('/provinsi', []);
        $data = $this->validator->assertV2Envelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validateRegionsPayload($data, $response->provider, $response->endpointPath);

        /** @var list<string> $data */
        return new RegionCollection(
            source: $this->mapSourceMeta($response),
            level: 'province',
            parentProvince: null,
            items: $data,
        );
    }

    public function listRegencies(string $province): RegionCollection
    {
        $province = $this->validator->assertNonEmptyParam($province, 'provinsi');

        $response = $this->request('/kabkota', [
            'provinsi' => $province,
        ]);
        $data = $this->validator->assertV2Envelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validateRegionsPayload($data, $response->provider, $response->endpointPath);

        /** @var list<string> $data */
        return new RegionCollection(
            source: $this->mapSourceMeta($response),
            level: 'regency',
            parentProvince: $province,
            items: $data,
        );
    }

    public function getMonthlySchedule(
        string $province,
        string $regency,
        int $month,
        int $year,
    ): PrayerScheduleCollection {
        $province = $this->validator->assertNonEmptyParam($province, 'provinsi');
        $regency = $this->validator->assertNonEmptyParam($regency, 'kabkota');
        $this->validator->assertValidMonth($month);
        $this->validator->assertValidYear($year);

        // Wajib GET (POST /api/v2/shalat berstatus deprecated dan nonaktif 31 Januari 2027).
        $response = $this->request('', [
            'provinsi' => $province,
            'kabkota' => $regency,
            'bulan' => $month,
            'tahun' => $year,
        ]);

        $data = $this->validator->assertV2Envelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validatePrayerSchedulePayload(
            $data,
            $month,
            $year,
            $response->provider,
            $response->endpointPath,
        );

        /** @var array<string, mixed> $data */
        $days = [];
        foreach ($data['jadwal'] as $row) {
            /** @var array<string, mixed> $row */
            $days[] = new PrayerScheduleDay(
                day: $row['tanggal'],
                date: $row['tanggal_lengkap'],
                dayName: $row['hari'],
                imsak: $row['imsak'],
                subuh: $row['subuh'],
                terbit: $row['terbit'],
                dhuha: $row['dhuha'],
                dzuhur: $row['dzuhur'],
                ashar: $row['ashar'],
                maghrib: $row['maghrib'],
                isya: $row['isya'],
            );
        }

        return new PrayerScheduleCollection(
            source: $this->mapSourceMeta($response),
            province: $data['provinsi'],
            regency: $data['kabkota'],
            month: $data['bulan'],
            monthName: $data['bulan_nama'],
            year: $data['tahun'],
            days: $days,
        );
    }

    /**
     * @param  array<string, scalar>  $query
     */
    private function request(string $path, array $query): ExternalJsonResponse
    {
        $provider = (string) ($this->config['provider_key'] ?? 'equran.id');
        $baseUrl = rtrim((string) ($this->config['base_urls']['shalat_v2'] ?? 'https://equran.id/api/v2/shalat'), '/');
        /** @var list<string> $allowedHosts */
        $allowedHosts = array_values((array) ($this->config['allowed_api_hosts'] ?? ['equran.id']));
        $http = (array) ($this->config['http'] ?? []);

        return $this->httpClient->getJson(
            provider: $provider,
            url: $baseUrl . $path,
            query: $query,
            allowedHosts: $allowedHosts,
            connectTimeout: (int) ($http['connect_timeout'] ?? 5),
            timeout: (int) ($http['timeout'] ?? 15),
            maxRetries: (int) ($http['max_retries'] ?? 1),
            retryBaseDelayMs: (int) ($http['retry_base_delay_ms'] ?? 150),
            maxRequestsPerMinute: (int) ($http['max_requests_per_minute'] ?? 30),
            userAgent: (string) ($http['user_agent'] ?? 'NURTALA/1.0'),
        );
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
}