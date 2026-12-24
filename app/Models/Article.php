<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Article extends Model
{
    protected $fillable = [
        'author_id',
        'content_kind',
        'title',
        'slug',
        'excerpt',
        'body',
        'reading_minutes',
        'featured_image_path',
        'featured_image_alt',
        'youtube_url',
        'youtube_video_id',
        'is_featured',
        'status',
        'review_note',
        'reviewed_by',
        'reviewed_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'reading_minutes' => 'integer',
            'is_featured' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $article): void {
            $article->sources()->detach();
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
        return $this->belongsToMany(Category::class, 'article_category');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag');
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
            ->withPivotValue('content_type', ContentGovernanceService::TYPE_ARTICLE)
            ->withTimestamps();
    }

    public function hasYouTube(): bool
    {
        return filled($this->youtube_video_id) && filled($this->youtube_url);
    }

    public function isVideoOnly(): bool
    {
        return $this->hasYouTube() && trim((string) $this->body) === '';
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('status', ContentGovernanceService::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
