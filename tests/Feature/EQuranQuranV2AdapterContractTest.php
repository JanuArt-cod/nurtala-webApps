<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Quran\Contracts\QuranProvider;
use App\Domain\Shared\Exceptions\ProviderException;
use App\Infrastructure\Providers\EQuran\EQuranQuranV2Adapter;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EQuranQuranV2AdapterContractTest extends TestCase
{
    private QuranProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        RateLimiter::clear('external-provider:equran.id');
        $this->provider = $this->app->make(QuranProvider::class);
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

    public function test_container_resolves_quran_provider_to_equran_adapter(): void
    {
        $this->assertInstanceOf(EQuranQuranV2Adapter::class, $this->provider);
    }

    public function test_list_surahs_against_live_fixture(): void
    {
        $raw = $this->loadFixture('surat_list.json');

        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response($raw, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'public, max-age=2592000',
            ]),
        ]);

        $collection = $this->provider->listSurahs();

        $this->assertSame(114, $collection->totalSurahs);
        $this->assertCount(114, $collection->surahs);
        $this->assertSame(6236, $collection->totalAyahs);
        $this->assertFalse($collection->source->contentCacheAllowed);
        $this->assertFalse($collection->source->offlineAllowed);

        $slugs = array_map(static fn ($s): string => $s->slug, $collection->surahs);
        $this->assertCount(114, array_unique($slugs));
        $this->assertSame('yasin', $collection->surahs[35]->slug);
        $this->assertSame('Mekah', $collection->surahs[0]->revelationPlace);

        foreach ($collection->surahs as $surah) {
            $this->assertNotSame('', $surah->descriptionPlain);
            $this->assertSame(0, preg_match('/<[^>]+>/', $surah->descriptionPlain));
            $this->assertCount(6, $surah->audioFull);
            foreach ($surah->audioFull as $track) {
                $this->assertFalse($track->labelVerified);
                $this->assertNull($track->reciterLabel);
                $this->assertStringStartsWith('https://cdn.equran.id/', $track->url);
            }
        }
    }

    public function test_get_surah_1_preserves_exact_text_and_normalizes_false_prev(): void
    {
        $raw = $this->loadFixture('surat_1.json');
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        Http::fake([
            'https://equran.id/api/v2/surat/1' => Http::response($raw, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
            ]),
        ]);

        $detail = $this->provider->getSurah(1);

        $this->assertSame(1, $detail->surah->number);
        $this->assertSame('al-fatihah', $detail->surah->slug);
        $this->assertNull($detail->previousSurah);
        $this->assertNotNull($detail->nextSurah);
        $this->assertSame(2, $detail->nextSurah->number);
        $this->assertCount(7, $detail->verses);

        foreach ($decoded['data']['ayat'] as $index => $rawVerse) {
            $verse = $detail->verses[$index];
            $this->assertSame($rawVerse['nomorAyat'], $verse->ayahNumber);
            $this->assertSame($rawVerse['teksArab'], $verse->arabicText);
            $this->assertSame($rawVerse['teksLatin'], $verse->transliteration);
            $this->assertSame($rawVerse['teksIndonesia'], $verse->translationId);
            $this->assertCount(6, $verse->audio);
        }
    }

    public function test_get_surah_114_preserves_exact_text_and_normalizes_null_next(): void
    {
        $raw = $this->loadFixture('surat_114.json');
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        Http::fake([
            'https://equran.id/api/v2/surat/114' => Http::response($raw, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
            ]),
        ]);

        $detail = $this->provider->getSurah(114);

        $this->assertSame(114, $detail->surah->number);
        $this->assertNotNull($detail->previousSurah);
        $this->assertSame(113, $detail->previousSurah->number);
        $this->assertNull($detail->nextSurah);
        $this->assertCount(6, $detail->verses);

        foreach ($decoded['data']['ayat'] as $index => $rawVerse) {
            $this->assertSame($rawVerse['teksArab'], $detail->verses[$index]->arabicText);
            $this->assertSame($rawVerse['teksIndonesia'], $detail->verses[$index]->translationId);
        }
    }

    public function test_get_tafsir_1_preserves_exact_text_and_normalizes_false_prev(): void
    {
        $raw = $this->loadFixture('tafsir_1.json');
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        Http::fake([
            'https://equran.id/api/v2/tafsir/1' => Http::response($raw, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
            ]),
        ]);

        $tafsir = $this->provider->getTafsir(1);

        $this->assertNotNull($tafsir);
        $this->assertNull($tafsir->previousSurah);
        $this->assertNotNull($tafsir->nextSurah);
        $this->assertSame(2, $tafsir->nextSurah->number);
        $this->assertCount(7, $tafsir->items);

        foreach ($decoded['data']['tafsir'] as $index => $rawItem) {
            $this->assertSame($rawItem['ayat'], $tafsir->items[$index]->ayahNumber);
            $this->assertSame($rawItem['teks'], $tafsir->items[$index]->text);
        }
    }

    #[DataProvider('invalidSurahIdProvider')]
    public function test_out_of_range_ids_throw_without_outbound_http_call(int $id): void
    {
        Http::fake();

        try {
            $this->provider->getSurah($id);
            $this->fail("getSurah({$id}) seharusnya melempar InvalidArgumentException.");
        } catch (InvalidArgumentException) {
            // expected
        }

        try {
            $this->provider->getTafsir($id);
            $this->fail("getTafsir({$id}) seharusnya melempar InvalidArgumentException.");
        } catch (InvalidArgumentException) {
            // expected
        }

        Http::assertNothingSent();
    }

    public static function invalidSurahIdProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'above max' => [115],
        ];
    }

    public function test_get_tafsir_returns_null_on_404(): void
    {
        Http::fake([
            'https://equran.id/api/v2/tafsir/1' => Http::response(
                ['code' => 404, 'message' => 'Data not found'],
                404
            ),
        ]);

        $this->assertNull($this->provider->getTafsir(1));
    }

    public function test_invalid_audio_url_is_dropped_without_breaking_verses(): void
    {
        $raw = $this->loadFixture('surat_1.json');
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $expectedArabic = $decoded['data']['ayat'][0]['teksArab'];
        $decoded['data']['ayat'][0]['audio']['01'] = 'http://evil.example/001001.mp3';

        Http::fake([
            'https://equran.id/api/v2/surat/1' => Http::response($decoded, 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $detail = $this->provider->getSurah(1);

        $this->assertSame($expectedArabic, $detail->verses[0]->arabicText);
        $this->assertArrayNotHasKey('01', $detail->verses[0]->audio);
        $this->assertCount(5, $detail->verses[0]->audio);
    }

    public function test_http_200_with_error_wrapper_throws_contract_violation(): void
    {
        Http::fake([
            'https://equran.id/api/v2/surat' => Http::response(
                ['code' => 404, 'message' => 'Data not found', 'data' => []],
                200,
                ['Content-Type' => 'application/json']
            ),
        ]);

        try {
            $this->provider->listSurahs();
            $this->fail('Wrapper code != 200 seharusnya melempar contract_violation.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }
    }
}