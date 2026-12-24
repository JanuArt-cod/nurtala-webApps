<?php

declare(strict_types=1);

namespace App\Domain\Worship\Validators;

use App\Domain\Shared\Exceptions\ProviderException;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class WorshipDataValidator
{
    /** @var list<string> */
    private const TIME_KEYS = [
        'imsak',
        'subuh',
        'terbit',
        'dhuha',
        'dzuhur',
        'ashar',
        'maghrib',
        'isya',
    ];

    public function assertNonEmptyParam(string $value, string $paramName): string
    {
        $trimmed = trim($value);
        if (
            $trimmed === ''
            || mb_strlen($trimmed, 'UTF-8') > 120
            || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1
        ) {
            throw new InvalidArgumentException("Parameter {$paramName} tidak valid.");
        }

        return $trimmed;
    }

    public function assertValidMonth(int $month): void
    {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException('Bulan jadwal salat harus berada pada rentang 1–12.');
        }
    }

    public function assertValidYear(int $year): void
    {
        if ($year < 1970 || $year > 2100) {
            throw new InvalidArgumentException('Tahun jadwal salat harus berada pada rentang 1970–2100.');
        }
    }

    public function assertValidDuaId(int $id): void
    {
        if ($id <= 0) {
            throw new InvalidArgumentException('ID doa harus berupa bilangan bulat positif.');
        }
    }

    /**
     * Validasi wrapper v2 ({code, message, data}) untuk Shalat v2 & Imsakiyah v2.
     *
     * @param  array<array-key, mixed>  $payload
     */
    public function assertV2Envelope(array $payload, string $provider, string $endpointPath): mixed
    {
        if (($payload['code'] ?? null) !== 200 || ! array_key_exists('data', $payload)) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'wrapper v2 tidak memiliki code=200 atau key data.'
            );
        }

        return $payload['data'];
    }

    /**
     * Validasi wrapper khusus /api/doa ({status, total, data}).
     *
     * @param  array<array-key, mixed>  $payload
     * @return array{total: int, data: list<mixed>}
     */
    public function assertDuaEnvelope(array $payload, string $provider, string $endpointPath): array
    {
        $status = $payload['status'] ?? null;
        $total = $payload['total'] ?? null;
        $data = $payload['data'] ?? null;

        if (
            $status !== 'success'
            || ! is_int($total)
            || $total < 0
            || ! is_array($data)
            || ! array_is_list($data)
        ) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'wrapper doa tidak sesuai kontrak status/total/data.'
            );
        }

        if (count($data) !== $total) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'jumlah item doa tidak cocok dengan field total.'
            );
        }

        return [
            'total' => $total,
            'data' => $data,
        ];
    }

    /**
     * Validasi wrapper khusus /api/doa/{id} ({status, data}) tanpa kewajiban key total.
     *
     * @param  array<array-key, mixed>  $payload
     * @return array<array-key, mixed>
     */
    public function assertDuaDetailEnvelope(array $payload, string $provider, string $endpointPath): array
    {
        $status = $payload['status'] ?? null;
        $data = $payload['data'] ?? null;

        if ($status !== 'success' || ! is_array($data) || array_is_list($data)) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'wrapper detail doa tidak sesuai kontrak status/data objek.'
            );
        }

        return $data;
    }

    /**
     * @param  list<mixed>  $items
     */
    public function validateDuaListPayload(array $items, string $provider, string $endpointPath): void
    {
        if ($items === []) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'daftar doa tidak boleh kosong.'
            );
        }

        $seenIds = [];

        foreach ($items as $index => $item) {
            $id = $this->assertDuaItem($item, "doa indeks {$index}", $provider, $endpointPath);

            if (isset($seenIds[$id])) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "id doa indeks {$index} tidak valid atau duplikat."
                );
            }

            $seenIds[$id] = true;
        }
    }

    /**
     * @param  array<array-key, mixed>  $item
     */
    public function validateDuaDetailPayload(
        array $item,
        int $expectedId,
        string $provider,
        string $endpointPath,
    ): void {
        $id = $this->assertDuaItem($item, 'detail doa', $provider, $endpointPath);

        if ($id !== $expectedId) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                "id detail doa ({$id}) tidak cocok dengan id permintaan ({$expectedId})."
            );
        }
    }

    public function validateRegionsPayload(mixed $data, string $provider, string $endpointPath): void
    {
        if (! is_array($data) || ! array_is_list($data) || $data === []) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'daftar wilayah harus berupa list tidak kosong.'
            );
        }

        foreach ($data as $index => $item) {
            if (! is_string($item) || trim($item) === '') {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "nama wilayah indeks {$index} tidak valid."
                );
            }
        }
    }

    public function validatePrayerSchedulePayload(
        mixed $data,
        int $expectedMonth,
        int $expectedYear,
        string $provider,
        string $endpointPath,
    ): void {
        if (! is_array($data)) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'data jadwal salat bukan objek.');
        }

        foreach (['provinsi', 'kabkota', 'bulan_nama'] as $key) {
            if (! is_string($data[$key] ?? null) || trim($data[$key]) === '') {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "metadata {$key} jadwal salat tidak valid."
                );
            }
        }

        if (($data['bulan'] ?? null) !== $expectedMonth || ($data['tahun'] ?? null) !== $expectedYear) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'bulan/tahun pada respons jadwal salat tidak cocok dengan permintaan.'
            );
        }

        $days = $data['jadwal'] ?? null;
        if (! is_array($days) || ! array_is_list($days)) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'field jadwal bukan list array.');
        }

        $expectedDays = (int) (new DateTimeImmutable(
            sprintf('%04d-%02d-01', $expectedYear, $expectedMonth),
            new DateTimeZone('UTC')
        ))->format('t');

        if (count($days) !== $expectedDays) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                "jumlah hari jadwal salat tidak sesuai kalender ({$expectedDays} hari)."
            );
        }

        foreach ($days as $index => $row) {
            if (! is_array($row)) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "baris jadwal indeks {$index} bukan objek."
                );
            }

            $expectedDay = $index + 1;
            $expectedDate = sprintf('%04d-%02d-%02d', $expectedYear, $expectedMonth, $expectedDay);

            if (($row['tanggal'] ?? null) !== $expectedDay) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "urutan tanggal jadwal salat tidak sesuai pada indeks {$index}."
                );
            }

            if (($row['tanggal_lengkap'] ?? null) !== $expectedDate) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "tanggal_lengkap jadwal salat tidak cocok pada hari ke-{$expectedDay}."
                );
            }

            $this->assertDayRowCommons($row, "jadwal salat hari ke-{$expectedDay}", $provider, $endpointPath);
        }
    }

    public function validateImsakiyahPayload(mixed $data, string $provider, string $endpointPath): void
    {
        if (! is_array($data)) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'data imsakiyah bukan objek.');
        }

        foreach (['provinsi', 'kabkota', 'status'] as $key) {
            if (! is_string($data[$key] ?? null) || trim($data[$key]) === '') {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "metadata {$key} imsakiyah tidak valid."
                );
            }
        }

        if (! is_string($data['hijriah'] ?? null) || preg_match('/^\d{4}$/', $data['hijriah']) !== 1) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'field hijriah imsakiyah harus string tahun 4 digit.'
            );
        }

        if (! is_string($data['masehi'] ?? null) || preg_match('/^\d{4}$/', $data['masehi']) !== 1) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'field masehi imsakiyah harus string tahun 4 digit.'
            );
        }

        if (! is_bool($data['perkiraan'] ?? null)) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'field perkiraan imsakiyah harus bertipe boolean.'
            );
        }

        if (! array_key_exists('keterangan', $data) || ($data['keterangan'] !== null && ! is_string($data['keterangan']))) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'field keterangan imsakiyah harus string atau null.'
            );
        }

        $startDate = $data['mulai'] ?? null;
        $endDate = $data['selesai'] ?? null;
        if (
            ! is_string($startDate)
            || ! $this->isValidIsoDate($startDate)
            || ! is_string($endDate)
            || ! $this->isValidIsoDate($endDate)
        ) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'tanggal mulai/selesai imsakiyah tidak valid.'
            );
        }

        $days = $data['imsakiyah'] ?? null;
        if (! is_array($days) || ! array_is_list($days)) {
            throw ProviderException::contractViolation($provider, $endpointPath, 'field imsakiyah bukan list array.');
        }

        $dayCount = count($days);
        if ($dayCount !== 29 && $dayCount !== 30) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'jumlah hari imsakiyah harus 29 atau 30 hari.'
            );
        }

        $previousDate = null;

        foreach ($days as $index => $row) {
            if (! is_array($row)) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "baris imsakiyah indeks {$index} bukan objek."
                );
            }

            $expectedDay = $index + 1;
            if (($row['tanggal'] ?? null) !== $expectedDay) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "urutan tanggal Ramadhan tidak sesuai pada indeks {$index}."
                );
            }

            $gregorianDate = $row['tanggal_masehi'] ?? null;
            if (! is_string($gregorianDate) || ! $this->isValidIsoDate($gregorianDate)) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "tanggal_masehi imsakiyah tidak valid pada hari ke-{$expectedDay}."
                );
            }

            if ($previousDate !== null) {
                $expectedNext = $previousDate->modify('+1 day')->format('Y-m-d');
                if ($gregorianDate !== $expectedNext) {
                    throw ProviderException::contractViolation(
                        $provider,
                        $endpointPath,
                        "tanggal_masehi imsakiyah tidak berurutan pada hari ke-{$expectedDay}."
                    );
                }
            }

            $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $gregorianDate, new DateTimeZone('UTC'));
            if ($parsedDate === false) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "gagal membaca tanggal_masehi imsakiyah pada hari ke-{$expectedDay}."
                );
            }
            $previousDate = $parsedDate;

            $this->assertDayRowCommons($row, "imsakiyah hari ke-{$expectedDay}", $provider, $endpointPath);
        }

        /** @var array<string, mixed> $first */
        $first = $days[0];
        /** @var array<string, mixed> $last */
        $last = $days[$dayCount - 1];

        if ($first['tanggal_masehi'] !== $startDate || $last['tanggal_masehi'] !== $endDate) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                'rentang tanggal mulai/selesai tidak cocok dengan daftar hari imsakiyah.'
            );
        }
    }

    private function assertDuaItem(
        mixed $item,
        string $contextLabel,
        string $provider,
        string $endpointPath,
    ): int {
        if (! is_array($item)) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                "item {$contextLabel} bukan objek."
            );
        }

        $id = $item['id'] ?? null;
        if (! is_int($id) || $id <= 0) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                "id {$contextLabel} tidak valid."
            );
        }

        foreach (['grup', 'nama', 'ar'] as $requiredKey) {
            $val = $item[$requiredKey] ?? null;
            if (! is_string($val) || trim($val) === '') {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "field {$requiredKey} pada doa id={$id} kosong atau bukan string."
                );
            }
        }

        // tr, idn, dan tentang terbukti boleh kosong pada live fixture (mis. id=42 & id=144).
        foreach (['tr', 'idn', 'tentang'] as $optionalKey) {
            if (! array_key_exists($optionalKey, $item)) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "key {$optionalKey} hilang pada doa id={$id}."
                );
            }

            $val = $item[$optionalKey];
            if ($val !== null && ! is_string($val)) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "field {$optionalKey} pada doa id={$id} harus string atau null."
                );
            }
        }

        $tags = $item['tag'] ?? null;
        if (! is_array($tags) || ! array_is_list($tags)) {
            throw ProviderException::contractViolation(
                $provider,
                $endpointPath,
                "field tag pada doa id={$id} bukan list array."
            );
        }

        foreach ($tags as $tag) {
            if (! is_string($tag)) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "elemen tag pada doa id={$id} bukan string."
                );
            }
        }

        return $id;
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    private function assertDayRowCommons(
        array $row,
        string $contextLabel,
        string $provider,
        string $endpointPath,
    ): void {
        if (! is_string($row['hari'] ?? null) || trim($row['hari']) === '') {
            throw ProviderException::contractViolation($provider, $endpointPath, "field hari {$contextLabel} tidak valid.");
        }

        foreach (self::TIME_KEYS as $timeKey) {
            $value = $row[$timeKey] ?? null;
            if (! is_string($value) || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
                throw ProviderException::contractViolation(
                    $provider,
                    $endpointPath,
                    "format waktu {$timeKey} pada {$contextLabel} bukan HH:MM."
                );
            }
        }
    }

    private function isValidIsoDate(string $value): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches) !== 1) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1]);
    }
}