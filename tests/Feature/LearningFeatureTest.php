<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        RateLimiter::clear('external-provider:equran.id');
        Cache::flush();
        config()->set('equran.cache.enabled', false);
        config()->set('equran.cache.offline_allowed', false);
        config()->set('equran.quran_features.display_transliteration', true);
        config()->set('equran.quran_features.display_translation', true);
        config()->set('equran.quran_features.audio_streaming', true);
    }

    private function loadFixture(string $filename): string
    {
        $path = base_path("_contract_tmp/{$filename}");
        if (! is_file($path)) {
            $this->markTestSkipped("Fixture live belum tersedia: _contract_tmp/{$filename}");
        }

        $raw = file_get_contents($path);
        $this->assertIsString($raw);

        return $raw;
    }

    /**
     * Payload dummy non-teks khusus pengujian routing, flag, dan error handling.
     *
     * @return array<string, mixed>
     */
    private function dummySurahListPayload(): array
    {
        $items = [];
        for ($i = 1; $i <= 114; $i++) {
            $items[] = [
                'nomor' => $i,
                'nama' => "S{$i}",
                'namaLatin' => "Dummy-{$i}",
                'jumlahAyat' => 1,
                'tempatTurun' => 'Mekah',
                'arti' => "Arti {$i}",
                'deskripsi' => "Deskripsi {$i}",
                'audioFull' => [
                    '01' => sprintf('https://cdn.equran.id/audio-full/Abdullah-Al-Juhany/%03d.mp3', $i),
                ],
            ];
        }

        return [
            'code' => 200,
            'message' => 'OK',
            'data' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dummySurahDetailPayload(int $number = 1): array
    {
        return [
            'code' => 200,
            'message' => 'OK',
            'data' => [
                'nomor' => $number,
                'nama' => "S{$number}",
                'namaLatin' => "Dummy-{$number}",
                'jumlahAyat' => 1,
                'tempatTurun' => 'Mekah',
                'arti' => "Arti {$number}",
                'deskripsi' => "Deskripsi {$number}",
                'audioFull' => [
                    '01' => sprintf('https://cdn.equran.id/audio-full/Abdullah-Al-Juhany/%03d.mp3', $number),
                ],
                'ayat' => [
                    [
                        'nomorAyat' => 1,
                        'teksArab' => '—',
                        'teksLatin' => 'dummy-latin',
                        'teksIndonesia' => 'dummy-id',
                        'audio' => [
                            '01' => sprintf('https://cdn.equran.id/audio-partial/Abdullah-Al-Juhany/%03d001.mp3', $number),
                        ],
                    ],
                ],
                'suratSebelumnya' => false,
                'suratSelanjutnya' => [
                    'nomor' => $number + 1,
                    'nama' => 'S2',
                    'namaLatin' => 'Dummy-2',
                    'jumlahAyat' => 1,
                ],
            ],
        ];
    }

    public function test_learning_page_renders_without_outbound_http_calls(): void
    {
        Http::fake();

        $response = $this->get('/belajar-al-quran');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeaderMissing('X-Robots-Tag');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Learning/Index')
            ->where('meta.canonical', url('/belajar-al-quran'))
            ->where('features.content_cache_allowed', false)
            ->where('features.offline_allowed', false)
            ->where('features.audio_download_allowed', false)
            ->where('features.msi_page_mode_enabled', false)
        );

        Http::assertNothingSent();
    }

    public function test_learning_surahs_returns_114_surahs_from_live_fixture_with_no_store(): void
    {
        $raw = $this->loadFixture('surat_list.json');

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($raw, 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $response = $this->getJson('/belajar-al-quran/surat');

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('data.total_surahs', 114);
        $response->assertJsonPath('data.total_ayahs', 6236);
        $response->assertJsonPath('data.surahs.0.slug', 'al-fatihah');
        $response->assertJsonMissingPath('data.surahs.0.audio_full');
        $response->assertJsonMissingPath('data.source.etag');
        $response->assertJsonPath('data.features.offline_allowed', false);
        $response->assertJsonPath('data.features.audio_download_allowed', false);
    }

    public function test_learning_surah_preserves_exact_text_from_live_fixture(): void
    {
        $listRaw = $this->loadFixture('surat_list.json');
        $surahRaw = $this->loadFixture('surat_1.json');
        $decoded = json_decode($surahRaw, true, 512, JSON_THROW_ON_ERROR)['data'];

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($listRaw, 200, ['Content-Type' => 'application/json']),
            'https://equran.id/api/v2/surat/1' => Http::response($surahRaw, 200, ['Content-Type' => 'application/json']),
        ]);

        $response = $this->getJson('/belajar-al-quran/surah/al-fatihah');

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('data.surah.number', 1);
        $this->assertSame($decoded['ayat'][0]['teksArab'], $response->json('data.verses.0.arabic_text'));
        $this->assertSame($decoded['ayat'][0]['teksLatin'], $response->json('data.verses.0.transliteration'));
        $this->assertSame($decoded['ayat'][0]['teksIndonesia'], $response->json('data.verses.0.translation_id'));
        $response->assertJsonPath('data.verses.0.audio.0.label_verified', false);
        $response->assertJsonPath('data.verses.0.audio.0.reciter_label', null);
        $response->assertJsonPath('data.features.audio_download_allowed', false);
    }

    public function test_learning_surah_enforces_feature_flags_server_side(): void
    {
        config()->set('equran.quran_features.display_transliteration', false);
        config()->set('equran.quran_features.display_translation', false);
        config()->set('equran.quran_features.audio_streaming', false);

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($this->dummySurahListPayload(), 200, ['Content-Type' => 'application/json']),
            'https://equran.id/api/v2/surat/1' => Http::response($this->dummySurahDetailPayload(1), 200, ['Content-Type' => 'application/json']),
        ]);

        $response = $this->getJson('/belajar-al-quran/surah/dummy-1');

        $response->assertOk();
        $response->assertJsonPath('data.verses.0.arabic_text', '—');
        $response->assertJsonPath('data.verses.0.transliteration', null);
        $response->assertJsonPath('data.verses.0.translation_id', null);
        $response->assertJsonPath('data.verses.0.audio', []);
    }

    public function test_learning_surah_returns_404_without_fetching_detail_for_invalid_slug(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($this->dummySurahListPayload(), 200, ['Content-Type' => 'application/json']),
        ]);

        $this->getJson('/belajar-al-quran/surah/tidak-ada')
            ->assertNotFound()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'not_found');

        $this->getJson('/belajar-al-quran/surah/Uppercase-Slug')
            ->assertNotFound();

        Http::assertSentCount(1);
    }

    public function test_learning_surahs_handles_rate_limit_and_timeout_safely(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response([], 429, ['Retry-After' => '30']),
        ]);

        $this->getJson('/belajar-al-quran/surat')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '30')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'provider_rate_limited')
            ->assertJsonPath('retry_after_seconds', 30);

        RateLimiter::clear('external-provider:equran.id');
        Http::fake(static function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $this->getJson('/belajar-al-quran/surat')
            ->assertStatus(503)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'provider_unavailable')
            ->assertJsonPath('retryable', true);
    }

    public function test_learning_surahs_rejects_contract_violation_without_partial_data(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response([
                'code' => 500,
                'message' => 'Internal error',
                'data' => [],
            ], 200, ['Content-Type' => 'application/json']),
        ]);

        $this->getJson('/belajar-al-quran/surat')
            ->assertStatus(503)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'provider_data_invalid')
            ->assertJsonPath('retryable', false)
            ->assertJsonMissingPath('data');
    }
}