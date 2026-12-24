<?php

declare(strict_types=1);

namespace App\Domain\Quran\Contracts;

use App\Domain\Quran\DTOs\SurahCollection;
use App\Domain\Quran\DTOs\SurahDetail;
use App\Domain\Quran\DTOs\TafsirCollection;



interface QuranProvider
{
    public function listSurahs(): SurahCollection;

    public function getSurah(int $surahNumber): SurahDetail;

    public function getTafsir(int $surahNumber): ?TafsirCollection;
}