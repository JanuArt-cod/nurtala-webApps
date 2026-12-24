<?php

declare(strict_types=1);

namespace App\Domain\Quran\Support;

use InvalidArgumentException;

final class SurahSlugger
{
    public static function fromLatinName(string $latinName): string
    {
        $normalized = strtolower($latinName);
        $normalized = preg_replace('/[\'\x{2018}\x{2019}\x{02BC}\x{02BE}\x{02BF}`]+/u', '', $normalized) ?? '';
        $slug = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? '';
        $slug = trim($slug, '-');

        if ($slug === '') {
            throw new InvalidArgumentException('Nama Latin surat tidak dapat diubah menjadi slug yang valid.');
        }

        return $slug;
    }
}