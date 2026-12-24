<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Shared\Http\SafeExternalHttpClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SafeExternalHttpClientTest extends TestCase
{
    private SafeExternalHttpClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        RateLimiter::clear('external-provider:equran.id');
        $this->client = new SafeExternalHttpClient();
    }

    public function test_returns_decoded_json_and_metadata_headers_on_200(): void
    {
        Http::fake([
            'https://equran.id/api/v2/shalat/provinsi' => Http::response(
                ['code' => 200, 'message' => 'OK', 'data' => ['Aceh']],
                200,
                [
                    'Content-Type' => 'application/json',
                    'Cache-Control' => 'public, max-age=2592000',
                    'ETag' => 'W/"abc123"',
                    'Last-Modified' => 'Sat, 12 Dec 2026 12:38:15 GMT',
                ]
            ),
        ]);

        $res = $this->client->getJson(
            provider: 'equran.id',
            url: 'https://equran.id/api/v2/shalat/provinsi',
            query: [],
            allowedHosts: ['equran.id'],
            retryBaseDelayMs: 0,
        );

        $this->assertSame(200, $res->statusCode);
        $this->assertSame('/api/v2/shalat/provinsi', $res->endpointPath);
        $this->assertSame(['Aceh'], $res->payload['data']);
        $this->assertSame('application/json', $res->headers['content_type']);
        $this->assertSame('W/"abc123"', $res->headers['etag']);
        $this->assertSame('public, max-age=2592000', $res->headers['cache_control']);
        $this->assertSame('Sat, 12 Dec 2026 12:38:15 GMT', $res->headers['last_modified']);
        $this->assertNotEmpty($res->retrievedAt);
    }

    #[DataProvider('disallowedUrlProvider')]
    public function test_rejects_disallowed_urls_before_sending_request(string $url): void
    {
        Http::fake();

        try {
            $this->client->getJson(
                provider: 'equran.id',
                url: $url,
                query: [],
                allowedHosts: ['equran.id'],
                retryBaseDelayMs: 0,
            );
            $this->fail("URL seharusnya ditolak: {$url}");
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_DISALLOWED_HOST, $e->errorType);
        }

        Http::assertNothingSent();
    }

    public static function disallowedUrlProvider(): array
    {
        return [
            'plain http' => ['http://equran.id/api/v2/surat'],
            'foreign host' => ['https://evil.example/api/v2/surat'],
            'subdomain spoof' => ['https://sub.equran.id/api/v2/surat'],
            'suffix spoof' => ['https://equran.id.evil.example/api/v2/surat'],
            'userinfo' => ['https://user:pass@equran.id/api/v2/surat'],
            'non-443 port' => ['https://equran.id:8443/api/v2/surat'],
            'ip address' => ['https://127.0.0.1/api/v2/surat'],
        ];
    }

    public function test_does_not_follow_redirects(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response('', 302, [
                'Location' => 'https://evil.example/leak',
            ]),
        ]);

        try {
            $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], retryBaseDelayMs: 0);
            $this->fail('Redirect seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_UNEXPECTED_STATUS, $e->errorType);
            $this->assertSame(302, $e->httpStatus);
        }

        Http::assertSentCount(1);
    }

    public function test_does_not_retry_404_and_throws_not_found(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat/115' => Http::response(
                ['code' => 404, 'message' => 'Data not found'],
                404
            ),
        ]);

        try {
            $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat/115', [], ['equran.id'], maxRetries: 2, retryBaseDelayMs: 0);
            $this->fail('404 seharusnya melempar not_found.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_NOT_FOUND, $e->errorType);
            $this->assertSame(404, $e->httpStatus);
        }

        Http::assertSentCount(1);
    }

    public function test_does_not_retry_429_and_parses_retry_after(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response([], 429, ['Retry-After' => '45']),
        ]);

        try {
            $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], maxRetries: 2, retryBaseDelayMs: 0);
            $this->fail('429 seharusnya melempar rate_limited.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_RATE_LIMITED, $e->errorType);
            $this->assertSame(429, $e->httpStatus);
            $this->assertSame(45, $e->retryAfterSeconds);
        }

        Http::assertSentCount(1);
    }

    public function test_retries_transient_503_and_succeeds(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::sequence()
                ->push(['code' => 503, 'message' => 'Unavailable'], 503)
                ->push(['code' => 200, 'message' => 'OK', 'data' => []], 200),
        ]);

        $res = $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], maxRetries: 1, retryBaseDelayMs: 0);

        $this->assertSame(200, $res->statusCode);
        Http::assertSentCount(2);
    }

    public function test_retries_timeout_connection_exception_and_throws_timeout(): void
    {
        $attempts = 0;

        Http::fake(function () use (&$attempts) {
            $attempts++;
            throw new ConnectionException('cURL error 28: Operation timed out after 15000 milliseconds');
        });

        try {
            $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], maxRetries: 1, retryBaseDelayMs: 0);
            $this->fail('Timeout seharusnya melempar ProviderException timeout.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_TIMEOUT, $e->errorType);
        }

        $this->assertSame(2, $attempts);
    }

    public function test_rejects_html_content_type_and_malformed_json(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response('<html>blocked</html>', 200, ['Content-Type' => 'text/html']),
            'https://equran.id/api/v2/surat/1' => Http::response('{bad-json', 200, ['Content-Type' => 'application/json']),
        ]);

        try {
            $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], retryBaseDelayMs: 0);
            $this->fail('HTML seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_INVALID_JSON, $e->errorType);
        }

        try {
            $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat/1', [], ['equran.id'], retryBaseDelayMs: 0);
            $this->fail('JSON rusak seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_INVALID_JSON, $e->errorType);
        }
    }

    public function test_internal_rate_limiter_blocks_burst_requests(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response(['code' => 200, 'data' => []], 200),
        ]);

        $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], retryBaseDelayMs: 0, maxRequestsPerMinute: 2);
        $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], retryBaseDelayMs: 0, maxRequestsPerMinute: 2);

        try {
            $this->client->getJson('equran.id', 'https://equran.id/api/v2/surat', [], ['equran.id'], retryBaseDelayMs: 0, maxRequestsPerMinute: 2);
            $this->fail('Request ketiga seharusnya diblokir rate limiter internal.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_RATE_LIMITED, $e->errorType);
            $this->assertNull($e->httpStatus);
        }

        Http::assertSentCount(2);
    }

    public function test_validates_media_url_strictly(): void
    {
        $this->assertTrue($this->client->isValidMediaUrl(
            'https://cdn.equran.id/audio-partial/Abdullah-Al-Juhany/001001.mp3',
            ['cdn.equran.id']
        ));
        $this->assertFalse($this->client->isValidMediaUrl(
            'http://cdn.equran.id/audio-partial/Abdullah-Al-Juhany/001001.mp3',
            ['cdn.equran.id']
        ));
        $this->assertFalse($this->client->isValidMediaUrl(
            'https://other.cdn.example/001001.mp3',
            ['cdn.equran.id']
        ));
        $this->assertFalse($this->client->isValidMediaUrl(
            'javascript:alert(1)',
            ['cdn.equran.id']
        ));
        $this->assertFalse($this->client->isValidMediaUrl(
            'https://cdn.equran.id/audio-partial/test.mp3#frag',
            ['cdn.equran.id']
        ));
    }
}
