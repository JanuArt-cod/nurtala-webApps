<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class SurahDetail
{
    /**
     * @param  list<QuranVerse>  $verses
     */
    public function __construct(
        public ProviderSourceMeta $source,
        public SurahSummary $surah,
        public array $verses,
        public ?SurahRef $previousSurah,
        public ?SurahRef $nextSurah,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'surah' => $this->surah->toArray(),
            'verses' => array_map(
                static fn (QuranVerse $verse): array => $verse->toArray(),
                $this->verses
            ),
            'previous_surah' => $this->previousSurah?->toArray(),
            'next_surah' => $this->nextSurah?->toArray(),
        ];
    }
}