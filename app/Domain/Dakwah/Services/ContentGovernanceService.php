<?php

declare(strict_types=1);

namespace App\Domain\Dakwah\Services;

use App\Domain\Admin\AuditLogger;
use App\Models\Hadith;
use App\Models\SourceReference;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ContentGovernanceService
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED = 'archived';

    public const VERIFICATION_UNREVIEWED = 'unreviewed';
    public const VERIFICATION_REVIEWED = 'reviewed';
    public const VERIFICATION_NEEDS_CORRECTION = 'needs_correction';

    public const TYPE_ARTICLE = 'article';
    public const TYPE_HADITH = 'hadith';
    public const TYPE_STUDY_EVENT = 'study_event';

    /** @var array<int, string> */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_ARCHIVED,
    ];

    /** @var array<int, string> */
    public const VERIFICATION_STATUSES = [
        self::VERIFICATION_UNREVIEWED,
        self::VERIFICATION_REVIEWED,
        self::VERIFICATION_NEEDS_CORRECTION,
    ];

    /** @var array<int, string> */
    public const ARTICLE_KINDS = [
        'artikel',
        'edukasi',
        'sirah',
    ];

    /** @var array<int, string> */
    public const SOURCE_TYPES = [
        'book',
        'official_website',
        'journal',
        'api',
        'audio',
        'other',
    ];

    /** @var array<int, string> */
    private const ALLOWED_HTML_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u',
        'ul', 'ol', 'li', 'h2', 'h3', 'h4',
        'blockquote', 'a', 'hr',
    ];

    /** @var array<int, string> */
    private const DROP_CONTENT_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'noscript', 'svg', 'math', 'form', 'textarea', 'select', 'option',
    ];

    /** @var array<int, string> */
    private const ALLOWED_MEDIA_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function generateUniqueSlug(string $modelClass, string $sourceText, ?int $ignoreId = null): string
    {
        $base = Str::slug($sourceText, '-');
        if ($base === '') {
            $base = 'konten';
        }
        $base = substr($base, 0, 180);
        $base = rtrim($base, '-') ?: 'konten';

        $candidate = $base;
        $counter = 2;

        while ($this->slugExists($modelClass, $candidate, $ignoreId)) {
            $suffix = '-' . $counter;
            $candidate = substr($base, 0, 210 - strlen($suffix)) . $suffix;
            $counter++;
        }

        return $candidate;
    }

    public function isSafeExternalUrl(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F\\\\]/', $trimmed) === 1) {
            return false;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        return filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
    }

    public function isSafeInternalPath(?string $path): bool
    {
        if ($path === null) {
            return false;
        }

        $trimmed = trim($path);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return false;
        }

        return preg_match('/[\x00-\x1F\x7F\\\\]/', $trimmed) !== 1;
    }

    /**
     * Validasi path media raster relatif di storage publik (menolak SVG & traversal).
     */
    public function assertSafePublicMediaPath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return null;
        }

        if (
            str_starts_with($trimmed, '/')
            || str_contains($trimmed, '..')
            || str_contains($trimmed, '\\')
            || str_contains($trimmed, '://')
            || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1
        ) {
            return null;
        }

        $extension = strtolower(pathinfo($trimmed, PATHINFO_EXTENSION));
        if (! in_array($extension, self::ALLOWED_MEDIA_EXTENSIONS, true)) {
            return null;
        }

        return $trimmed;
    }

    public function publicMediaUrl(?string $path): ?string
    {
        $safePath = $this->assertSafePublicMediaPath($path);
        if ($safePath === null) {
            return null;
        }

        return '/storage/' . ltrim($safePath, '/');
    }

    /**
     * Sanitasi allowlist HTML untuk body artikel dan deskripsi kajian.
     * Jangan pernah dipakai pada teks Arab Al-Qur'an atau matan hadis.
     */
    public function sanitizeRichText(?string $html): string
    {
        if ($html === null) {
            return '';
        }

        $trimmed = trim($html);
        if ($trimmed === '') {
            return '';
        }

        $previousErrors = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div id="__nurtala_root__">'
                . $trimmed
                . '</div></body></html>';

            $dom->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $root = $dom->getElementById('__nurtala_root__');

            if (! $root instanceof DOMElement) {
                return '';
            }

            $this->sanitizeChildren($root, $dom);

            $output = '';
            foreach (iterator_to_array($root->childNodes) as $child) {
                $chunk = $dom->saveHTML($child);
                if ($chunk !== false) {
                    $output .= $chunk;
                }
            }

            return trim($output);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    /**
     * Memeriksa syarat minimal penerbitan hadis (CONTENT_GOVERNANCE_SPEC.md §5).
     *
     * @return array<int, string>
     */
    public function validateHadithPublishability(Hadith $hadith): array
    {
        $errors = [];

        if (trim($hadith->arabic_text) === '') {
            $errors[] = 'Matan Arab hadis wajib diisi sebelum diterbitkan.';
        }

        if (trim($hadith->collection_name) === '') {
            $errors[] = 'Nama kitab atau koleksi hadis wajib diisi.';
        }

        if (trim((string) $hadith->narrator) === '' && trim((string) $hadith->reference_number) === '') {
            $errors[] = 'Minimal perawi atau nomor/penanda lokasi hadis wajib dicantumkan.';
        }

        if ($hadith->verification_status !== self::VERIFICATION_REVIEWED) {
            $errors[] = 'Hadis wajib ditinjau manusia (status verifikasi: reviewed) sebelum diterbitkan.';
        }

        $hasReviewedSource = $hadith->sources()
            ->where('source_references.verification_status', self::VERIFICATION_REVIEWED)
            ->exists();

        if (! $hasReviewedSource) {
            $errors[] = 'Hadis wajib terhubung minimal ke satu sumber referensi berstatus reviewed.';
        }

        return $errors;
    }

    public function publishHadith(Hadith $hadith, User $actor, ?Request $request = null): Hadith
    {
        $errors = $this->validateHadithPublishability($hadith);
        if ($errors !== []) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        return DB::transaction(function () use ($hadith, $actor, $request): Hadith {
            $before = [
                'status' => $hadith->status,
                'verification_status' => $hadith->verification_status,
                'published_at' => $hadith->published_at?->toIso8601String(),
            ];

            $hadith->status = self::STATUS_PUBLISHED;
            $hadith->published_at = $hadith->published_at ?? now();
            $hadith->reviewed_by = $hadith->reviewed_by ?? $actor->id;
            $hadith->reviewed_at = $hadith->reviewed_at ?? now();
            $hadith->save();

            $this->auditLogger->record(
                actor: $actor,
                action: 'hadith.published',
                entityType: self::TYPE_HADITH,
                entityId: $hadith->id,
                before: $before,
                after: [
                    'status' => $hadith->status,
                    'verification_status' => $hadith->verification_status,
                    'published_at' => $hadith->published_at?->toIso8601String(),
                ],
                request: $request,
            );

            return $hadith->refresh();
        });
    }

    /**
     * Proyeksi aman sumber referensi untuk response publik.
     *
     * @return array<string, mixed>
     */
    public function formatPublicReference(SourceReference $ref): array
    {
        return [
            'id' => $ref->id,
            'title' => $ref->title,
            'publisher' => $ref->publisher,
            'author' => $ref->author,
            'source_type' => $ref->source_type,
            'url' => $this->isSafeExternalUrl($ref->url) ? trim((string) $ref->url) : null,
            'identifier' => $ref->identifier,
            'accessed_at' => $ref->accessed_at?->toDateString(),
            'attribution_text' => $ref->attribution_text,
            'relationship_note' => $ref->pivot?->relationship_note ?? null,
        ];
    }

    /**
     * Escaping karakter wildcard SQL LIKE agar pencarian tidak dapat dieksploitasi.
     */
    public function escapeLikePattern(string $term): string
    {
        return '%' . addcslashes($term, '\\%_') . '%';
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function slugExists(string $modelClass, string $slug, ?int $ignoreId): bool
    {
        $query = $modelClass::query()->where('slug', $slug);
        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return $query->exists();
    }

    private function sanitizeChildren(DOMNode $parent, DOMDocument $dom): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_COMMENT_NODE || $node->nodeType === XML_PI_NODE) {
                $parent->removeChild($node);
                continue;
            }

            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }

            if (! $node instanceof DOMElement) {
                $parent->removeChild($node);
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $parent->removeChild($node);
                continue;
            }

            if (! in_array($tag, self::ALLOWED_HTML_TAGS, true)) {
                // Lepas tag yang tidak diizinkan sambil menjaga teks/anak yang aman
                $this->sanitizeChildren($node, $dom);
                foreach (iterator_to_array($node->childNodes) as $child) {
                    $parent->insertBefore($child, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            $this->sanitizeAttributes($node, $tag);
            $this->sanitizeChildren($node, $dom);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $attrNames = [];
        foreach ($element->attributes as $attr) {
            $attrNames[] = $attr->name;
        }

        if ($tag !== 'a') {
            foreach ($attrNames as $name) {
                $element->removeAttribute($name);
            }

            return;
        }

        $rawHref = trim($element->getAttribute('href'));
        $rawTitle = trim($element->getAttribute('title'));

        foreach ($attrNames as $name) {
            $element->removeAttribute($name);
        }

        if ($this->isSafeInternalPath($rawHref)) {
            $element->setAttribute('href', $rawHref);
        } elseif ($this->isSafeExternalUrl($rawHref)) {
            $element->setAttribute('href', $rawHref);
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'noopener noreferrer');
        }

        if ($rawTitle !== '') {
            $element->setAttribute('title', substr($rawTitle, 0, 160));
        }
    }
}
