<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class SurahSummary
{
    /**
     * @param  array<string, AudioTrack>  $audioFull
     */
    public function __construct(
        public int $number,
        public string $slug,
        public string $arabicName,
        public string $latinName,
        public int $ayahCount,
        public string $revelationPlace,
        public string $meaningId,
        public string $descriptionPlain,
        public array $audioFull,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'slug' => $this->slug,
            'arabic_name' => $this->arabicName,
            'latin_name' => $this->latinName,
            'ayah_count' => $this->ayahCount,
            'revelation_place' => $this->revelationPlace,
            'meaning_id' => $this->meaningId,
            'description_plain' => $this->descriptionPlain,
            'audio_full' => array_map(
                static fn (AudioTrack $track): array => $track->toArray(),
                $this->audioFull
            ),
        ];
    }
}