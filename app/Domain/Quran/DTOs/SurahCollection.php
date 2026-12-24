<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class SurahCollection
{
    /**
     * @param  list<SurahSummary>  $surahs
     */
    public function __construct(
        public ProviderSourceMeta $source,
        public array $surahs,
        public int $totalSurahs,
        public int $totalAyahs,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'total_surahs' => $this->totalSurahs,
            'total_ayahs' => $this->totalAyahs,
            'surahs' => array_map(
                static fn (SurahSummary $surah): array => $surah->toArray(),
                $this->surahs
            ),
        ];
    }
}