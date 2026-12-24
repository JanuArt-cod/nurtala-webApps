<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

use App\Domain\Shared\DTOs\ProviderSourceMeta;

final readonly class DuaDetail
{
    public function __construct(
        public ProviderSourceMeta $source,
        public DuaItem $item,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'item' => $this->item->toArray(),
        ];
    }
}