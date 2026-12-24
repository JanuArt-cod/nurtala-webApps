<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class TafsirItem
{
    public function __construct(
        public int $surahNumber,
        public int $ayahNumber,
        public string $text,
    ) {}

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'surah_number' => $this->surahNumber,
            'ayah_number' => $this->ayahNumber,
            'text' => $this->text,
        ];
    }
}