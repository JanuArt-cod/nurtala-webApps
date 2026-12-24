<?php

declare(strict_types=1);

namespace App\Domain\Worship\Contracts;

use App\Domain\Worship\DTOs\DuaCollection;
use App\Domain\Worship\DTOs\DuaDetail;

interface DuaProvider
{
    public function listDuas(): DuaCollection;

    public function getDua(int $id): ?DuaDetail;
}