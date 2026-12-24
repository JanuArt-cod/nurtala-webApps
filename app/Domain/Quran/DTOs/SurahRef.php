<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class SurahRef
{
    public function __construct(
        public int $number,
        public string $slug,
        public string $arabicName,
        public string $latinName,
        public int $ayahCount,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'slug' => $this->slug,
            'arabic_name' => $this->arabicName,
            'latin_name' => $this->latinName,
            'ayah_count' => $this->ayahCount,
        ];
    }
}