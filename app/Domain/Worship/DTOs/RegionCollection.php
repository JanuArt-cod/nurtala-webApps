<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

use App\Domain\Shared\DTOs\ProviderSourceMeta;

final readonly class RegionCollection
{
    /**
     * @param  list<string>  $items
     */
    public function __construct(
        public ProviderSourceMeta $source,
        public string $level,
        public ?string $parentProvince,
        public array $items,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'level' => $this->level,
            'parent_province' => $this->parentProvince,
            'total' => count($this->items),
            'items' => $this->items,
        ];
    }
}