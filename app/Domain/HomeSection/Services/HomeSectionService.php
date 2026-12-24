<?php

declare(strict_types=1);

namespace App\Domain\HomeSection\Services;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Domain\Dakwah\Services\DakwahQueryService;
use App\Domain\Dakwah\Services\YouTubeUrlHelper;
use App\Models\AppSetting;
use App\Models\Article;
use App\Models\Category;
use App\Models\Hadith;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PDOException;
use Throwable;

final class HomeSectionService
{
    public const SETTING_KEY = 'home_sections_config';
    public const SETTING_GROUP = 'home';
    public const STORAGE_DIR = 'home-sections';

    public const MAX_SECTIONS = 12;
    public const MAX_CUSTOM_ITEMS = 12;
    public const MAX_PICKED_ITEMS = 12;

    /** @var array<int, string> */
    public const ALLOWED_LAYOUTS = ['cards', 'list', 'highlight', 'slider'];

    /** @var array<int, string> */
    public const ALLOWED_SOURCES = [
        'latest_all',
        'latest_articles',
        'latest_videos',
        'latest_hadiths',
        'manual_pick',
        'custom_cards',
    ];

    /** @var array<int, string> */
    public const ALLOWED_ICONS = [
        'sparkles',
        'scroll',
        'book',
        'cap',
        'clock',
        'play',
        'compass',
        'star',
        'moon-stars',
        'sun',
        'sunrise',
        'sunset',
        'flame',
        'shield',
        'info',
        'bell',
        'file-text',
        'calendar',
        'bookmark',
        'grid',
        'tag',
        'target',
    ];

