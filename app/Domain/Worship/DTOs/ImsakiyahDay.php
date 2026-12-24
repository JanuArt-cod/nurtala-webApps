<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

final readonly class ImsakiyahDay
{
    public function __construct(
        public int $ramadanDay,
        public string $gregorianDate,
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
            'ramadan_day' => $this->ramadanDay,
            'gregorian_date' => $this->gregorianDate,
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