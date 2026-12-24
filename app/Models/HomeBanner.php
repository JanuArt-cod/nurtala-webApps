<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeBanner extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SCHEDULED,
        self::STATUS_PUBLISHED,
        self::STATUS_ARCHIVED,
    ];

    public const CTA_NONE = 'none';
    public const CTA_INTERNAL = 'internal';
    public const CTA_EXTERNAL = 'external';

    public const CTA_TYPES = [
        self::CTA_NONE,
        self::CTA_INTERNAL,
        self::CTA_EXTERNAL,
    ];

    public const FOCAL_POINTS = [
        'center center' => 'Tengah',
        'top center' => 'Atas Tengah',
        'bottom center' => 'Bawah Tengah',
        'center left' => 'Kiri Tengah',
        'center right' => 'Kanan Tengah',
        'top left' => 'Atas Kiri',
        'top right' => 'Atas Kanan',
        'bottom left' => 'Bawah Kiri',
        'bottom right' => 'Bawah Kanan',
    ];

    protected $fillable = [
        'label',
        'title',
        'subtitle',
        'image_mobile_path',
        'image_desktop_path',
        'image_alt',
        'focal_point_mobile',
        'focal_point_desktop',
        'cta_label',
        'cta_type',
        'cta_target',
        'sort_order',
        'status',
        'starts_at',
        'ends_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Hanya banner published atau scheduled yang sudah masuk masa tayang
     * dan memiliki gambar mobile + alt text yang boleh tampil ke publik.
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        $now = now();

        return $query
            ->whereNotNull('image_mobile_path')
            ->where('image_mobile_path', '!=', '')
            ->whereNotNull('image_alt')
            ->where('image_alt', '!=', '')
            ->where(function (Builder $statusQuery) use ($now): void {
                $statusQuery
                    ->where(function (Builder $published) use ($now): void {
                        $published
                            ->where('status', self::STATUS_PUBLISHED)
                            ->where(function (Builder $start) use ($now): void {
                                $start->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
                            })
                            ->where(function (Builder $end) use ($now): void {
                                $end->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                            });
                    })
                    ->orWhere(function (Builder $scheduled) use ($now): void {
                        $scheduled
                            ->where('status', self::STATUS_SCHEDULED)
                            ->whereNotNull('starts_at')
                            ->where('starts_at', '<=', $now)
                            ->where(function (Builder $end) use ($now): void {
                                $end->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                            });
                    });
            });
    }

    /**
     * @return array<string, mixed>
     */
    public function toAuditArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'image_mobile_path' => $this->image_mobile_path,
            'image_desktop_path' => $this->image_desktop_path,
            'image_alt' => $this->image_alt,
            'focal_point_mobile' => $this->focal_point_mobile,
            'focal_point_desktop' => $this->focal_point_desktop,
            'cta_label' => $this->cta_label,
            'cta_type' => $this->cta_type,
            'cta_target' => $this->cta_target,
            'sort_order' => $this->sort_order,
            'status' => $this->status,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
        ];
    }
}
