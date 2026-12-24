<?php

declare(strict_types=1);

namespace App\Domain\Quran\Validators;

use App\Domain\Quran\Support\SurahSlugger;
use App\Domain\Shared\Exceptions\ProviderException;
use InvalidArgumentException;

final class QuranDataValidator
{
    public const TOTAL_SURAHS = 114;

    public function assertValidSurahNumber(int $surahNumber): void
    {
        if ($surahNumber < 1 || $surahNumber > self::TOTAL_SURAHS) {
            throw new InvalidArgumentException('Nomor surat harus berupa integer 1 sampai 114.');
        }
    }

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public function assertEnvelope(array $payload, string $provider, string $endpointPath): array
    {
        if (
            ! array_key_exists('code', $payload)
            || ! array_key_exists('message', $payload)
            || ! array_key_exists('data', $payload)
        ) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'missing_envelope_keys');
        }

        if (! is_int($payload['code']) || $payload['code'] !== 200) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'wrapper_code_not_200');
        }

        if (! is_string($payload['message'])) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'wrapper_message_not_string');
        }

        if (! is_array($payload['data'])) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'wrapper_data_not_array');
        }

        return $payload['data'];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function validateSurahListPayload(array $data, string $provider, string $endpointPath): void
    {
        if (! array_is_list($data)) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'surah_list_not_list');
        }

        if (count($data) !== self::TOTAL_SURAHS) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'surah_count_mismatch');
        }

        $seenSlugs = [];
        foreach ($data as $index => $item) {
            if (! is_array($item)) {
                throw ProviderException::contractViolation($provider, $endpointPath, "surah_item_{$index}_not_array");
            }

            $this->validateSurahMetadataFields($item, $provider, $endpointPath, "surah_{$index}");

            $expectedNumber = $index + 1;
            if ($item['nomor'] !== $expectedNumber) {
                throw ProviderException::contractViolation($provider, $endpointPath, "surah_sequence_mismatch_at_{$expectedNumber}");
            }

            try {
                $slug = SurahSlugger::fromLatinName($item['namaLatin']);
            } catch (InvalidArgumentException) {
                throw ProviderException::contractViolation($provider, $endpointPath, "surah_slug_invalid_{$expectedNumber}");
            }

            if (isset($seenSlugs[$slug])) {
                throw ProviderException::contractViolation($provider, $endpointPath, "surah_slug_collision_{$slug}");
            }

            $seenSlugs[$slug] = true;
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function validateSurahDetailPayload(
        array $data,
        int $expectedSurahNumber,
        string $provider,
        string $endpointPath,
    ): void {
        $this->validateSurahMetadataFields($data, $provider, $endpointPath, 'surah');

        if ($data['nomor'] !== $expectedSurahNumber) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'surah_number_mismatch');
        }

        if (! array_key_exists('ayat', $data) || ! is_array($data['ayat']) || ! array_is_list($data['ayat'])) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'ayat_not_list');
        }

        $expectedAyahCount = $data['jumlahAyat'];
        if (count($data['ayat']) !== $expectedAyahCount) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'ayah_count_mismatch');
        }

        foreach ($data['ayat'] as $index => $verse) {
            $expectedAyahNumber = $index + 1;

            if (! is_array($verse)) {
                throw ProviderException::contractViolation($provider, $endpointPath, "ayah_{$expectedAyahNumber}_not_array");
            }

            if (! array_key_exists('nomorAyat', $verse) || ! is_int($verse['nomorAyat']) || $verse['nomorAyat'] !== $expectedAyahNumber) {
                throw ProviderException::contractViolation($provider, $endpointPath, "ayah_sequence_mismatch_at_{$expectedAyahNumber}");
            }

            if (! array_key_exists('teksArab', $verse) || ! is_string($verse['teksArab']) || trim($verse['teksArab']) === '') {
                throw ProviderException::contractViolation($provider, $endpointPath, "ayah_arabic_empty_at_{$expectedAyahNumber}");
            }

            if (array_key_exists('teksLatin', $verse) && $verse['teksLatin'] !== null && ! is_string($verse['teksLatin'])) {
                throw ProviderException::contractViolation($provider, $endpointPath, "ayah_latin_invalid_type_at_{$expectedAyahNumber}");
            }

            if (array_key_exists('teksIndonesia', $verse) && $verse['teksIndonesia'] !== null && ! is_string($verse['teksIndonesia'])) {
                throw ProviderException::contractViolation($provider, $endpointPath, "ayah_translation_invalid_type_at_{$expectedAyahNumber}");
            }

            if (! array_key_exists('audio', $verse) || ! is_array($verse['audio'])) {
                throw ProviderException::contractViolation($provider, $endpointPath, "ayah_audio_not_array_at_{$expectedAyahNumber}");
            }
        }

        $this->validateSurahRefField($data, 'suratSebelumnya', $provider, $endpointPath, required: $expectedSurahNumber > 1);
        $this->validateSurahRefField($data, 'suratSelanjutnya', $provider, $endpointPath, required: $expectedSurahNumber < self::TOTAL_SURAHS);
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function validateTafsirPayload(
        array $data,
        int $expectedSurahNumber,
        string $provider,
        string $endpointPath,
    ): void {
        $this->validateSurahMetadataFields($data, $provider, $endpointPath, 'tafsir_surah');

        if ($data['nomor'] !== $expectedSurahNumber) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'tafsir_surah_number_mismatch');
        }

        if (! array_key_exists('tafsir', $data) || ! is_array($data['tafsir']) || ! array_is_list($data['tafsir'])) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'tafsir_not_list');
        }

        $expectedAyahCount = $data['jumlahAyat'];
        if (count($data['tafsir']) !== $expectedAyahCount) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'tafsir_count_mismatch');
        }

        foreach ($data['tafsir'] as $index => $item) {
            $expectedAyahNumber = $index + 1;

            if (! is_array($item)) {
                throw ProviderException::contractViolation($provider, $endpointPath, "tafsir_{$expectedAyahNumber}_not_array");
            }

            if (! array_key_exists('ayat', $item) || ! is_int($item['ayat']) || $item['ayat'] !== $expectedAyahNumber) {
                throw ProviderException::contractViolation($provider, $endpointPath, "tafsir_sequence_mismatch_at_{$expectedAyahNumber}");
            }

            if (! array_key_exists('teks', $item) || ! is_string($item['teks']) || trim($item['teks']) === '') {
                throw ProviderException::contractViolation($provider, $endpointPath, "tafsir_text_empty_at_{$expectedAyahNumber}");
            }
        }

        $this->validateSurahRefField($data, 'suratSebelumnya', $provider, $endpointPath, required: $expectedSurahNumber > 1);
        $this->validateSurahRefField($data, 'suratSelanjutnya', $provider, $endpointPath, required: $expectedSurahNumber < self::TOTAL_SURAHS);
    }

    /**
     * @param  array<array-key, mixed>  $item
     */
    private function validateSurahMetadataFields(
        array $item,
        string $provider,
        string $endpointPath,
        string $prefix,
    ): void {
        if (! array_key_exists('nomor', $item) || ! is_int($item['nomor']) || $item['nomor'] < 1 || $item['nomor'] > self::TOTAL_SURAHS) {
            throw ProviderException::contractViolation($provider, $endpointPath, "{$prefix}_nomor_invalid");
        }

        foreach (['nama', 'namaLatin', 'tempatTurun', 'arti'] as $field) {
            if (! array_key_exists($field, $item) || ! is_string($item[$field]) || trim($item[$field]) === '') {
                throw ProviderException::contractViolation($provider, $endpointPath, "{$prefix}_{$field}_invalid");
            }
        }

        if (! array_key_exists('jumlahAyat', $item) || ! is_int($item['jumlahAyat']) || $item['jumlahAyat'] <= 0) {
            throw ProviderException::contractViolation($provider, $endpointPath, "{$prefix}_jumlah_ayat_invalid");
        }

        if (! array_key_exists('deskripsi', $item) || ! is_string($item['deskripsi'])) {
            throw ProviderException::contractViolation($provider, $endpointPath, "{$prefix}_deskripsi_invalid");
        }

        if (! array_key_exists('audioFull', $item) || ! is_array($item['audioFull'])) {
            throw ProviderException::contractViolation($provider, $endpointPath, "{$prefix}_audio_full_invalid");
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    private function validateSurahRefField(
        array $data,
        string $field,
        string $provider,
        string $endpointPath,
        bool $required = true,
    ): void {
        if (! array_key_exists($field, $data)) {
            if (! $required) {
                return;
            }

            throw ProviderException::contractViolation($provider, $endpointPath, "missing_{$field}");
        }

        $value = $data[$field];
        if ($value === null || $value === false) {
            return;
        }

        if (! is_array($value)) {
            throw ProviderException::contractViolation($provider, $endpointPath, "{$field}_invalid_type");
        }

        if (! array_key_exists('nomor', $value) || ! is_int($value['nomor']) || $value['nomor'] < 1 || $value['nomor'] > self::TOTAL_SURAHS) {
            throw ProviderException::contractViolation($provider, $endpointPath, "{$field}_nomor_invalid");
        }

        foreach (['nama', 'namaLatin'] as $subField) {
            if (! array_key_exists($subField, $value) || ! is_string($value[$subField]) || trim($value[$subField]) === '') {
                throw ProviderException::contractViolation($provider, $endpointPath, "{$field}_{$subField}_invalid");
            }
        }

        if (! array_key_exists('jumlahAyat', $value) || ! is_int($value['jumlahAyat']) || $value['jumlahAyat'] <= 0) {
            throw ProviderException::contractViolation($provider, $endpointPath, "{$field}_jumlah_ayat_invalid");
        }
    }
}