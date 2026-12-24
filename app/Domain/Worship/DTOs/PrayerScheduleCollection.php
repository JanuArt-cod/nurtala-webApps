<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

use App\Domain\Shared\DTOs\ProviderSourceMeta;

final readonly class PrayerScheduleCollection
{
    /**
     * @param  list<PrayerScheduleDay>  $days
     */
    public function __construct(
        public ProviderSourceMeta $source,
        public string $province,
        public string $regency,
        public int $month,
        public string $monthName,
        public int $year,
        public array $days,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'province' => $this->province,
            'regency' => $this->regency,
            'month' => $this->month,
            'month_name' => $this->monthName,
            'year' => $this->year,
            'days' => array_map(
                static fn (PrayerScheduleDay $day): array => $day->toArray(),
                $this->days,
            ),
        ];
    }
}