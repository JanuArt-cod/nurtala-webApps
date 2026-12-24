<?php

declare(strict_types=1);

namespace App\Domain\Shared\DTOs;

final readonly class ProviderSourceMeta
{
    public function __construct(
        public string $provider,
        public string $contract,
        public string $endpointPath,
        public string $retrievedAt,
        public string $attributionName,
        public string $attributionUrl,
        public string $cachePolicyVersion,
        public bool $contentCacheAllowed,
        public bool $offlineAllowed,
        public ?string $etag = null,
        public ?string $cacheControl = null,
        public ?string $lastModified = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'provider' => $this->provider,
            'contract' => $this->contract,
            'endpoint_path' => $this->endpointPath,
            'retrieved_at' => $this->retrievedAt,
            'attribution' => [
                'name' => $this->attributionName,
                'url' => $this->attributionUrl,
            ],
            'cache_policy_version' => $this->cachePolicyVersion,
            'content_cache_allowed' => $this->contentCacheAllowed,
            'offline_allowed' => $this->offlineAllowed,
            'etag' => $this->etag,
            'cache_control' => $this->cacheControl,
            'last_modified' => $this->lastModified,
        ];
    }
}