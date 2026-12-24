<?php

declare(strict_types=1);

namespace App\Domain\Worship\DTOs;

use App\Domain\Shared\DTOs\ProviderSourceMeta;

final readonly class ImsakiyahSchedule
{
    /**
     * @param  list<ImsakiyahDay>  $days
     */
    public function __construct(
        public ProviderSourceMeta $source,
        public string $province,
        public string $regency,
        public string $hijriYear,
        public string $gregorianYear,
        public string $status,
        public bool $isEstimate,
        public string $note,
        public string $startDate,
        public string $endDate,
        public array $days,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'province' => $this->province,
            'regency' => $this->regency,
            'hijri_year' => $this->hijriYear,
            'gregorian_year' => $this->gregorianYear,
            'status' => $this->status,
            'is_estimate' => $this->isEstimate,
            'note' => $this->note,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'days' => array_map(
                static fn (ImsakiyahDay $day): array => $day->toArray(),
                $this->days,
            ),
        ];
    }
}