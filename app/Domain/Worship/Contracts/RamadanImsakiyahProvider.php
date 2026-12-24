<?php

declare(strict_types=1);

namespace App\Domain\Worship\Contracts;

use App\Domain\Worship\DTOs\ImsakiyahSchedule;
use App\Domain\Worship\DTOs\RegionCollection;

interface RamadanImsakiyahProvider
{
    public function listProvinces(): RegionCollection;

    public function listRegencies(string $province): RegionCollection;

    public function getImsakiyah(string $province, string $regency): ImsakiyahSchedule;
}