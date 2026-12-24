<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Hadith extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'arabic_text',
        'translation',
        'transliteration',
        'narrator',
        'collection_name',
        'reference_number',
        'grading',
        'verification_status',
        'editor_note',
        'is_featured',
        'status',
        'author_id',
        'reviewed_by',
        'reviewed_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $hadith): void {
            $hadith->sources()->detach();
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'hadith_category');
    }

    public function sources(): BelongsToMany
    {
        return $this->belongsToMany(
            SourceReference::class,
            'content_source',
            'content_id',
            'source_reference_id'
        )
            ->withPivot(['content_type', 'relationship_note'])
            ->withPivotValue('content_type', ContentGovernanceService::TYPE_HADITH)
            ->withTimestamps();
    }

    /**
     * Hadis hanya boleh tampil ke publik bila sudah published, reviewed,
     * dan terhubung minimal ke satu sumber referensi yang sudah reviewed.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', ContentGovernanceService::STATUS_PUBLISHED)
            ->where('verification_status', ContentGovernanceService::VERIFICATION_REVIEWED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereHas('sources', function (Builder $sourceQuery): void {
                $sourceQuery->where(
                    'source_references.verification_status',
                    ContentGovernanceService::VERIFICATION_REVIEWED
                );
            });
    }
}
