<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Worship\Contracts\DuaProvider;
use App\Domain\Worship\Contracts\PrayerScheduleProvider;
use App\Domain\Worship\Contracts\RamadanImsakiyahProvider;
use App\Domain\Worship\DTOs\DuaDetail;
use App\Infrastructure\Providers\EQuran\EQuranDoaAdapter;
use App\Infrastructure\Providers\EQuran\EQuranImsakiyahAdapter;
use App\Infrastructure\Providers\EQuran\EQuranPrayerAdapter;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Tests\TestCase;

class EQuranWorshipAdaptersContractTest extends TestCase
{
    private DuaProvider $duaProvider;

    private PrayerScheduleProvider $prayerProvider;

    private RamadanImsakiyahProvider $imsakiyahProvider;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        RateLimiter::clear('external-provider:equran.id');
        $this->duaProvider = $this->app->make(DuaProvider::class);
        $this->prayerProvider = $this->app->make(PrayerScheduleProvider::class);
        $this->imsakiyahProvider = $this->app->make(RamadanImsakiyahProvider::class);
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

    public function test_container_resolves_worship_providers_to_equran_adapters(): void
    {
        $this->assertInstanceOf(EQuranDoaAdapter::class, $this->duaProvider);
        $this->assertInstanceOf(EQuranPrayerAdapter::class, $this->prayerProvider);
        $this->assertInstanceOf(EQuranImsakiyahAdapter::class, $this->imsakiyahProvider);
    }

    public function test_list_duas_against_live_fixture(): void
    {
        $raw = $this->loadFixture('doa_list.json');
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        Http::fake([
            'https://equran.id/api/doa' => Http::response($raw, 200, [
                'Content-Type' => 'application/json',
            ]),
        ]);

        $collection = $this->duaProvider->listDuas();

        $this->assertSame(227, $collection->total);
        $this->assertCount(227, $collection->items);
        $this->assertCount(44, $collection->groups);
        $this->assertFalse($collection->source->contentCacheAllowed);
        $this->assertFalse($collection->source->offlineAllowed);

        $byId = [];
        foreach ($collection->items as $item) {
            $byId[$item->id] = $item;
        }

        // Edge case terverifikasi dari audit offline
        $this->assertArrayHasKey(42, $byId);
        $this->assertSame(170, mb_strlen($byId[42]->arabicText, 'UTF-8'));
        $this->assertNull($byId[42]->transliteration);
        $this->assertNull($byId[42]->translationId);
        $this->assertNotNull($byId[42]->about);

        $this->assertArrayHasKey(144, $byId);
        $this->assertSame('Ucapan Terkait Hari Raya.', $byId[144]->group);
        $this->assertSame(144, mb_strlen($byId[144]->arabicText, 'UTF-8'));
        $this->assertNull($byId[144]->about);

        // Pastikan seluruh teks & tag diteruskan apa adanya tanpa mutasi
        foreach ($decoded['data'] as $index => $rawItem) {
            $item = $collection->items[$index];
            $this->assertSame($rawItem['id'], $item->id);
            $this->assertSame($rawItem['grup'], $item->group);
            $this->assertSame($rawItem['nama'], $item->title);
            $this->assertSame($rawItem['ar'], $item->arabicText);
            $this->assertSame($rawItem['tag'], $item->tags);
            if ($rawItem['tr'] !== '') {
                $this->assertSame($rawItem['tr'], $item->transliteration);
            }
            if ($rawItem['idn'] !== '') {
                $this->assertSame($rawItem['idn'], $item->translationId);
            }
            if ($rawItem['tentang'] !== '') {
                $this->assertSame($rawItem['tentang'], $item->about);
            }
        }
    }

    public function test_get_dua_1_against_live_fixture(): void
    {
        $raw = $this->loadFixture('doa_1.json');
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $rawItem = $decoded['data'];

        Http::fake([
            'https://equran.id/api/doa/1' => Http::response($raw, 200, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'public, max-age=2592000, stale-while-revalidate=604800',
                'ETag' => 'W/"1xorzknyy8w8"',
            ]),
        ]);

        $this->assertArrayNotHasKey('total', $decoded);

        $detail = $this->duaProvider->getDua(1);

        $this->assertInstanceOf(DuaDetail::class, $detail);
        $this->assertSame('doa', $detail->source->contract);
        $this->assertSame('/api/doa/1', $detail->source->endpointPath);
        $this->assertSame('W/"1xorzknyy8w8"', $detail->source->etag);
        $this->assertSame('public, max-age=2592000, stale-while-revalidate=604800', $detail->source->cacheControl);
        $this->assertFalse($detail->source->contentCacheAllowed);
        $this->assertFalse($detail->source->offlineAllowed);

