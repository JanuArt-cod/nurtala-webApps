<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers\EQuran;

use App\Domain\Shared\DTOs\ProviderSourceMeta;
use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Shared\Http\ExternalJsonResponse;
use App\Domain\Shared\Http\SafeExternalHttpClient;
use App\Domain\Worship\Contracts\DuaProvider;
use App\Domain\Worship\DTOs\DuaCollection;
use App\Domain\Worship\DTOs\DuaDetail;
use App\Domain\Worship\DTOs\DuaItem;
use App\Domain\Worship\Validators\WorshipDataValidator;

final class EQuranDoaAdapter implements DuaProvider
{
    private const CONTRACT_KEY = 'doa';

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly SafeExternalHttpClient $httpClient,
        private readonly WorshipDataValidator $validator,
        private readonly array $config,
    ) {}

    public function listDuas(): DuaCollection
    {
        $response = $this->request('', []);
        $envelope = $this->validator->assertDuaEnvelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validateDuaListPayload($envelope['data'], $response->provider, $response->endpointPath);

        $items = [];
        $groups = [];

        foreach ($envelope['data'] as $raw) {
            /** @var array<string, mixed> $raw */
            $item = $this->mapDuaItem($raw);
            $groups[$item->group] = true;
            $items[] = $item;
        }

        return new DuaCollection(
            source: $this->mapSourceMeta($response),
            total: $envelope['total'],
            groups: array_keys($groups),
            items: $items,
        );
    }

    public function getDua(int $id): ?DuaDetail
    {
        $this->validator->assertValidDuaId($id);

        try {
            $response = $this->request("/{$id}", []);
        } catch (ProviderException $e) {
            if ($e->errorType === ProviderException::TYPE_NOT_FOUND) {
                return null;
            }

            throw $e;
        }

        $data = $this->validator->assertDuaDetailEnvelope($response->payload, $response->provider, $response->endpointPath);
        $this->validator->validateDuaDetailPayload($data, $id, $response->provider, $response->endpointPath);

        /** @var array<string, mixed> $data */
        return new DuaDetail(
            source: $this->mapSourceMeta($response),
            item: $this->mapDuaItem($data),
        );
    }

    /**
     * @param  array<string, scalar>  $query
     */
    private function request(string $path, array $query): ExternalJsonResponse
    {
        $provider = (string) ($this->config['provider_key'] ?? 'equran.id');
        $baseUrl = rtrim((string) ($this->config['base_urls']['doa'] ?? 'https://equran.id/api/doa'), '/');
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

    /**
     * @param  array<string, mixed>  $raw
     */
    private function mapDuaItem(array $raw): DuaItem
    {
        /** @var list<string> $tags */
        $tags = array_values(array_filter(
            $raw['tag'],
            static fn (string $tag): bool => trim($tag) !== '',
        ));

        return new DuaItem(
            id: $raw['id'],
            group: $raw['grup'],
            title: $raw['nama'],
            // Teks Arab diteruskan apa adanya tanpa trim() atau normalisasi Unicode.
            arabicText: $raw['ar'],
            transliteration: $this->nullableVerbatimString($raw, 'tr'),
            translationId: $this->nullableVerbatimString($raw, 'idn'),
            about: $this->nullableVerbatimString($raw, 'tentang'),
            tags: $tags,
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