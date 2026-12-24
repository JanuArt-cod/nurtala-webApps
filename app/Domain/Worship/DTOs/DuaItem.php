<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

final readonly class DuaItem
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public int $id,
        public string $group,
        public string $title,
        public string $arabicText,
        public ?string $transliteration,
        public ?string $translationId,
        public ?string $about,
        public array $tags,
    ) {}

    /**
     * @return array<string, int|string|list<string>|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'group' => $this->group,
            'title' => $this->title,
            'arabic_text' => $this->arabicText,
            'transliteration' => $this->transliteration,
            'translation_id' => $this->translationId,
            'about' => $this->about,
            'tags' => $this->tags,
        ];
    }
}