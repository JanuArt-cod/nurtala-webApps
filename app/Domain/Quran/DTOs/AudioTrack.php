<?php

declare(strict_types=1);

namespace App\Domain\Quran\DTOs;

final readonly class AudioTrack
{
    public function __construct(
        public string $reciterId,
        public ?string $reciterSlug,
        public ?string $reciterLabel,
        public bool $labelVerified,
        public string $url,
    ) {}

    /**
     * @return array<string, bool|string|null>
     */
    public function toArray(): array
    {
        return [
            'reciter_id' => $this->reciterId,
            'reciter_slug' => $this->reciterSlug,
            'reciter_label' => $this->reciterLabel,
            'label_verified' => $this->labelVerified,
            'url' => $this->url,
        ];
    }
}