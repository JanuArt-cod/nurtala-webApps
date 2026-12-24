<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

use App\Domain\Shared\DTOs\ProviderSourceMeta;

final readonly class DuaCollection
{
    /**
     * @param  list<string>  $groups
     * @param  list<DuaItem>  $items
     */
    public function __construct(
        public ProviderSourceMeta $source,
        public int $total,
        public array $groups,
        public array $items,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'total' => $this->total,
            'groups' => $this->groups,
            'items' => array_map(
                static fn (DuaItem $item): array => $item->toArray(),
                $this->items,
            ),
        ];
    }
}