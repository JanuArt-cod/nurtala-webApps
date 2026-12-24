<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Shared\DTOs\ProviderSourceMeta;
use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Worship\Contracts\DuaProvider;
use App\Domain\Worship\Contracts\PrayerScheduleProvider;
use App\Domain\Worship\Contracts\RamadanImsakiyahProvider;
use App\Domain\Worship\DTOs\DuaCollection;
use App\Domain\Worship\DTOs\DuaDetail;
use App\Domain\Worship\DTOs\DuaItem;
use App\Domain\Worship\DTOs\ImsakiyahDay;
use App\Domain\Worship\DTOs\ImsakiyahSchedule;
use App\Domain\Worship\DTOs\PrayerScheduleCollection;
use App\Domain\Worship\DTOs\PrayerScheduleDay;
use App\Domain\Worship\DTOs\RegionCollection;
use App\Domain\Worship\Services\WorshipService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

class WorshipFeatureTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['equran.cache.enabled' => false]);
        Cache::flush();
    }

    private function sourceMeta(string $contract, string $endpointPath): ProviderSourceMeta
    {
        return new ProviderSourceMeta(
            provider: 'equran.id',
            contract: $contract,
            endpointPath: $endpointPath,
            retrievedAt: '2026-12-22T00:00:00Z',
            attributionName: 'EQuran.id',
            attributionUrl: 'https://equran.id',
            cachePolicyVersion: 'conservative-test',
            contentCacheAllowed: false,
            offlineAllowed: false,
        );
    }

    private function bindDefaultStubs(): void
    {
        $source = fn (string $c, string $p): ProviderSourceMeta => $this->sourceMeta($c, $p);

        $this->app->instance(PrayerScheduleProvider::class, new class($source) implements PrayerScheduleProvider
        {
            public function __construct(private $sourceFn) {}

            public function listProvinces(): RegionCollection
            {
                return new RegionCollection(
                    source: ($this->sourceFn)('shalat-v2', '/api/v2/shalat/provinsi'),
                    level: 'province',
                    parentProvince: null,
                    items: ['Jawa Barat', 'DKI Jakarta'],
                );
            }

            public function listRegencies(string $province): RegionCollection
            {
                return new RegionCollection(
                    source: ($this->sourceFn)('shalat-v2', '/api/v2/shalat/kabkota'),
                    level: 'regency',
                    parentProvince: $province,
                    items: ['Kab. Bogor', 'Kota Bogor'],
                );
            }

            public function getMonthlySchedule(string $province, string $regency, int $month, int $year): PrayerScheduleCollection
            {
                return new PrayerScheduleCollection(
                    source: ($this->sourceFn)('shalat-v2', '/api/v2/shalat'),
                    province: $province,
                    regency: $regency,
                    month: $month,
                    monthName: 'Desember',
                    year: $year,
                    days: [
                        new PrayerScheduleDay(
                            day: 1,
                            date: sprintf('%04d-%02d-01', $year, $month),
                            dayName: 'Selasa',
                            imsak: '03:56',
                            subuh: '04:06',
                            terbit: '05:20',
                            dhuha: '05:53',
                            dzuhur: '11:45',
                            ashar: '15:10',
                            maghrib: '18:04',
                            isya: '19:14',
                        ),
                    ],
                );
            }
        });

        $this->app->instance(RamadanImsakiyahProvider::class, new class($source) implements RamadanImsakiyahProvider
        {
            public function __construct(private $sourceFn) {}

            public function listProvinces(): RegionCollection
            {
                return new RegionCollection(
                    source: ($this->sourceFn)('imsakiyah-v2', '/api/v2/imsakiyah/provinsi'),
                    level: 'province',
                    parentProvince: null,
                    items: ['Jawa Barat'],
                );
            }

            public function listRegencies(string $province): RegionCollection
            {
                return new RegionCollection(
                    source: ($this->sourceFn)('imsakiyah-v2', '/api/v2/imsakiyah/kabkota'),
                    level: 'regency',
                    parentProvince: $province,
                    items: ['Kota Bogor'],
                );
            }

            public function getImsakiyah(string $province, string $regency): ImsakiyahSchedule
            {
                return new ImsakiyahSchedule(
                    source: ($this->sourceFn)('imsakiyah-v2', '/api/v2/imsakiyah'),
                    province: $province,
                    regency: $regency,
                    hijriYear: '1448',
                    gregorianYear: '2027',
                    status: 'perkiraan',
                    isEstimate: true,
                    note: 'Menunggu ketetapan resmi sidang isbat.',
                    startDate: '2027-02-08',
                    endDate: '2027-03-09',
                    days: [
                        new ImsakiyahDay(
                            ramadanDay: 1,
                            gregorianDate: '2027-02-08',
                            dayName: 'Senin',
                            imsak: '04:28',
                            subuh: '04:38',
                            terbit: '05:49',
                            dhuha: '06:21',
                            dzuhur: '12:11',
                            ashar: '15:26',
                            maghrib: '18:25',
                            isya: '19:32',
                        ),
                    ],
                );
            }
        });

        $this->app->instance(DuaProvider::class, new class($source) implements DuaProvider
        {
            public function __construct(private $sourceFn) {}

            public function listDuas(): DuaCollection
            {
                return new DuaCollection(
                    source: ($this->sourceFn)('doa', '/api/doa'),
                    total: 2,
                    groups: ['Grup A', 'Grup B'],
                    items: [
                        new DuaItem(
                            id: 1,
                            group: 'Grup A',
                            title: 'Item Uji Pagi',
                            arabicText: 'نص تجريبي مع تشكيلَ  ',
                            transliteration: 'Transliterasi uji',
                            translationId: 'Arti uji pagi',
                            about: 'Referensi uji satu',
                            tags: ['pagi', 'harian'],
                        ),
                        new DuaItem(
                            id: 2,
                            group: 'Grup B',
                            title: 'Item Uji Malam',
                            arabicText: 'نص آخر  ',
                            transliteration: null,
                            translationId: null,
                            about: null,
                            tags: ['malam'],
                        ),
                    ],
                );
            }

            public function getDua(int $id): ?DuaDetail
            {
                if ($id === 1) {
                    return new DuaDetail(
                        source: ($this->sourceFn)('doa', '/api/doa/1'),
                        item: new DuaItem(
                            id: 1,
                            group: 'Grup A',
                            title: 'Item Uji Pagi',
                            arabicText: 'نص تجريبي مع تشكيلَ  ',
                            transliteration: 'Transliterasi uji',
                            translationId: 'Arti uji pagi',
                            about: 'Referensi uji satu',
                            tags: ['pagi', 'harian'],
                        ),
                    );
                }

                return null;
            }
        });
    }

    public function test_worship_and_tasbih_pages_render_without_outbound_http(): void
    {
        $this->app->instance(PrayerScheduleProvider::class, new class implements PrayerScheduleProvider
        {
            public function listProvinces(): RegionCollection { throw new LogicException('Tidak boleh dipanggil saat render HTML.'); }
            public function listRegencies(string $province): RegionCollection { throw new LogicException('Tidak boleh dipanggil saat render HTML.'); }
            public function getMonthlySchedule(string $province, string $regency, int $month, int $year): PrayerScheduleCollection { throw new LogicException('Tidak boleh dipanggil saat render HTML.'); }
        });

        $this->get('/ibadah')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Worship/Index')
                ->where('meta.canonical', url('/ibadah'))
                ->where('policy.content_cache_allowed', false)
                ->where('policy.offline_allowed', false)
                ->has('defaultPeriod.month')
                ->has('defaultPeriod.year')
            );

        $this->get('/ibadah/tasbih')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Worship/Tasbih')
                ->where('meta.canonical', url('/ibadah/tasbih'))
                ->where('policy.offline_allowed', false)
            );
    }

    public function test_prayer_endpoints_return_validated_json_with_no_store_and_noindex(): void
    {
        $this->bindDefaultStubs();

        $provRes = $this->getJson('/ibadah/wilayah/provinsi');
        $provRes->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.source.content_cache_allowed', false);
        $this->assertStringContainsString('no-store', (string) $provRes->headers->get('Cache-Control'));

        $this->getJson('/ibadah/wilayah/kabkota?provinsi=Jawa%20Barat')
            ->assertOk()
            ->assertJsonPath('data.parent_province', 'Jawa Barat')
            ->assertJsonPath('data.items.1', 'Kota Bogor');

        $this->getJson('/ibadah/jadwal-salat?provinsi=Jawa%20Barat&kabkota=Kota%20Bogor&bulan=12&tahun=2026')
            ->assertOk()
            ->assertJsonPath('data.month', 12)
            ->assertJsonPath('data.year', 2026)
            ->assertJsonPath('data.days.0.imsak', '03:56')
            ->assertJsonPath('data.days.0.subuh', '04:06');
    }

    public function test_imsakiyah_endpoints_return_estimate_metadata(): void
    {
        $this->bindDefaultStubs();

        $this->getJson('/ibadah/imsakiyah/provinsi')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('data.items.0', 'Jawa Barat');

        $this->getJson('/ibadah/imsakiyah/kabkota?provinsi=Jawa%20Barat')
            ->assertOk()
            ->assertJsonPath('data.items.0', 'Kota Bogor');

        $this->getJson('/ibadah/imsakiyah?provinsi=Jawa%20Barat&kabkota=Kota%20Bogor')
            ->assertOk()
            ->assertJsonPath('data.hijri_year', '1448')
            ->assertJsonPath('data.is_estimate', true)
            ->assertJsonPath('data.days.0.ramadan_day', 1);
    }

    public function test_dua_endpoints_filter_safely_and_preserve_verbatim_arabic_text(): void
    {
        $this->bindDefaultStubs();

        $res = $this->getJson('/ibadah/doa?grup=Grup%20A&q=pagi');
        $res->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.filtered_total', 1)
            ->assertJsonPath('data.groups.0', 'Grup A')
            ->assertJsonPath('data.groups.1', 'Grup B')
            ->assertJsonPath('data.items.0.arabic_text', 'نص تجريبي مع تشكيلَ  ');

        $this->getJson('/ibadah/doa/1')
            ->assertOk()
            ->assertJsonPath('data.item.id', 1)
            ->assertJsonPath('data.item.arabic_text', 'نص تجريبي مع تشكيلَ  ');

        $this->getJson('/ibadah/doa/9999')
            ->assertStatus(404)
            ->assertJsonPath('status', 'not_found');

        $this->getJson('/ibadah/doa/0')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid_parameter');
    }

    public function test_invalid_inputs_are_rejected_without_calling_provider(): void
    {
        $this->app->instance(PrayerScheduleProvider::class, new class implements PrayerScheduleProvider
        {
            public function listProvinces(): RegionCollection { throw new LogicException('Tidak boleh dipanggil.'); }
            public function listRegencies(string $province): RegionCollection { throw new LogicException('Tidak boleh dipanggil.'); }
            public function getMonthlySchedule(string $province, string $regency, int $month, int $year): PrayerScheduleCollection { throw new LogicException('Tidak boleh dipanggil.'); }
        });

        $this->getJson('/ibadah/wilayah/kabkota')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid_parameter');

        $this->getJson('/ibadah/jadwal-salat?provinsi=Jawa%20Barat&kabkota=Kota%20Bogor&bulan=13&tahun=2026')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid_parameter');

        $this->getJson('/ibadah/jadwal-salat?provinsi=Jawa%20Barat&kabkota=Kota%20Bogor&bulan=12&tahun=1969')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid_parameter');

        $this->getJson('/ibadah/jadwal-salat?provinsi=Jawa%20Barat%0AEvil&kabkota=Kota%20Bogor&bulan=12&tahun=2026')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid_parameter');
    }

    public function test_provider_errors_map_to_user_friendly_responses(): void
    {
        $this->app->instance(PrayerScheduleProvider::class, new class implements PrayerScheduleProvider
        {
            public function listProvinces(): RegionCollection
            {
                throw ProviderException::rateLimited('equran.id', '/api/v2/shalat/provinsi', 429, 30);
            }

            public function listRegencies(string $province): RegionCollection
            {
                throw ProviderException::timeout('equran.id', '/api/v2/shalat/kabkota');
            }

            public function getMonthlySchedule(string $province, string $regency, int $month, int $year): PrayerScheduleCollection
            {
                throw ProviderException::contractViolation('equran.id', '/api/v2/shalat', 'bad schema');
            }
        });

        $this->getJson('/ibadah/wilayah/provinsi')
            ->assertStatus(429)
            ->assertHeader('Retry-After', '30')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertJsonPath('status', 'provider_rate_limited')
            ->assertJsonPath('retryable', true)
            ->assertJsonPath('data', null);

        $this->getJson('/ibadah/wilayah/kabkota?provinsi=Jawa%20Barat')
            ->assertStatus(504)
            ->assertJsonPath('status', 'provider_timeout')
            ->assertJsonPath('retryable', true);

        $this->getJson('/ibadah/jadwal-salat?provinsi=Jawa%20Barat&kabkota=Kota%20Bogor&bulan=12&tahun=2026')
            ->assertStatus(502)
            ->assertJsonPath('status', 'provider_data_invalid')
            ->assertJsonPath('retryable', false)
            ->assertJsonPath('data', null);
    }

    public function test_worship_service_does_not_cache_by_default_and_caches_only_when_enabled(): void
    {
        $calls = 0;
        $source = fn (string $c, string $p): ProviderSourceMeta => $this->sourceMeta($c, $p);

        $this->app->instance(PrayerScheduleProvider::class, new class($calls, $source) implements PrayerScheduleProvider
        {
            public function __construct(private int &$calls, private $sourceFn) {}

            public function listProvinces(): RegionCollection
            {
                $this->calls++;

                return new RegionCollection(
                    source: ($this->sourceFn)('shalat-v2', '/api/v2/shalat/provinsi'),
                    level: 'province',
                    parentProvince: null,
                    items: ['Jawa Barat'],
                );
            }

            public function listRegencies(string $province): RegionCollection { throw new LogicException('Tidak dipanggil.'); }
            public function getMonthlySchedule(string $province, string $regency, int $month, int $year): PrayerScheduleCollection { throw new LogicException('Tidak dipanggil.'); }
        });

        $this->bindNonPrayerStubs($source);

        $service = $this->app->make(WorshipService::class);
        $service->listPrayerProvinces();
        $service->listPrayerProvinces();
        $this->assertSame(2, $calls);

        config(['equran.cache.enabled' => true]);
        $service->listPrayerProvinces();
        $service->listPrayerProvinces();
        $this->assertSame(3, $calls);
    }

    private function bindNonPrayerStubs(callable $source): void
    {
        $this->app->instance(RamadanImsakiyahProvider::class, new class($source) implements RamadanImsakiyahProvider
        {
            public function __construct(private $sourceFn) {}
            public function listProvinces(): RegionCollection { throw new LogicException('Tidak dipanggil.'); }
            public function listRegencies(string $province): RegionCollection { throw new LogicException('Tidak dipanggil.'); }
            public function getImsakiyah(string $province, string $regency): ImsakiyahSchedule { throw new LogicException('Tidak dipanggil.'); }
        });

        $this->app->instance(DuaProvider::class, new class($source) implements DuaProvider
        {
            public function __construct(private $sourceFn) {}
            public function listDuas(): DuaCollection { throw new LogicException('Tidak dipanggil.'); }
            public function getDua(int $id): ?DuaDetail { throw new LogicException('Tidak dipanggil.'); }
        });
    }

    public function test_prayer_times_page_renders_with_valid_tab_and_without_outbound_http(): void
    {
        $this->get('/ibadah/waktu-salat')
            ->assertOk()
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
                ->component('Public/Worship/PrayerTimes')
                ->where('initialTab', 'salat')
                ->where('meta.canonical', url('/ibadah/waktu-salat'))
            );

        $this->get('/ibadah/waktu-salat?tab=imsakiyah')
            ->assertOk()
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
                ->component('Public/Worship/PrayerTimes')
                ->where('initialTab', 'imsakiyah')
            );

        $this->get('/ibadah/waktu-salat?tab=sembarang')
            ->assertOk()
            ->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
                ->component('Public/Worship/PrayerTimes')
                ->where('initialTab', 'salat')
            );
    }
}
