<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Quran\Support\PlainTextNormalizer;
use App\Domain\Quran\Support\SurahSlugger;
use App\Domain\Quran\Validators\QuranDataValidator;
use App\Domain\Shared\Exceptions\ProviderException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuranDataValidatorTest extends TestCase
{
    private QuranDataValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new QuranDataValidator();
    }

    #[DataProvider('slugProvider')]
    public function test_generates_deterministic_surah_slugs(string $latinName, string $expectedSlug): void
    {
        $this->assertSame($expectedSlug, SurahSlugger::fromLatinName($latinName));
    }

    public static function slugProvider(): array
    {
        return [
            ['Al-Fatihah', 'al-fatihah'],
            ['Yasin', 'yasin'],
            ["Al-An'am", 'al-anam'],
            ["Ar-Ra'd", 'ar-rad'],
            ["Asy-Syu'ara'", 'asy-syuara'],
            ['An-Nas', 'an-nas'],
        ];
    }

    public function test_plain_text_normalizer_converts_metadata_html_safely(): void
    {
        $input = 'Surat <i>Al-Fatihah</i><br><br/>Baris &amp; teks<script>alert(1)</script><style>.x{color:red}</style>';
        $this->assertSame("Surat Al-Fatihah\n\nBaris & teks", PlainTextNormalizer::htmlToPlainText($input));
    }

    #[DataProvider('invalidSurahNumberProvider')]
    public function test_rejects_out_of_range_surah_number(int $number): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->validator->assertValidSurahNumber($number);
    }

    public static function invalidSurahNumberProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'above max' => [115],
        ];
    }

    public function test_assert_envelope_rejects_http_200_error_wrapper(): void
    {
        $this->expectException(ProviderException::class);
        $this->validator->assertEnvelope(
            ['code' => 404, 'message' => 'Data not found', 'data' => []],
            'equran.id',
            '/surat/1'
        );
    }

    public function test_validate_surah_list_rejects_wrong_count(): void
    {
        $this->expectException(ProviderException::class);
        $this->validator->validateSurahListPayload([], 'equran.id', '/surat');
    }

    public function test_validate_surah_detail_rejects_mismatched_ayah_sequence_and_empty_arabic(): void
    {
        $base = [
            'nomor' => 1,
            'nama' => 'الفاتحة',
            'namaLatin' => 'Al-Fatihah',
            'jumlahAyat' => 2,
            'tempatTurun' => 'Mekah',
            'arti' => 'Pembukaan',
            'deskripsi' => 'Desc',
            'audioFull' => [],
            'suratSebelumnya' => false,
            'suratSelanjutnya' => null,
        ];

        $gapPayload = $base + [
            'ayat' => [
                ['nomorAyat' => 1, 'teksArab' => 'ا', 'teksLatin' => 'a', 'teksIndonesia' => 'a', 'audio' => []],
                ['nomorAyat' => 3, 'teksArab' => 'ب', 'teksLatin' => 'b', 'teksIndonesia' => 'b', 'audio' => []],
            ],
        ];

        try {
            $this->validator->validateSurahDetailPayload($gapPayload, 1, 'equran.id', '/surat/1');
            $this->fail('Urutan ayat lompat seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        $emptyArabicPayload = $base + [
            'ayat' => [
                ['nomorAyat' => 1, 'teksArab' => '   ', 'teksLatin' => 'a', 'teksIndonesia' => 'a', 'audio' => []],
                ['nomorAyat' => 2, 'teksArab' => 'ب', 'teksLatin' => 'b', 'teksIndonesia' => 'b', 'audio' => []],
            ],
        ];

        try {
            $this->validator->validateSurahDetailPayload($emptyArabicPayload, 1, 'equran.id', '/surat/1');
            $this->fail('Teks Arab kosong seharusnya ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }
    }

    public function test_validate_surah_detail_rejects_boolean_true_navigation(): void
    {
        $payload = [
            'nomor' => 1,
            'nama' => 'الفاتحة',
            'namaLatin' => 'Al-Fatihah',
            'jumlahAyat' => 1,
            'tempatTurun' => 'Mekah',
            'arti' => 'Pembukaan',
            'deskripsi' => 'Desc',
            'audioFull' => [],
            'ayat' => [
                ['nomorAyat' => 1, 'teksArab' => 'ا', 'teksLatin' => 'a', 'teksIndonesia' => 'a', 'audio' => []],
            ],
            'suratSebelumnya' => true,
            'suratSelanjutnya' => null,
        ];

        $this->expectException(ProviderException::class);
        $this->validator->validateSurahDetailPayload($payload, 1, 'equran.id', '/surat/1');
    }

    public function test_validate_tafsir_rejects_count_mismatch(): void
    {
        $payload = [
            'nomor' => 1,
            'nama' => 'الفاتحة',
            'namaLatin' => 'Al-Fatihah',
            'jumlahAyat' => 2,
            'tempatTurun' => 'Mekah',
            'arti' => 'Pembukaan',
            'deskripsi' => 'Desc',
            'audioFull' => [],
            'tafsir' => [
                ['ayat' => 1, 'teks' => 'Isi'],
            ],
            'suratSebelumnya' => false,
            'suratSelanjutnya' => null,
        ];

        $this->expectException(ProviderException::class);
        $this->validator->validateTafsirPayload($payload, 1, 'equran.id', '/tafsir/1');
    }

    public function test_navigation_key_may_be_omitted_only_at_boundary_surahs(): void
    {
        $detailBase = [
            'nama' => 'Dummy',
            'namaLatin' => 'Dummy',
            'jumlahAyat' => 1,
            'tempatTurun' => 'Mekah',
            'arti' => 'Dummy',
            'deskripsi' => 'Desc',
            'audioFull' => [],
            'ayat' => [
                ['nomorAyat' => 1, 'teksArab' => 'ا', 'teksLatin' => 'a', 'teksIndonesia' => 'a', 'audio' => []],
            ],
        ];

        $tafsirBase = [
            'nama' => 'Dummy',
            'namaLatin' => 'Dummy',
            'jumlahAyat' => 1,
            'tempatTurun' => 'Mekah',
            'arti' => 'Dummy',
            'deskripsi' => 'Desc',
            'audioFull' => [],
            'tafsir' => [
                ['ayat' => 1, 'teks' => 'Isi'],
            ],
        ];

        $validRef = static fn (int $number): array => [
            'nomor' => $number,
            'nama' => 'Ref',
            'namaLatin' => 'Ref',
            'jumlahAyat' => 1,
        ];

        $this->validator->validateSurahDetailPayload(
            ['nomor' => 114] + $detailBase + ['suratSebelumnya' => $validRef(113)],
            114,
            'equran.id',
            '/surat/114',
        );

        $this->validator->validateSurahDetailPayload(
            ['nomor' => 1] + $detailBase + ['suratSelanjutnya' => $validRef(2)],
            1,
            'equran.id',
            '/surat/1',
        );

        $this->validator->validateTafsirPayload(
            ['nomor' => 114] + $tafsirBase + ['suratSebelumnya' => $validRef(113)],
            114,
            'equran.id',
            '/tafsir/114',
        );

        try {
            $this->validator->validateSurahDetailPayload(
                ['nomor' => 2] + $detailBase + ['suratSebelumnya' => $validRef(1)],
                2,
                'equran.id',
                '/surat/2',
            );
            $this->fail('Surat tengah tanpa suratSelanjutnya seharusnya tetap ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        try {
            $this->validator->validateSurahDetailPayload(
                ['nomor' => 2] + $detailBase + ['suratSelanjutnya' => $validRef(3)],
                2,
                'equran.id',
                '/surat/2',
            );
            $this->fail('Surat tengah tanpa suratSebelumnya seharusnya tetap ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }

        try {
            $this->validator->validateTafsirPayload(
                ['nomor' => 2] + $tafsirBase + ['suratSebelumnya' => $validRef(1)],
                2,
                'equran.id',
                '/tafsir/2',
            );
            $this->fail('Tafsir surat tengah tanpa suratSelanjutnya seharusnya tetap ditolak.');
        } catch (ProviderException $e) {
            $this->assertSame(ProviderException::TYPE_CONTRACT_VIOLATION, $e->errorType);
        }
    }
}