    public function __construct(
        private readonly DakwahQueryService $dakwahQuery,
        private readonly ContentGovernanceService $governance,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function defaultSections(): array
    {
        return [
            [
                'id' => 'default-kebaikan-pilihan',
                'title' => 'Konten Pilihan',
                'subtitle' => 'Artikel, hadis terverifikasi, dan video kajian terbaru untuk menemani langkah harian.',
                'icon' => 'sparkles',
                'layout' => 'cards',
                'source_type' => 'latest_all',
                'category_slug' => '',
                'limit' => 3,
                'cta_label' => 'Lihat Semua',
                'cta_url' => '/kebaikan',
                'is_active' => true,
                'sort_order' => 1,
                'picked_items' => [],
                'custom_items' => [],
            ],
        ];
    }

    /**
     * @return array{sections: array<int, array<string, mixed>>, is_default: bool, updated_at: ?string}
     */
    public function getAdminState(): array
    {
        $row = AppSetting::query()->where('key', self::SETTING_KEY)->first();
        if ($row === null || $row->value === null) {
            return [
                'sections' => $this->decorateForAdmin($this->defaultSections()),
                'is_default' => true,
                'updated_at' => null,
            ];
        }

        $decoded = json_decode((string) $row->value, true);
        if (! is_array($decoded)) {
            return [
                'sections' => $this->decorateForAdmin($this->defaultSections()),
                'is_default' => true,
                'updated_at' => $row->updated_at?->toIso8601String(),
            ];
        }

        return [
            'sections' => $this->decorateForAdmin($this->normalizeStoredArray($decoded)),
            'is_default' => false,
            'updated_at' => $row->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStoredSections(): array
    {
        try {
            $raw = AppSetting::getValue(self::SETTING_KEY);
        } catch (QueryException|PDOException) {
            return $this->defaultSections();
        }

        if ($raw === null) {
            return $this->defaultSections();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $this->defaultSections();
        }

        return $this->normalizeStoredArray($decoded);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function publicSectionsForHome(): array
    {
        $sections = array_values(array_filter(
            $this->getStoredSections(),
            static fn (array $section): bool => (bool) ($section['is_active'] ?? false),
        ));

        usort($sections, static fn (array $a, array $b): int => ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0)));

        $resolved = [];
        foreach ($sections as $section) {
            $cta = self::sanitizeHref((string) ($section['cta_url'] ?? ''));

            $resolved[] = [
                'id' => (string) $section['id'],
                'title' => (string) $section['title'],
                'subtitle' => $section['subtitle'] !== '' ? (string) $section['subtitle'] : null,
                'icon' => (string) $section['icon'],
                'layout' => (string) $section['layout'],
                'source_type' => (string) $section['source_type'],
                'cta_label' => ($section['cta_label'] !== '' && $cta !== null) ? (string) $section['cta_label'] : null,
                'cta_url' => $cta['url'] ?? null,
                'cta_is_external' => $cta['is_external'] ?? false,
                'items' => $this->resolvePublicItems($section),
            ];
        }

        return $resolved;
    }

    /**
     * @return array{articles: array<int, array<string, mixed>>, hadiths: array<int, array<string, mixed>>, categories: array<int, array<string, string>>}
     */
    public function getPickerOptions(): array
    {
        $articles = Article::query()
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'title', 'content_kind', 'youtube_url', 'youtube_video_id', 'body', 'published_at'])
            ->map(function (Article $article): array {
                $isVideoOnly = $article->isVideoOnly();
                $label = $isVideoOnly ? 'Video' : ($article->hasYouTube() ? 'Artikel & Video' : ucfirst((string) ($article->content_kind ?: 'artikel')));

                return [
                    'id' => (int) $article->id,
                    'type' => 'article',
                    'title' => (string) $article->title,
                    'badge' => $label,
                    'published_at_label' => $this->formatDateLabel($article->published_at),
                ];
            })
            ->values()
            ->all();

        $hadiths = Hadith::query()
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'title', 'collection_name', 'reference_number', 'published_at'])
            ->map(function (Hadith $hadith): array {
                $displayTitle = trim((string) ($hadith->title ?? ''));
                if ($displayTitle === '') {
                    $displayTitle = trim((string) $hadith->collection_name . ' ' . (string) ($hadith->reference_number ?? ''));
                }

                return [
                    'id' => (int) $hadith->id,
                    'type' => 'hadith',
                    'title' => $displayTitle !== '' ? $displayTitle : 'Hadis #' . $hadith->id,
                    'badge' => 'Hadis',
                    'published_at_label' => $this->formatDateLabel($hadith->published_at),
                ];
            })
            ->values()
            ->all();

        $categories = Category::query()
            ->active()
            ->orderBy('name')
            ->get(['slug', 'name'])
            ->map(static fn (Category $cat): array => [
                'slug' => (string) $cat->slug,
                'name' => (string) $cat->name,
            ])
            ->values()
            ->all();

        return [
            'articles' => $articles,
            'hadiths' => $hadiths,
            'categories' => $categories,
        ];
    }

    /**
     * @param  array<int, mixed>  $rawSections
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    public function validateAndNormalizeForSave(array $rawSections): array
    {
        if (count($rawSections) > self::MAX_SECTIONS) {
            throw ValidationException::withMessages([
                'sections' => 'Maksimal ' . self::MAX_SECTIONS . ' bagian beranda yang dapat disimpan.',
            ]);
        }

        $errors = [];
        $usedIds = [];
        $normalized = [];

        foreach (array_values($rawSections) as $index => $raw) {
            if (! is_array($raw)) {
                $errors["sections.{$index}"] = 'Format data bagian beranda tidak valid.';
                continue;
            }

            $sectionNum = $index + 1;
            $rawId = strtolower(trim((string) ($raw['id'] ?? '')));
            $safeId = preg_match('/^[a-z0-9-]+$/', $rawId) === 1 ? substr($rawId, 0, 64) : '';
            if ($safeId === '' || in_array($safeId, $usedIds, true)) {
                $safeId = 'sec-' . Str::lower(Str::random(10));
            }
            $usedIds[] = $safeId;

            $title = trim((string) ($raw['title'] ?? ''));
            if ($title === '') {
                $errors["sections.{$index}.title"] = "Judul Bagian #{$sectionNum} wajib diisi.";
            }

            $subtitle = trim((string) ($raw['subtitle'] ?? ''));
            $icon = trim((string) ($raw['icon'] ?? 'sparkles'));
            if (! in_array($icon, self::ALLOWED_ICONS, true)) {
                $icon = 'sparkles';
            }

            $layout = trim((string) ($raw['layout'] ?? 'cards'));
            if (! in_array($layout, self::ALLOWED_LAYOUTS, true)) {
                $errors["sections.{$index}.layout"] = "Tata letak Bagian #{$sectionNum} tidak valid.";
                $layout = 'cards';
            }

            $sourceType = trim((string) ($raw['source_type'] ?? 'latest_all'));
            if (! in_array($sourceType, self::ALLOWED_SOURCES, true)) {
                $errors["sections.{$index}.source_type"] = "Sumber konten Bagian #{$sectionNum} tidak valid.";
                $sourceType = 'latest_all';
            }

            $categorySlug = strtolower(trim((string) ($raw['category_slug'] ?? '')));
            if ($categorySlug !== '' && preg_match('/^[a-z0-9-]+$/', $categorySlug) !== 1) {
                $errors["sections.{$index}.category_slug"] = "Slug kategori Bagian #{$sectionNum} tidak valid.";
                $categorySlug = '';
            }

            $limit = max(1, min(8, (int) ($raw['limit'] ?? 3)));
            $ctaLabel = mb_substr(trim((string) ($raw['cta_label'] ?? '')), 0, 40);
            $rawCtaUrl = trim((string) ($raw['cta_url'] ?? ''));
            $ctaUrl = '';

            if ($rawCtaUrl !== '') {
                $parsedCta = self::sanitizeHref($rawCtaUrl);
                if ($parsedCta === null) {
                    $errors["sections.{$index}.cta_url"] = "Link tombol Bagian #{$sectionNum} harus berupa path internal (diawali /) atau URL https:// yang valid.";
                } else {
                    $ctaUrl = $parsedCta['url'];
                }
            }

            // Picked items (manual_pick)
            $pickedItems = [];
            $seenPicked = [];
            $rawPicked = is_array($raw['picked_items'] ?? null) ? array_values($raw['picked_items']) : [];
            if (count($rawPicked) > self::MAX_PICKED_ITEMS) {
                $errors["sections.{$index}.picked_items"] = "Maksimal " . self::MAX_PICKED_ITEMS . " item pilihan pada Bagian #{$sectionNum}.";
            }

            foreach (array_slice($rawPicked, 0, self::MAX_PICKED_ITEMS) as $pick) {
                if (! is_array($pick)) {
                    continue;
                }
                $type = (string) ($pick['type'] ?? '');
                $id = (int) ($pick['id'] ?? 0);
                if (! in_array($type, ['article', 'hadith'], true) || $id <= 0) {
                    continue;
                }
                $key = "{$type}:{$id}";
                if (isset($seenPicked[$key])) {
                    continue;
                }
                $seenPicked[$key] = true;
                $pickedItems[] = ['type' => $type, 'id' => $id];
            }

            // Custom cards (custom_cards)
            $customItems = [];
            $rawCustom = is_array($raw['custom_items'] ?? null) ? array_values($raw['custom_items']) : [];
            if (count($rawCustom) > self::MAX_CUSTOM_ITEMS) {
                $errors["sections.{$index}.custom_items"] = "Maksimal " . self::MAX_CUSTOM_ITEMS . " kartu bebas pada Bagian #{$sectionNum}.";
            }

            foreach (array_slice($rawCustom, 0, self::MAX_CUSTOM_ITEMS) as $cIdx => $card) {
                if (! is_array($card)) {
                    continue;
                }
                $cardNum = $cIdx + 1;
                $cardRawId = strtolower(trim((string) ($card['id'] ?? '')));
                $cardId = preg_match('/^[a-z0-9-]+$/', $cardRawId) === 1
                    ? substr($cardRawId, 0, 64)
                    : 'card-' . Str::lower(Str::random(10));

                $cardTitle = mb_substr(trim((string) ($card['title'] ?? '')), 0, 140);
                if ($sourceType === 'custom_cards' && $cardTitle === '') {
                    $errors["sections.{$index}.custom_items.{$cIdx}.title"] = "Judul kartu #{$cardNum} pada Bagian #{$sectionNum} wajib diisi.";
                }

                $badge = mb_substr(trim((string) ($card['badge'] ?? '')), 0, 32);
                $summary = mb_substr(trim((string) ($card['summary'] ?? '')), 0, 280);
                $cardCtaLabel = mb_substr(trim((string) ($card['cta_label'] ?? '')), 0, 40);
                $imageAlt = mb_substr(trim((string) ($card['image_alt'] ?? '')), 0, 160);

                $rawImagePath = trim((string) ($card['image_path'] ?? ''));
                $safeImagePath = null;
                if ($rawImagePath !== '') {
                    $safeImagePath = $this->sanitizeSectionImagePath($rawImagePath);
                    if ($safeImagePath === null) {
                        $errors["sections.{$index}.custom_items.{$cIdx}.image_path"] = "Path gambar kartu #{$cardNum} pada Bagian #{$sectionNum} tidak valid.";
                    }
                }

                $rawYoutube = trim((string) ($card['youtube_url'] ?? ''));
                $safeYoutube = '';
                if ($rawYoutube !== '') {
                    $ytNorm = YouTubeUrlHelper::normalize($rawYoutube);
                    if ($ytNorm === null) {
                        $errors["sections.{$index}.custom_items.{$cIdx}.youtube_url"] = "Link YouTube kartu #{$cardNum} pada Bagian #{$sectionNum} harus berupa URL HTTPS YouTube yang valid.";
                    } else {
                        $safeYoutube = $ytNorm['youtube_url'];
                    }
                }

                $rawCardCtaUrl = trim((string) ($card['cta_url'] ?? ''));
                $safeCardCtaUrl = '';
                if ($rawCardCtaUrl !== '') {
                    $parsedCardUrl = self::sanitizeHref($rawCardCtaUrl);
                    if ($parsedCardUrl === null) {
                        $errors["sections.{$index}.custom_items.{$cIdx}.cta_url"] = "Link tujuan kartu #{$cardNum} pada Bagian #{$sectionNum} harus berupa path internal (/) atau https:// yang valid.";
                    } else {
                        $safeCardCtaUrl = $parsedCardUrl['url'];
                    }
                }

                $customItems[] = [
                    'id' => $cardId,
                    'badge' => $badge,
                    'title' => $cardTitle,
                    'summary' => $summary,
                    'image_path' => $safeImagePath,
                    'image_alt' => $imageAlt,
                    'youtube_url' => $safeYoutube,
                    'cta_label' => $cardCtaLabel,
                    'cta_url' => $safeCardCtaUrl,
                ];
            }

            $normalized[] = [
                'id' => $safeId,
                'title' => mb_substr($title, 0, 100),
                'subtitle' => mb_substr($subtitle, 0, 220),
                'icon' => $icon,
                'layout' => $layout,
                'source_type' => $sourceType,
                'category_slug' => substr($categorySlug, 0, 120),
                'limit' => $limit,
                'cta_label' => $ctaLabel,
                'cta_url' => $ctaUrl,
                'is_active' => filter_var($raw['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'sort_order' => $sectionNum,
                'picked_items' => $pickedItems,
                'custom_items' => $customItems,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $oldSections
     * @param  array<int, array<string, mixed>>  $newSections
     */
    public function deleteOrphanedImages(array $oldSections, array $newSections): void
    {
        $oldPaths = $this->extractImagePaths($oldSections);
        $newPaths = $this->extractImagePaths($newSections);
        $toDelete = array_diff($oldPaths, $newPaths);

        foreach ($toDelete as $path) {
            if ($this->sanitizeSectionImagePath($path) !== null) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    public function sanitizeSectionImagePath(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if (preg_match('#^' . preg_quote(self::STORAGE_DIR, '#') . '/[a-f0-9-]{36}\.(jpg|jpeg|png|webp)$#i', $trimmed) !== 1) {
            return null;
        }

        return $this->governance->assertSafePublicMediaPath($trimmed);
    }

    /**
     * @return array{url: string, is_external: bool}|null
     */
    public static function sanitizeHref(?string $raw): ?array
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '' || strlen($trimmed) > 500) {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $trimmed) === 1) {
            return null;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return [
                'url' => $trimmed,
                'is_external' => false,
            ];
        }

        if (preg_match('/\s/', $trimmed) === 1 || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return [
            'url' => $trimmed,
            'is_external' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $section
     * @return array<int, array<string, mixed>>
     */
    private function resolvePublicItems(array $section): array
    {
        $sourceType = (string) ($section['source_type'] ?? 'latest_all');
        $sectionId = (string) ($section['id'] ?? 'sec');
        $limit = max(1, min(8, (int) ($section['limit'] ?? 3)));
        $categorySlug = (string) ($section['category_slug'] ?? '');

        if ($sourceType === 'custom_cards') {
            return $this->resolveCustomCards($sectionId, (array) ($section['custom_items'] ?? []));
        }

        try {
            if ($sourceType === 'manual_pick') {
                return $this->resolveManualPick($sectionId, (array) ($section['picked_items'] ?? []));
            }

            $tab = match ($sourceType) {
                'latest_articles' => 'artikel',
                'latest_videos' => 'video',
                'latest_hadiths' => 'hadis',
                default => 'semua',
            };

            $payload = $this->dakwahQuery->getIndexPayload([
                'tab' => $tab,
                'kategori' => $categorySlug,
                'page' => 1,
            ]);

            $rawItems = $payload['items']['data'] ?? [];
            if (! is_array($rawItems)) {
                return [];
            }

            return collect($rawItems)
                ->filter(static fn ($item): bool => is_array($item))
                ->take($limit)
                ->values()
                ->map(fn (array $item, int $idx): array => $this->mapAutoItem($item, "{$sectionId}-{$idx}"))
                ->all();
        } catch (QueryException|PDOException) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function mapAutoItem(array $item, string $fallbackKey): array
    {
        $type = (string) ($item['type'] ?? 'article');
        $isHadith = $type === ContentGovernanceService::TYPE_HADITH;
        $hasYoutube = (bool) ($item['has_youtube'] ?? false);
        $isVideoOnly = (bool) ($item['is_video_only'] ?? false);

        $typeLabel = $isHadith ? 'Hadis' : ($isVideoOnly ? 'Video' : ($hasYoutube ? 'Artikel & Video' : 'Artikel'));
        $normalizedLink = $this->normalizeResolvedUrl((string) ($item['url'] ?? ''));

        $coverUrl = null;
        if (is_string($item['cover_image_url'] ?? null) && trim($item['cover_image_url']) !== '') {
            $coverUrl = $this->isSafeDisplayUrl($item['cover_image_url']) ? trim($item['cover_image_url']) : null;
        }

        return [
            'key' => $fallbackKey . '-' . $type . '-' . (string) ($item['slug'] ?? ''),
            'type' => $isHadith ? 'hadith' : ($isVideoOnly ? 'video' : 'article'),
            'type_label' => $typeLabel,
            'title' => (string) ($item['title'] ?? ''),
            'summary' => trim((string) ($item['summary'] ?? '')) !== '' ? (string) $item['summary'] : null,
            'duration_label' => is_string($item['duration_label'] ?? null) ? $item['duration_label'] : null,
            'cover_image_url' => $coverUrl,
            'cover_image_alt' => is_string($item['cover_image_alt'] ?? null) ? $item['cover_image_alt'] : null,
            'has_youtube' => $hasYoutube,
            'is_video_only' => $isVideoOnly,
            'published_at_label' => $this->formatDateLabel($item['published_at_iso'] ?? null),
            'cta_label' => null,
            'url' => $normalizedLink['url'],
            'is_external' => $normalizedLink['is_external'],
        ];
    }

    /**
     * @param  array<int, mixed>  $pickedItems
     * @return array<int, array<string, mixed>>
     */
    private function resolveManualPick(string $sectionId, array $pickedItems): array
    {
        $articleIds = [];
        $hadithIds = [];

        foreach ($pickedItems as $pick) {
            if (! is_array($pick)) {
                continue;
            }
            $id = (int) ($pick['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            if (($pick['type'] ?? '') === 'article') {
                $articleIds[] = $id;
            } elseif (($pick['type'] ?? '') === 'hadith') {
                $hadithIds[] = $id;
            }
        }

        $articles = $articleIds !== []
            ? Article::query()->publiclyVisible()->whereIn('id', array_unique($articleIds))->get()->keyBy('id')
            : collect();

        $hadiths = $hadithIds !== []
            ? Hadith::query()->publiclyVisible()->whereIn('id', array_unique($hadithIds))->get()->keyBy('id')
            : collect();

        $result = [];
        foreach (array_values($pickedItems) as $idx => $pick) {
            if (! is_array($pick)) {
                continue;
            }
            $type = (string) ($pick['type'] ?? '');
            $id = (int) ($pick['id'] ?? 0);

            if ($type === 'article' && $articles->has($id)) {
                /** @var Article $article */
                $article = $articles->get($id);
                $yt = $article->youtube_url ? YouTubeUrlHelper::normalize($article->youtube_url) : null;
                $hasYoutube = $yt !== null;
                $isVideoOnly = $hasYoutube && trim((string) $article->body) === '';

                $kindLabel = match ((string) ($article->content_kind ?? 'artikel')) {
                    'edukasi' => 'Edukasi',
                    'sirah' => 'Sirah',
                    default => 'Artikel',
                };

                $typeLabel = $isVideoOnly ? 'Video' : ($hasYoutube ? 'Artikel & Video' : $kindLabel);
                $url = $isVideoOnly
                    ? ($yt['youtube_url'] ?? route('kebaikan.articles.show', ['slug' => $article->slug], false))
                    : route('kebaikan.articles.show', ['slug' => $article->slug], false);

                $result[] = [
                    'key' => "{$sectionId}-pick-a-{$article->id}-{$idx}",
                    'type' => $isVideoOnly ? 'video' : 'article',
                    'type_label' => $typeLabel,
                    'title' => (string) $article->title,
                    'summary' => trim((string) ($article->excerpt ?? '')) !== '' ? (string) $article->excerpt : null,
                    'duration_label' => (! $isVideoOnly && $article->reading_minutes) ? "{$article->reading_minutes} mnt baca" : null,
                    'cover_image_url' => $this->governance->publicMediaUrl($article->featured_image_path),
                    'cover_image_alt' => $article->featured_image_alt,
                    'has_youtube' => $hasYoutube,
                    'is_video_only' => $isVideoOnly,
                    'published_at_label' => $this->formatDateLabel($article->published_at),
                    'cta_label' => null,
                    'url' => $url,
                    'is_external' => $isVideoOnly && $yt !== null,
                ];
            } elseif ($type === 'hadith' && $hadiths->has($id)) {
                /** @var Hadith $hadith */
                $hadith = $hadiths->get($id);
                $rawSummary = trim((string) ($hadith->translation ?? ''));
                if ($rawSummary === '') {
                    $rawSummary = trim((string) $hadith->collection_name . ' ' . (string) ($hadith->reference_number ?? ''));
                }
                $summary = mb_strlen($rawSummary) > 180
                    ? rtrim(mb_substr($rawSummary, 0, 177)) . '...'
                    : $rawSummary;

                $result[] = [
                    'key' => "{$sectionId}-pick-h-{$hadith->id}-{$idx}",
                    'type' => 'hadith',
                    'type_label' => 'Hadis',
                    'title' => trim((string) ($hadith->title ?? '')) !== '' ? (string) $hadith->title : (string) $hadith->collection_name,
                    'summary' => $summary !== '' ? $summary : null,
                    'duration_label' => $hadith->narrator ? 'HR. ' . (string) $hadith->narrator : null,
                    'cover_image_url' => null,
                    'cover_image_alt' => null,
                    'has_youtube' => false,
                    'is_video_only' => false,
                    'published_at_label' => $this->formatDateLabel($hadith->published_at),
                    'cta_label' => null,
                    'url' => route('kebaikan.hadiths.show', ['slug' => $hadith->slug], false),
                    'is_external' => false,
                ];
            }
        }

        return $result;
    }

    /**
     * @param  array<int, mixed>  $customItems
     * @return array<int, array<string, mixed>>
     */
    private function resolveCustomCards(string $sectionId, array $customItems): array
    {
        $result = [];

        foreach (array_values($customItems) as $idx => $card) {
            if (! is_array($card)) {
                continue;
            }
            $title = trim((string) ($card['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $imagePath = $this->sanitizeSectionImagePath(is_string($card['image_path'] ?? null) ? $card['image_path'] : null);
            $imageUrl = $imagePath !== null ? $this->governance->publicMediaUrl($imagePath) : null;
            $yt = ! empty($card['youtube_url']) ? YouTubeUrlHelper::normalize((string) $card['youtube_url']) : null;
            $cta = self::sanitizeHref((string) ($card['cta_url'] ?? ''));

            $url = null;
            $isExternal = false;
            if ($cta !== null) {
                $url = $cta['url'];
                $isExternal = $cta['is_external'];
            } elseif ($yt !== null) {
                $url = $yt['youtube_url'];
                $isExternal = true;
            }

            $badge = trim((string) ($card['badge'] ?? ''));
            $summary = trim((string) ($card['summary'] ?? ''));
            $ctaLabel = trim((string) ($card['cta_label'] ?? ''));

            $result[] = [
                'key' => "{$sectionId}-custom-" . (string) ($card['id'] ?? $idx),
                'type' => $yt !== null ? 'video' : 'custom',
                'type_label' => $badge !== '' ? $badge : ($yt !== null ? 'Video' : 'Info'),
                'title' => $title,
                'summary' => $summary !== '' ? $summary : null,
                'duration_label' => null,
                'cover_image_url' => $imageUrl,
                'cover_image_alt' => trim((string) ($card['image_alt'] ?? '')) !== '' ? (string) $card['image_alt'] : $title,
                'has_youtube' => $yt !== null,
                'is_video_only' => $yt !== null && $cta === null,
                'published_at_label' => null,
                'cta_label' => ($ctaLabel !== '' && $url !== null) ? $ctaLabel : null,
                'url' => $url,
                'is_external' => $isExternal,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, mixed>  $decoded
     * @return array<int, array<string, mixed>>
     */
    private function normalizeStoredArray(array $decoded): array
    {
        $normalized = [];
        foreach (array_values($decoded) as $idx => $item) {
            if (! is_array($item)) {
                continue;
            }
            $icon = in_array((string) ($item['icon'] ?? ''), self::ALLOWED_ICONS, true)
                ? (string) $item['icon']
                : 'sparkles';
            $layout = in_array((string) ($item['layout'] ?? ''), self::ALLOWED_LAYOUTS, true)
                ? (string) $item['layout']
                : 'cards';
            $sourceType = in_array((string) ($item['source_type'] ?? ''), self::ALLOWED_SOURCES, true)
                ? (string) $item['source_type']
                : 'latest_all';

            $normalized[] = [
                'id' => (string) ($item['id'] ?? 'sec-' . ($idx + 1)),
                'title' => (string) ($item['title'] ?? 'Bagian Beranda'),
                'subtitle' => (string) ($item['subtitle'] ?? ''),
                'icon' => $icon,
                'layout' => $layout,
                'source_type' => $sourceType,
                'category_slug' => (string) ($item['category_slug'] ?? ''),
                'limit' => max(1, min(8, (int) ($item['limit'] ?? 3))),
                'cta_label' => (string) ($item['cta_label'] ?? ''),
                'cta_url' => (string) ($item['cta_url'] ?? ''),
                'is_active' => (bool) ($item['is_active'] ?? true),
                'sort_order' => (int) ($item['sort_order'] ?? ($idx + 1)),
                'picked_items' => is_array($item['picked_items'] ?? null) ? array_values($item['picked_items']) : [],
                'custom_items' => is_array($item['custom_items'] ?? null) ? array_values($item['custom_items']) : [],
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array<string, mixed>>
     */
    private function decorateForAdmin(array $sections): array
    {
        return array_map(function (array $section): array {
            $customItems = [];
            foreach ((array) ($section['custom_items'] ?? []) as $card) {
                if (! is_array($card)) {
                    continue;
                }
                $safePath = $this->sanitizeSectionImagePath(is_string($card['image_path'] ?? null) ? $card['image_path'] : null);
                $card['image_path'] = $safePath ?? '';
                $card['image_url'] = $safePath !== null ? $this->governance->publicMediaUrl($safePath) : null;
                $customItems[] = $card;
            }
            $section['custom_items'] = $customItems;

            return $section;
        }, $sections);
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, string>
     */
    private function extractImagePaths(array $sections): array
    {
        $paths = [];
        foreach ($sections as $section) {
            foreach ((array) ($section['custom_items'] ?? []) as $card) {
                if (! is_array($card)) {
                    continue;
                }
                $safe = $this->sanitizeSectionImagePath(is_string($card['image_path'] ?? null) ? $card['image_path'] : null);
                if ($safe !== null) {
                    $paths[] = $safe;
                }
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @return array{url: ?string, is_external: bool}
     */
    private function normalizeResolvedUrl(string $rawUrl): array
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            return ['url' => null, 'is_external' => false];
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return ['url' => $trimmed, 'is_external' => false];
        }

        $appHost = parse_url(url('/'), PHP_URL_HOST);
        $urlHost = parse_url($trimmed, PHP_URL_HOST);
        if (is_string($urlHost) && is_string($appHost) && strcasecmp($urlHost, $appHost) === 0) {
            $path = parse_url($trimmed, PHP_URL_PATH) ?: '/';
            $query = parse_url($trimmed, PHP_URL_QUERY);

            return ['url' => $query ? "{$path}?{$query}" : $path, 'is_external' => false];
        }

        $safe = self::sanitizeHref($trimmed);

        return ['url' => $safe['url'] ?? null, 'is_external' => $safe['is_external'] ?? false];
    }

    private function isSafeDisplayUrl(string $raw): bool
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return false;
        }
        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        return str_starts_with($trimmed, 'https://');
    }

    private function formatDateLabel(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('d M Y');
        } catch (Throwable) {
            return null;
        }
    }
}