        $item = $detail->item;
        $this->assertSame(1, $item->id);
        $this->assertSame($rawItem['grup'], $item->group);
        $this->assertSame($rawItem['nama'], $item->title);
        $this->assertSame($rawItem['ar'], $item->arabicText);
        $this->assertSame($rawItem['tag'], $item->tags);
        $this->assertCount(2, $item->tags);
        if ($rawItem['tr'] !== '') {
            $this->assertSame($rawItem['tr'], $item->transliteration);
        }
        if ($rawItem['idn'] !== '') {
            $this->assertSame($rawItem['idn'], $item->translationId);
        }
        if ($rawItem['tentang'] !== '') {
            $this->assertSame($rawItem['tentang'], $item->about);
        }
    }

    public function test_get_dua_9999_returns_null_on_live_404_fixture(): void
    {
        $raw = $this->loadFixture('doa_9999.json');

        Http::fake([
            'https://equran.id/api/doa/9999' => Http::response($raw, 404, [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'public, max-age=2592000, stale-while-revalidate=604800',
                'ETag' => '"tfgwj0zgn922"',
            ]),
        ]);

        $this->assertNull($this->duaProvider->getDua(9999));
        Http::assertSentCount(1);
    }

    public function test_prayer_regions_and_schedule_use_get_against_live_fixtures(): void
    {
        $provRaw = $this->loadFixture('shalat_provinsi.json');
        $kabRaw = $this->loadFixture('shalat_kabkota_jabar.json');
        $schedRaw = $this->loadFixture('shalat_bogor.json');

        Http::fake(static function (Request $request) use ($provRaw, $kabRaw, $schedRaw) {
            return match (parse_url($request->url(), PHP_URL_PATH)) {
                '/api/v2/shalat/provinsi' => Http::response($provRaw, 200, ['Content-Type' => 'application/json']),
                '/api/v2/shalat/kabkota' => Http::response($kabRaw, 200, ['Content-Type' => 'application/json']),
                '/api/v2/shalat' => Http::response($schedRaw, 200, ['Content-Type' => 'application/json']),
                default => Http::response([], 404),
            };
        });

        $provinces = $this->prayerProvider->listProvinces();
        $this->assertSame('province', $provinces->level);
        $this->assertNull($provinces->parentProvince);
        $this->assertCount(34, $provinces->items);
        $this->assertContains('Jawa Barat', $provinces->items);

        $regencies = $this->prayerProvider->listRegencies('Jawa Barat');
        $this->assertSame('regency', $regencies->level);
        $this->assertSame('Jawa Barat', $regencies->parentProvince);
        $this->assertCount(27, $regencies->items);
        $this->assertContains('Kab. Bogor', $regencies->items);
        $this->assertContains('Kota Bogor', $regencies->items);

        $schedule = $this->prayerProvider->getMonthlySchedule('Jawa Barat', 'Kota Bogor', 12, 2026);
        $this->assertSame('Jawa Barat', $schedule->province);
        $this->assertSame('Kota Bogor', $schedule->regency);
        $this->assertSame(12, $schedule->month);
        $this->assertSame('Desember', $schedule->monthName);
        $this->assertSame(2026, $schedule->year);
        $this->assertCount(31, $schedule->days);

        $first = $schedule->days[0];
        $this->assertSame('2026-12-01', $first->date);
        $this->assertSame('Selasa', $first->dayName);
        $this->assertSame('03:56', $first->imsak);
        $this->assertSame('04:06', $first->subuh);
        $this->assertSame('19:14', $first->isya);

        foreach ($schedule->days as $day) {
            $this->assertTrue(
                $day->imsak < $day->subuh
                && $day->subuh < $day->terbit
                && $day->terbit < $day->dhuha
                && $day->dhuha < $day->dzuhur
                && $day->dzuhur < $day->ashar
                && $day->ashar < $day->maghrib
                && $day->maghrib < $day->isya
            );
        }

        Http::assertSent(static function (Request $request): bool {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_PATH) === '/api/v2/shalat'
                && ($query['provinsi'] ?? null) === 'Jawa Barat'
                && ($query['kabkota'] ?? null) === 'Kota Bogor'
                && ($query['bulan'] ?? null) === '12'
                && ($query['tahun'] ?? null) === '2026';
        });
    }

    public function test_imsakiyah_regions_against_live_fixtures(): void
    {
        $provRaw = $this->loadFixture('imsakiyah_provinsi.json');
        $kabRaw = $this->loadFixture('imsakiyah_kabkota_jabar.json');

        Http::fake(static function (Request $request) use ($provRaw, $kabRaw) {
            return match (parse_url($request->url(), PHP_URL_PATH)) {
                '/api/v2/imsakiyah/provinsi' => Http::response($provRaw, 200, [
                    'Content-Type' => 'application/json',
                    'Last-Modified' => 'Sat, 12 Dec 2026 12:50:44 GMT',
                ]),
                '/api/v2/imsakiyah/kabkota' => Http::response($kabRaw, 200, [
                    'Content-Type' => 'application/json',
                    'Last-Modified' => 'Fri, 18 Dec 2026 17:43:12 GMT',
                ]),
                default => Http::response([], 404),
            };
        });

        $provinces = $this->imsakiyahProvider->listProvinces();
        $this->assertSame('province', $provinces->level);
        $this->assertNull($provinces->parentProvince);
        $this->assertSame('imsakiyah-v2', $provinces->source->contract);
        $this->assertFalse($provinces->source->contentCacheAllowed);
        $this->assertFalse($provinces->source->offlineAllowed);
        $this->assertCount(34, $provinces->items);
        $this->assertContains('Aceh', $provinces->items);
        $this->assertContains('Bali', $provinces->items);
        $this->assertContains('Banten', $provinces->items);
        $this->assertContains('Jawa Barat', $provinces->items);

        $regencies = $this->imsakiyahProvider->listRegencies('Jawa Barat');
        $this->assertSame('regency', $regencies->level);
        $this->assertSame('Jawa Barat', $regencies->parentProvince);
        $this->assertSame('imsakiyah-v2', $regencies->source->contract);
        $this->assertCount(27, $regencies->items);
        $this->assertContains('Kab. Bandung', $regencies->items);
        $this->assertContains('Kab. Bandung Barat', $regencies->items);
        $this->assertContains('Kab. Bekasi', $regencies->items);
        $this->assertContains('Kota Bogor', $regencies->items);

        Http::assertSent(static function (Request $request): bool {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_PATH) === '/api/v2/imsakiyah/kabkota'
                && ($query['provinsi'] ?? null) === 'Jawa Barat';
        });
    }

    public function test_imsakiyah_against_live_fixture(): void
    {
        $raw = $this->loadFixture('imsakiyah_bogor.json');

        Http::fake(static function (Request $request) use ($raw) {
            return Http::response($raw, 200, [
                'Content-Type' => 'application/json',
                'Cache-Control' => 'public, max-age=300',
            ]);
        });

        $schedule = $this->imsakiyahProvider->getImsakiyah('Jawa Barat', 'Kota Bogor');

        $this->assertSame('1448', $schedule->hijriYear);
        $this->assertSame('2027', $schedule->gregorianYear);
        $this->assertSame('perkiraan', $schedule->status);
        $this->assertTrue($schedule->isEstimate);
        $this->assertStringContainsString('sidang isbat', $schedule->note);
        $this->assertSame('2027-02-08', $schedule->startDate);
        $this->assertSame('2027-03-09', $schedule->endDate);
        $this->assertCount(30, $schedule->days);
        $this->assertSame('public, max-age=300', $schedule->source->cacheControl);
        $this->assertFalse($schedule->source->contentCacheAllowed);
        $this->assertFalse($schedule->source->offlineAllowed);

        $first = $schedule->days[0];
        $this->assertSame(1, $first->ramadanDay);
        $this->assertSame('2027-02-08', $first->gregorianDate);
        $this->assertSame('04:28', $first->imsak);
        $this->assertSame('04:38', $first->subuh);
    }

    public function test_invalid_inputs_throw_without_outbound_http_call(): void
    {
        Http::fake();

        $calls = [
            fn () => $this->duaProvider->getDua(0),
            fn () => $this->duaProvider->getDua(-1),
            fn () => $this->prayerProvider->listRegencies('  '),
            fn () => $this->prayerProvider->getMonthlySchedule('Jawa Barat', 'Kota Bogor', 13, 2026),
            fn () => $this->prayerProvider->getMonthlySchedule('Jawa Barat', 'Kota Bogor', 12, 1969),
            fn () => $this->imsakiyahProvider->listRegencies('  '),
            fn () => $this->imsakiyahProvider->getImsakiyah('', 'Kota Bogor'),
        ];

        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('Seharusnya melempar InvalidArgumentException.');
            } catch (InvalidArgumentException) {
                // expected
            }
        }

        Http::assertNothingSent();
    }

    public function test_http_200_error_wrapper_throws_contract_violation(): void
    {
        Http::fake([
            'https://equran.id/api/doa' => Http::response(['status' => 'error', 'data' => []], 200),
            'https://equran.id/api/doa/1' => Http::response(['status' => 'error', 'message' => 'Data tidak ditemukan'], 200),
            'https://equran.id/api/doa/2' => Http::response([
                'status' => 'success',
                'data' => [
                    'id' => 99,
                    'grup' => 'G',
                    'nama' => 'N',
                    'ar' => 'آ',
                    'tr' => '',
                    'idn' => '',
                    'tentang' => '',
                    'tag' => [],
                ],
            ], 200),
        ]);

        try {
            $this->duaProvider->listDuas();
            $this->fail('Wrapper doa error seharusnya melempar contract_violation.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        try {
            $this->duaProvider->getDua(1);
            $this->fail('Wrapper detail doa error seharusnya melempar contract_violation.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        try {
            $this->duaProvider->getDua(2);
            $this->fail('ID detail doa tidak cocok seharusnya melempar contract_violation.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }
    }
}