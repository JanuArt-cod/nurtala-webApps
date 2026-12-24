<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class StudyEvent extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'description',
        'speaker',
        'organizer',
        'duration_minutes',
        'starts_at',
        'ends_at',
        'timezone',
        'location_text',
        'registration_url',
        'cover_image_path',
        'cover_image_alt',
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
            'duration_minutes' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_featured' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $event): void {
            $event->sources()->detach();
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
        return $this->belongsToMany(Category::class, 'study_event_category');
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
            ->withPivotValue('content_type', ContentGovernanceService::TYPE_STUDY_EVENT)
            ->withTimestamps();
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', ContentGovernanceService::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
