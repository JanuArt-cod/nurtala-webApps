<?php

declare(strict_types=1);

namespace App\Domain\Worship\Contracts;

use App\Domain\Worship\DTOs\PrayerScheduleCollection;
use App\Domain\Worship\DTOs\RegionCollection;



interface PrayerScheduleProvider
{
    public function listProvinces(): RegionCollection;

    public function listRegencies(string $province): RegionCollection;

    public function getMonthlySchedule(
        string $province,
        string $regency,
        int $month,
        int $year,
    ): PrayerScheduleCollection;
}