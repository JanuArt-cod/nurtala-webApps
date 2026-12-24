<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

final readonly class PrayerScheduleDay
{
    public function __construct(
        public int $day,
        public string $date,
        public string $dayName,
        public string $imsak,
        public string $subuh,
        public string $terbit,
        public string $dhuha,
        public string $dzuhur,
        public string $ashar,
        public string $maghrib,
        public string $isya,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'day' => $this->day,
            'date' => $this->date,
            'day_name' => $this->dayName,
            'imsak' => $this->imsak,
            'subuh' => $this->subuh,
            'terbit' => $this->terbit,
            'dhuha' => $this->dhuha,
            'dzuhur' => $this->dzuhur,
            'ashar' => $this->ashar,
            'maghrib' => $this->maghrib,
            'isya' => $this->isya,
        ];
    }
}