<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SourceReference extends Model
{
    protected $fillable = [
        'title',
        'publisher',
        'author',
        'source_type',
        'url',
        'identifier',
        'accessed_at',
        'license_note',
        'attribution_text',
        'verification_status',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'accessed_at' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeReviewed(Builder $query): Builder
    {
        return $query->where('verification_status', ContentGovernanceService::VERIFICATION_REVIEWED);
    }
}
