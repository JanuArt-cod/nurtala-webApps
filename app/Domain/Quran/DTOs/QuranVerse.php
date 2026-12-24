<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class QuranVerse
{
    /**
     * @param  array<string, AudioTrack>  $audio
     */
    public function __construct(
        public int $surahNumber,
        public int $ayahNumber,
        public string $arabicText,
        public ?string $transliteration,
        public ?string $translationId,
        public array $audio,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'surah_number' => $this->surahNumber,
            'ayah_number' => $this->ayahNumber,
            'arabic_text' => $this->arabicText,
            'transliteration' => $this->transliteration,
            'translation_id' => $this->translationId,
            'audio' => array_map(
                static fn (AudioTrack $track): array => $track->toArray(),
                $this->audio
            ),
        ];
    }
}