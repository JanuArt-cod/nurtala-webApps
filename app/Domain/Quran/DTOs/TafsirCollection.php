<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class TafsirCollection
{
    /**
     * @param  list<TafsirItem>  $items
     */
    public function __construct(
        public ProviderSourceMeta $source,
        public SurahSummary $surah,
        public array $items,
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
            'items' => array_map(
                static fn (TafsirItem $item): array => $item->toArray(),
                $this->items
            ),
            'previous_surah' => $this->previousSurah?->toArray(),
            'next_surah' => $this->nextSurah?->toArray(),
        ];
    }
}