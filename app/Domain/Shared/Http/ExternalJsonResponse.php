<?php

declare(strict_types=1);

namespace App\Domain\Shared\Http;

final readonly class ExternalJsonResponse
{
    /**
     * @param  array<array-key, mixed>  $payload
     * @param  array{content_type:?string,cache_control:?string,etag:?string,last_modified:?string}  $headers
     */
    public function __construct(
        public string $provider,
        public string $endpointPath,
        public int $statusCode,
        public array $payload,
        public array $headers,
        public string $retrievedAt,
        public int $latencyMs,
    ) {}
}