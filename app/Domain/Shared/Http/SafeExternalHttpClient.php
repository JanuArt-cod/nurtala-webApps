<?php

declare(strict_types=1);

namespace App\Domain\Shared\Http;

use App\Domain\Shared\Exceptions\ProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use JsonException;

final class SafeExternalHttpClient
{
    /**
     * @param  array<string, scalar>  $query
     * @param  list<string>  $allowedHosts
     */
    public function getJson(
        string $provider,
        string $url,
        array $query,
        array $allowedHosts,
        int $connectTimeout = 5,
        int $timeout = 15,
        int $maxRetries = 1,
        int $retryBaseDelayMs = 150,
        int $maxRequestsPerMinute = 30,
        string $userAgent = 'NURTALA/1.0',
    ): ExternalJsonResponse {
        $endpointPath = $this->extractSafePath($url);

        if (! $this->isAllowedHttpsUrl($url, $allowedHosts)) {
            Log::warning('External provider URL rejected by allowlist.', [
                'provider' => $provider,
                'endpoint_path' => $endpointPath,
                'error_type' => ProviderException::TYPE_DISALLOWED_HOST,
            ]);

            throw ProviderException::disallowedHost($provider, $endpointPath);
        }

        $maxAttempts = max(1, 1 + max(0, $maxRetries));
        $limiterKey = 'external-provider:' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $provider);

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            if (RateLimiter::tooManyAttempts($limiterKey, max(1, $maxRequestsPerMinute))) {
                $retryAfter = max(1, RateLimiter::availableIn($limiterKey));

                Log::warning('External provider blocked by internal rate limiter.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'error_type' => ProviderException::TYPE_RATE_LIMITED,
                    'retry_after' => $retryAfter,
                ]);

