<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QuranFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        RateLimiter::clear('external-provider:equran.id');
        Cache::flush();
        config()->set('equran.cache.enabled', false);
        config()->set('equran.quran_features.display_transliteration', true);
        config()->set('equran.quran_features.display_translation', true);
        config()->set('equran.quran_features.display_tafsir', true);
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
     * Payload dummy khusus pengujian non-teks (routing, error, cache, flag) tanpa teks Al-Qur'an rekaan.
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

    public function test_quran_index_renders_114_surahs_from_live_fixture_with_canonical_meta_and_no_store(): void
    {
        $raw = $this->loadFixture('surat_list.json');

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($raw, 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $response = $this->get('/quran?q=yasin');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeaderMissing('X-Robots-Tag');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Quran/Index')
            ->where('error', null)
            ->where('initialQuery', 'yasin')
            ->where('meta.canonical', url('/quran'))
            ->where('catalog.total_surahs', 114)
            ->where('catalog.total_ayahs', 6236)
            ->has('catalog.surahs', 114)
            ->where('catalog.surahs.0.slug', 'al-fatihah')
            ->missing('catalog.surahs.0.audio_full')
            ->missing('catalog.source.etag')
            ->where('catalog.features.content_cache_allowed', false)
            ->where('catalog.features.offline_allowed', false)
            ->where('catalog.features.audio_download_allowed', false)
            ->where('catalog.features.msi_page_mode_enabled', false)
        );
    }

    public function test_quran_show_renders_surah_1_preserving_exact_text_from_live_fixture(): void
    {
        $listRaw = $this->loadFixture('surat_list.json');
        $surahRaw = $this->loadFixture('surat_1.json');
        $decoded = json_decode($surahRaw, true, 512, JSON_THROW_ON_ERROR)['data'];

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($listRaw, 200, ['Content-Type' => 'application/json']),
            'https://equran.id/api/v2/surat/1' => Http::response($surahRaw, 200, ['Content-Type' => 'application/json']),
        ]);

        $response = $this->get('/quran/surah/al-fatihah?ayat=3');

        $response->assertOk();
        $response->assertHeaderMissing('X-Robots-Tag');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Quran/Show')
            ->where('error', null)
            ->where('initialAyah', 3)
            ->where('meta.canonical', url('/quran/surah/al-fatihah'))
            ->has('surahOptions', 114)
            ->where('detail.surah.number', 1)
            ->where('detail.surah.slug', 'al-fatihah')
            ->where('detail.previous_surah', null)
            ->where('detail.next_surah.slug', 'al-baqarah')
            ->where('detail.verses.0.arabic_text', $decoded['ayat'][0]['teksArab'])
            ->where('detail.verses.0.transliteration', $decoded['ayat'][0]['teksLatin'])
            ->where('detail.verses.0.translation_id', $decoded['ayat'][0]['teksIndonesia'])
            ->where('detail.features.audio_download_allowed', false)
            ->where('detail.features.msi_page_mode_enabled', false)
        );
    }

    public function test_quran_show_redirects_uppercase_valid_slug_and_returns_404_for_invalid_slugs(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($this->dummySurahListPayload(), 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $this->get('/quran/surah/Dummy-1')
            ->assertRedirect('/quran/surah/dummy-1')
            ->assertStatus(301);

        $this->get('/quran/surah/tidak-ada')->assertNotFound();
        $this->get('/quran/surah/TIDAK-ADA')->assertNotFound();
        $this->get('/quran/surah/1')->assertNotFound();

        // /surat/{id} tidak boleh dipanggil pada redirect maupun 404.
        Http::assertSentCount(4);
    }

    public function test_quran_show_enforces_feature_flags_server_side(): void
    {
        config()->set('equran.quran_features.display_transliteration', false);
        config()->set('equran.quran_features.display_translation', false);
        config()->set('equran.quran_features.audio_streaming', false);

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($this->dummySurahListPayload(), 200, ['Content-Type' => 'application/json']),
            'https://equran.id/api/v2/surat/1' => Http::response($this->dummySurahDetailPayload(1), 200, ['Content-Type' => 'application/json']),
        ]);

        $this->get('/quran/surah/dummy-1?ayat=99')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Quran/Show')
                ->where('initialAyah', null)
                ->where('detail.surah.audio_full', [])
                ->where('detail.verses.0.arabic_text', '—')
                ->where('detail.verses.0.transliteration', null)
                ->where('detail.verses.0.translation_id', null)
                ->where('detail.verses.0.audio', [])
            );
    }

    public function test_quran_tafsir_returns_verbatim_json_with_noindex_and_no_store(): void
    {
        $listRaw = $this->loadFixture('surat_list.json');
        $tafsirRaw = $this->loadFixture('tafsir_1.json');
        $decoded = json_decode($tafsirRaw, true, 512, JSON_THROW_ON_ERROR)['data'];

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($listRaw, 200, ['Content-Type' => 'application/json']),
            'https://equran.id/api/v2/tafsir/1' => Http::response($tafsirRaw, 200, ['Content-Type' => 'application/json']),
        ]);

        $response = $this->getJson('/quran/surah/al-fatihah/tafsir');

        $response->assertOk();
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertJsonPath('status', 'ok');
        $response->assertJsonPath('data.surah.number', 1);
        $this->assertSame($decoded['tafsir'][0]['teks'], $response->json('data.items.0.text'));
    }

    public function test_quran_tafsir_returns_403_when_disabled_without_outbound_http_call(): void
    {
        config()->set('equran.quran_features.display_tafsir', false);
        Http::fake();

        $this->getJson('/quran/surah/al-fatihah/tafsir')
            ->assertStatus(403)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'disabled');

        Http::assertNothingSent();
    }

    public function test_quran_tafsir_returns_404_when_provider_returns_404(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($this->dummySurahListPayload(), 200, ['Content-Type' => 'application/json']),
            'https://equran.id/api/v2/tafsir/1' => Http::response(['code' => 404, 'message' => 'Data not found'], 404, ['Content-Type' => 'application/json']),
        ]);

        $this->getJson('/quran/surah/dummy-1/tafsir')
            ->assertNotFound()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'not_found')
            ->assertJsonPath('message', 'Tafsir belum tersedia untuk surat ini.');
    }

    public function test_quran_index_handles_provider_timeout_safely(): void
    {
        Http::fake(static function () {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $response = $this->get('/quran');

        $response->assertStatus(503);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Quran/Index')
            ->where('catalog', null)
            ->where('error.code', 'provider_unavailable')
            ->where('error.retryable', true)
        );
    }

    public function test_quran_index_handles_provider_429_with_retry_after(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response([], 429, ['Retry-After' => '45']),
        ]);

        $response = $this->get('/quran');

        $response->assertStatus(429);
        $response->assertHeader('Retry-After', '45');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Quran/Index')
            ->where('catalog', null)
            ->where('error.code', 'provider_rate_limited')
            ->where('error.retry_after_seconds', 45)
        );
    }

    public function test_quran_index_handles_contract_violation_without_rendering_partial_data(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response(['code' => 500, 'message' => 'Error', 'data' => []], 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $this->get('/quran')
            ->assertStatus(503)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Quran/Index')
                ->where('catalog', null)
                ->where('error.code', 'provider_data_invalid')
                ->where('error.retryable', false)
            );
    }

    public function test_quran_service_does_not_cache_by_default_and_caches_only_when_enabled(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($this->dummySurahListPayload(), 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $this->get('/quran')->assertOk();
        $this->get('/quran')->assertOk();
        Http::assertSentCount(2);

        config()->set('equran.cache.enabled', true);

        $this->get('/quran')->assertOk();
        $this->get('/quran')->assertOk();
        Http::assertSentCount(3);
    }
}
