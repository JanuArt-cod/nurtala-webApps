<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Shared\Exceptions\ProviderException;
use App\Domain\Worship\Validators\WorshipDataValidator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WorshipDataValidatorTest extends TestCase
{
    private WorshipDataValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new WorshipDataValidator();
    }

    #[DataProvider('invalidParamProvider')]
    public function test_rejects_invalid_text_params(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->assertNonEmptyParam($value, 'provinsi');
    }

    public static function invalidParamProvider(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ['   '],
            'newline control char' => ["Jawa\nBarat"],
            'over length' => [str_repeat('a', 121)],
        ];
    }

    #[DataProvider('invalidMonthProvider')]
    public function test_rejects_out_of_range_month(int $month): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->assertValidMonth($month);
    }

    public static function invalidMonthProvider(): array
    {
        return [
            'zero' => [0],
            'thirteen' => [13],
        ];
    }

    #[DataProvider('invalidYearProvider')]
    public function test_rejects_out_of_range_year(int $year): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->assertValidYear($year);
    }

    public static function invalidYearProvider(): array
    {
        return [
            'below min' => [1969],
            'above max' => [2101],
        ];
    }

    #[DataProvider('invalidDuaIdProvider')]
    public function test_rejects_non_positive_dua_id(int $id): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->assertValidDuaId($id);
    }

    public static function invalidDuaIdProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-5],
        ];
    }

    public function test_assert_v2_envelope_rejects_non_200_code(): void
    {
        $this->expectException(ProviderException::class);
        $this->validator->assertV2Envelope(
            ['code' => 404, 'message' => 'Data not found', 'data' => []],
            'equran.id',
            '/api/v2/shalat'
        );
    }

    public function test_assert_dua_envelope_rejects_mismatched_total(): void
    {
        $this->expectException(ProviderException::class);
        $this->validator->assertDuaEnvelope(
            ['status' => 'success', 'total' => 2, 'data' => [['id' => 1]]],
            'equran.id',
            '/api/doa'
        );
    }

    public function test_assert_dua_detail_envelope_accepts_object_without_total(): void
    {
        $data = $this->validator->assertDuaDetailEnvelope(
            [
                'status' => 'success',
                'data' => [
                    'id' => 1,
                    'grup' => 'G',
                    'nama' => 'N',
                    'ar' => 'آ',
                    'tr' => '',
                    'idn' => '',
                    'tentang' => '',
                    'tag' => [],
                ],
            ],
            'equran.id',
            '/api/doa/1'
        );

        $this->assertSame(1, $data['id']);
    }

    #[DataProvider('invalidDuaDetailEnvelopeProvider')]
    public function test_assert_dua_detail_envelope_rejects_invalid_shapes(array $payload): void
    {
        try {
            $this->validator->assertDuaDetailEnvelope($payload, 'equran.id', '/api/doa/1');
            $this->fail('Wrapper detail doa tidak valid seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }
    }

    public static function invalidDuaDetailEnvelopeProvider(): array
    {
        return [
            'error status' => [['status' => 'error', 'message' => 'Not found']],
            'empty list data' => [['status' => 'success', 'data' => []]],
            'list array data' => [['status' => 'success', 'data' => [['id' => 1]]]],
            'missing data key' => [['status' => 'success']],
        ];
    }

    public function test_validate_dua_detail_rejects_mismatched_id(): void
    {
        try {
            $this->validator->validateDuaDetailPayload([
                'id' => 2,
                'grup' => 'G',
                'nama' => 'N',
                'ar' => 'آ',
                'tr' => '',
                'idn' => '',
                'tentang' => '',
                'tag' => [],
            ], 1, 'equran.id', '/api/doa/1');
            $this->fail('ID detail doa yang tidak cocok seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }
    }

    public function test_validate_dua_list_allows_empty_optional_fields(): void
    {
        $this->validator->validateDuaListPayload([
            [
                'id' => 42,
                'grup' => 'Doa Saat Mendapat Kabar',
                'nama' => 'Bila Ada Sesuatu Yang Menggembirakan',
                'ar' => 'الْحَمْدُ لِلَّهِ',
                'tr' => '',
                'idn' => '',
                'tentang' => '',
                'tag' => ['kabar'],
            ],
        ], 'equran.id', '/api/doa');

        $this->addToAssertionCount(1);
    }

    public function test_validate_dua_list_rejects_duplicate_id_and_empty_arabic(): void
    {
        try {
            $this->validator->validateDuaListPayload([
                ['id' => 1, 'grup' => 'G', 'nama' => 'N', 'ar' => 'آ', 'tr' => '', 'idn' => '', 'tentang' => '', 'tag' => []],
                ['id' => 1, 'grup' => 'G', 'nama' => 'N', 'ar' => 'ب', 'tr' => '', 'idn' => '', 'tentang' => '', 'tag' => []],
            ], 'equran.id', '/api/doa');
            $this->fail('ID duplikat seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        try {
            $this->validator->validateDuaListPayload([
                ['id' => 2, 'grup' => 'G', 'nama' => 'N', 'ar' => '   ', 'tr' => '', 'idn' => '', 'tentang' => '', 'tag' => []],
            ], 'equran.id', '/api/doa');
            $this->fail('Teks Arab kosong seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }
    }

    public function test_validate_prayer_schedule_rejects_wrong_day_count_and_bad_time(): void
    {
        try {
            $this->validator->validatePrayerSchedulePayload([
                'provinsi' => 'Jawa Barat',
                'kabkota' => 'Kota Bogor',
                'bulan' => 2,
                'tahun' => 2026,
                'bulan_nama' => 'Februari',
                'jadwal' => [],
            ], 2, 2026, 'equran.id', '/api/v2/shalat');
            $this->fail('Jumlah hari tidak cocok seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        $days = [];
        for ($d = 1; $d <= 28; $d++) {
            $days[] = [
                'tanggal' => $d,
                'tanggal_lengkap' => sprintf('2026-02-%02d', $d),
                'hari' => 'Senin',
                'imsak' => $d === 1 ? '24:00' : '04:20',
                'subuh' => '04:30',
                'terbit' => '05:45',
                'dhuha' => '06:15',
                'dzuhur' => '12:00',
                'ashar' => '15:15',
                'maghrib' => '18:05',
                'isya' => '19:15',
            ];
        }

        $this->expectException(ProviderException::class);
        $this->validator->validatePrayerSchedulePayload([
            'provinsi' => 'Jawa Barat',
            'kabkota' => 'Kota Bogor',
            'bulan' => 2,
            'tahun' => 2026,
            'bulan_nama' => 'Februari',
            'jadwal' => $days,
        ], 2, 2026, 'equran.id', '/api/v2/shalat');
    }

    public function test_validate_imsakiyah_rejects_int_hijri_year_and_discontinuous_dates(): void
    {
        $days = $this->makeImsakiyahDays(29);

        try {
            $this->validator->validateImsakiyahPayload([
                'provinsi' => 'Jawa Barat',
                'kabkota' => 'Kota Bogor',
                'hijriah' => 1448,
                'masehi' => '2027',
                'status' => 'resmi',
                'perkiraan' => false,
                'keterangan' => '',
                'mulai' => $days[0]['tanggal_masehi'],
                'selesai' => $days[28]['tanggal_masehi'],
                'imsakiyah' => $days,
            ], 'equran.id', '/api/v2/imsakiyah');
            $this->fail('hijriah bertipe integer seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        $days[5]['tanggal_masehi'] = '2027-02-20';
        $this->expectException(ProviderException::class);
        $this->validator->validateImsakiyahPayload([
            'provinsi' => 'Jawa Barat',
            'kabkota' => 'Kota Bogor',
            'hijriah' => '1448',
            'masehi' => '2027',
            'status' => 'perkiraan',
            'perkiraan' => true,
            'keterangan' => 'Perkiraan.',
            'mulai' => $days[0]['tanggal_masehi'],
            'selesai' => $days[28]['tanggal_masehi'],
            'imsakiyah' => $days,
        ], 'equran.id', '/api/v2/imsakiyah');
    }

    /**
     * @return list<array<string, int|string>>
     */
    private function makeImsakiyahDays(int $count): array
    {
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $day = $i + 1;
            $rows[] = [
                'tanggal' => $day,
                'tanggal_masehi' => date('Y-m-d', strtotime("2027-02-08 +{$i} days")),
                'hari' => 'Senin',
                'imsak' => '04:28',
                'subuh' => '04:38',
                'terbit' => '05:49',
                'dhuha' => '06:21',
                'dzuhur' => '12:11',
                'ashar' => '15:26',
                'maghrib' => '18:25',
                'isya' => '19:32',
            ];
        }

        return $rows;
    }
}