                throw ProviderException::rateLimited($provider, $endpointPath, null, $retryAfter);
            }

            RateLimiter::hit($limiterKey, 60);
            $startedAt = hrtime(true);

            try {
                $response = Http::withHeaders([
                    'Accept' => 'application/json',
                    'User-Agent' => $userAgent,
                ])
                    ->connectTimeout(max(1, $connectTimeout))
                    ->timeout(max(1, $timeout))
                    ->withoutRedirecting()
                    ->get($url, $query);
            } catch (ConnectionException $e) {
                $latencyMs = $this->elapsedMs($startedAt);
                $isTimeout = $this->looksLikeTimeout($e->getMessage());
                $errorType = $isTimeout ? ProviderException::TYPE_TIMEOUT : ProviderException::TYPE_CONNECTION;

                Log::warning('External provider connection failed.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'attempt' => $attempt,
                    'latency_ms' => $latencyMs,
                    'error_type' => $errorType,
                ]);

                if ($attempt < $maxAttempts) {
                    $this->backoff($attempt, $retryBaseDelayMs);
                    continue;
                }

                throw $isTimeout
                    ? ProviderException::timeout($provider, $endpointPath, $e)
                    : ProviderException::connection($provider, $endpointPath, $e);
            }

            $latencyMs = $this->elapsedMs($startedAt);
            $status = $response->status();

            if ($status === 200) {
                $decoded = $this->decodeJsonStrict($response, $provider, $endpointPath);

                Log::debug('External provider request succeeded.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'status' => $status,
                    'attempt' => $attempt,
                    'latency_ms' => $latencyMs,
                ]);

                return new ExternalJsonResponse(
                    provider: $provider,
                    endpointPath: $endpointPath,
                    statusCode: $status,
                    payload: $decoded,
                    headers: [
                        'content_type' => $this->nullableHeader($response, 'Content-Type'),
                        'cache_control' => $this->nullableHeader($response, 'Cache-Control'),
                        'etag' => $this->nullableHeader($response, 'ETag'),
                        'last_modified' => $this->nullableHeader($response, 'Last-Modified'),
                    ],
                    retrievedAt: now()->utc()->toIso8601String(),
                    latencyMs: $latencyMs,
                );
            }

            if ($status >= 500 && $status <= 599) {
                Log::warning('External provider returned server error.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'status' => $status,
                    'attempt' => $attempt,
                    'latency_ms' => $latencyMs,
                    'error_type' => ProviderException::TYPE_SERVER_ERROR,
                ]);

                if ($attempt < $maxAttempts) {
                    $this->backoff($attempt, $retryBaseDelayMs);
                    continue;
                }

                throw ProviderException::serverError($provider, $endpointPath, $status);
            }

            if ($status === 429) {
                $retryAfter = $this->parseRetryAfter($this->nullableHeader($response, 'Retry-After'));

                Log::warning('External provider returned 429 Too Many Requests.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'status' => $status,
                    'retry_after' => $retryAfter,
                    'latency_ms' => $latencyMs,
                    'error_type' => ProviderException::TYPE_RATE_LIMITED,
                ]);

                throw ProviderException::rateLimited($provider, $endpointPath, 429, $retryAfter);
            }

            if ($status === 404) {
                Log::info('External provider returned 404.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'status' => $status,
                    'latency_ms' => $latencyMs,
                ]);

                throw ProviderException::notFound($provider, $endpointPath);
            }

            if ($status >= 400 && $status <= 499) {
                Log::warning('External provider returned client error.', [
                    'provider' => $provider,
                    'endpoint_path' => $endpointPath,
                    'status' => $status,
                    'latency_ms' => $latencyMs,
                    'error_type' => ProviderException::TYPE_CLIENT_ERROR,
                ]);

                throw ProviderException::clientError($provider, $endpointPath, $status);
            }

            Log::warning('External provider returned unexpected status.', [
                'provider' => $provider,
                'endpoint_path' => $endpointPath,
                'status' => $status,
                'latency_ms' => $latencyMs,
                'error_type' => ProviderException::TYPE_UNEXPECTED_STATUS,
            ]);

            throw ProviderException::unexpectedStatus($provider, $endpointPath, $status);
        }

        throw ProviderException::connection($provider, $endpointPath);
    }

    /**
     * @param  list<string>  $allowedHosts
     */
    public function isValidMediaUrl(string $url, array $allowedHosts): bool
    {
        if (! $this->isAllowedHttpsUrl($url, $allowedHosts)) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            return false;
        }

        $path = $parts['path'] ?? '';

        return is_string($path) && $path !== '' && str_starts_with($path, '/');
    }

    /**
     * @param  list<string>  $allowedHosts
     */
    private function isAllowedHttpsUrl(string $url, array $allowedHosts): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F\s]/', $url) === 1) {
            return false;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        if (strtolower($parts['scheme'] ?? '') !== 'https') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return false;
        }

        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        if ($host === '') {
            return false;
        }

        $normalizedAllowlist = array_map(
            static fn (string $allowed): string => strtolower(rtrim($allowed, '.')),
            $allowedHosts
        );

        return in_array($host, $normalizedAllowlist, true);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function decodeJsonStrict(Response $response, string $provider, string $endpointPath): array
    {
        $contentType = $this->nullableHeader($response, 'Content-Type');
        if ($contentType !== null) {
            $lowerType = strtolower($contentType);
            if (! str_contains($lowerType, 'application/json') && ! str_contains($lowerType, '+json')) {
                throw ProviderException::invalidJson($provider, $endpointPath, 'content_type_mismatch');
            }
        }

        try {
            $decoded = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw ProviderException::invalidJson($provider, $endpointPath, 'malformed_json', $e);
        }

        if (! is_array($decoded)) {
            throw ProviderException::invalidJson($provider, $endpointPath, 'non_object_or_array_root');
        }

        return $decoded;
    }

    private function extractSafePath(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }

    private function nullableHeader(Response $response, string $name): ?string
    {
        $value = trim($response->header($name));

        return $value === '' ? null : $value;
    }

    private function parseRetryAfter(?string $header): ?int
    {
        if ($header === null) {
            return null;
        }

        if (ctype_digit($header)) {
            return min((int) $header, 3600);
        }

        $timestamp = strtotime($header);
        if ($timestamp === false) {
            return null;
        }

        return max(0, min($timestamp - time(), 3600));
    }

    private function looksLikeTimeout(string $message): bool
    {
        $lower = strtolower($message);

        return str_contains($lower, 'timed out') || str_contains($lower, 'curl error 28');
    }

    private function elapsedMs(int $startedAtNs): int
    {
        return (int) max(0, round((hrtime(true) - $startedAtNs) / 1_000_000));
    }

    private function backoff(int $attempt, int $baseDelayMs): void
    {
        if ($baseDelayMs <= 0) {
            return;
        }

        $exponentialMs = $baseDelayMs * (2 ** ($attempt - 1));
        $jitterMs = random_int(0, max(1, (int) round($baseDelayMs / 2)));
        usleep(($exponentialMs + $jitterMs) * 1000);
    }
}