<?php

declare(strict_types=1);

namespace App\Domain\Dakwah\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\Hadith;
use App\Models\KebaikanBanner;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DakwahQueryService
{
    public const VALID_TABS = ['semua', 'artikel', 'hadis', 'video'];
    private const PER_PAGE = 12;

    public function __construct(
        private readonly ContentGovernanceService $governance,
    ) {}

    /**
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function normalizeFilters(array $rawFilters): array
    {
        $tab = strtolower(trim((string) ($rawFilters['tab'] ?? 'semua')));
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'semua';
        }

        $kategori = strtolower(trim((string) ($rawFilters['kategori'] ?? '')));
        $kategori = preg_match('/^[a-z0-9-]+$/', $kategori) === 1 ? substr($kategori, 0, 120) : '';

        $tag = strtolower(trim((string) ($rawFilters['tag'] ?? '')));
        $tag = preg_match('/^[a-z0-9-]+$/', $tag) === 1 ? substr($tag, 0, 100) : '';

        $q = trim((string) ($rawFilters['q'] ?? ''));
        $q = preg_replace('/\s+/', ' ', $q) ?? '';
        $q = mb_substr($q, 0, 100);

        $page = max(1, (int) ($rawFilters['page'] ?? 1));

        return [
            'tab' => $tab,
            'kategori' => $kategori,
            'tag' => $tag,
            'q' => $q,
            'page' => $page,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function hasActiveFilter(array $filters, string $defaultTab = 'semua'): bool
    {
        return ($filters['tab'] ?? $defaultTab) !== $defaultTab
            || ($filters['kategori'] ?? '') !== ''
            || ($filters['tag'] ?? '') !== ''
            || ($filters['q'] ?? '') !== ''
            || (int) ($filters['page'] ?? 1) > 1;
    }

    /**
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getIndexPayload(array $rawFilters): array
    {
        $filters = $this->normalizeFilters($rawFilters);
        $like = $filters['q'] !== '' ? $this->governance->escapeLikePattern($filters['q']) : null;

        $counts = $this->computePublishedCounts();
        $banners = $this->listActiveBanners();
        $featuredHadith = $this->findFeaturedHadith();

        $allItems = new Collection();

        if ($filters['tab'] === 'semua' || $filters['tab'] === 'artikel') {
            $articleItems = $this->queryPublicArticles($filters, $like, $filters['tab'] === 'artikel')
                ->get()
                ->map(fn (Article $article) => $this->mapArticleCard($article));
            $allItems = $allItems->concat($articleItems);
        }

        if ($filters['tab'] === 'video') {
            $videoItems = $this->queryPublicVideos($filters, $like)
                ->get()
                ->map(fn (Article $article) => $this->mapArticleCard($article));
            $allItems = $allItems->concat($videoItems);
        }

        if (($filters['tab'] === 'semua' || $filters['tab'] === 'hadis') && $filters['tag'] === '') {
            $hadithItems = $this->queryPublicHadiths($filters, $like)
                ->get()
                ->map(fn (Hadith $hadith) => $this->mapHadithCard($hadith));
            $allItems = $allItems->concat($hadithItems);
        }

        $sorted = $allItems
            ->sortByDesc(fn (array $item) => (string) ($item['published_at_iso'] ?? ''))
            ->values();

        $total = $sorted->count();
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($filters['page'], $lastPage);
        $filters['page'] = $page;

        $slice = $sorted->slice(($page - 1) * self::PER_PAGE, self::PER_PAGE)->values()->all();

        return [
            'banners' => $banners,
            'featuredHadith' => $featuredHadith,
            'items' => [
                'data' => $slice,
                'meta' => [
                    'current_page' => $page,
                    'per_page' => self::PER_PAGE,
                    'total' => $total,
                    'last_page' => $lastPage,
                ],
            ],
            'categories' => $this->listActiveCategories(),
            'tags' => $this->listPublicTags(),
            'counts' => $counts,
            'activeFilters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getArticlesPage(array $rawFilters): array
    {
        $filters = $this->normalizeFilters($rawFilters);
        $filters['tab'] = 'artikel';
        $like = $filters['q'] !== '' ? $this->governance->escapeLikePattern($filters['q']) : null;

        $paginator = $this->queryPublicArticles($filters, $like, true)
            ->paginate(self::PER_PAGE, ['*'], 'page', $filters['page']);

        return [
            'items' => [
                'data' => $paginator->getCollection()->map(fn (Article $a) => $this->mapArticleCard($a))->values()->all(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
            'categories' => $this->listActiveCategories(),
            'tags' => $this->listPublicTags(),
            'activeFilters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getHadithsPage(array $rawFilters): array
    {
        $filters = $this->normalizeFilters($rawFilters);
        $filters['tab'] = 'hadis';
        $like = $filters['q'] !== '' ? $this->governance->escapeLikePattern($filters['q']) : null;

        $paginator = $this->queryPublicHadiths($filters, $like)
            ->paginate(self::PER_PAGE, ['*'], 'page', $filters['page']);

        return [
            'items' => [
                'data' => $paginator->getCollection()->map(fn (Hadith $h) => $this->mapHadithCard($h))->values()->all(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
            'categories' => $this->listActiveCategories(),
            'activeFilters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawFilters
     * @return array<string, mixed>
     */
    public function getVideosPage(array $rawFilters): array
    {
        $filters = $this->normalizeFilters($rawFilters);
        $filters['tab'] = 'video';
        $like = $filters['q'] !== '' ? $this->governance->escapeLikePattern($filters['q']) : null;

        $paginator = $this->queryPublicVideos($filters, $like)
            ->paginate(self::PER_PAGE, ['*'], 'page', $filters['page']);

        return [
            'items' => [
                'data' => $paginator->getCollection()->map(fn (Article $a) => $this->mapArticleCard($a))->values()->all(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
            'categories' => $this->listActiveCategories(),
            'activeFilters' => $filters,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPublishedArticle(string $slug): ?array
    {
        $article = Article::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with([
                'author:id,name',
                'categories' => fn ($q) => $q->active()->orderBy('sort_order')->orderBy('name'),
                'tags' => fn ($q) => $q->orderBy('name'),
                'sources' => fn ($q) => $q
                    ->where('source_references.verification_status', ContentGovernanceService::VERIFICATION_REVIEWED)
                    ->orderBy('title'),
            ])
            ->first();

        if (! $article) {
            return null;
        }

        $related = Article::query()
            ->publiclyVisible()
            ->whereKeyNot($article->id)
            ->whereRaw("TRIM(COALESCE(body, '')) != ''")
            ->when(
                $article->categories->isNotEmpty(),
                fn (Builder $q) => $q->whereHas(
                    'categories',
                    fn (Builder $cat) => $cat->whereIn('categories.id', $article->categories->pluck('id'))
                )
            )
            ->with(['categories' => fn ($q) => $q->active()])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Article $item) => $this->mapArticleCard($item))
            ->values()
            ->all();

        $normalizedYoutube = $article->youtube_url ? YouTubeUrlHelper::normalize($article->youtube_url) : null;

        return [
            'id' => $article->id,
            'type' => ContentGovernanceService::TYPE_ARTICLE,
            'content_kind' => $article->content_kind,
            'kind_label' => $article->isVideoOnly() ? 'Video' : $this->articleKindLabel($article->content_kind),
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => $article->excerpt,
            'body_html' => $this->governance->sanitizeRichText($article->body),
            'reading_minutes' => $article->reading_minutes,
            'author_name' => $article->author?->name,
            'featured_image_url' => $this->governance->publicMediaUrl($article->featured_image_path),
            'featured_image_alt' => $article->featured_image_alt,
            'has_youtube' => $normalizedYoutube !== null,
            'is_video_only' => $normalizedYoutube !== null && trim((string) $article->body) === '',
            'youtube_url' => $normalizedYoutube['youtube_url'] ?? null,
            'youtube_video_id' => $normalizedYoutube['youtube_video_id'] ?? null,
            'published_at_iso' => $article->published_at?->toIso8601String(),
            'updated_at_iso' => $article->updated_at?->toIso8601String(),
            'categories' => $this->mapCategories($article->categories),
            'tags' => $article->tags->map(fn (Tag $t) => ['name' => $t->name, 'slug' => $t->slug])->values()->all(),
            'sources' => $article->sources->map(fn ($ref) => $this->governance->formatPublicReference($ref))->values()->all(),
            'related' => $related,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPublishedHadith(string $slug): ?array
    {
        $hadith = Hadith::query()
            ->publiclyVisible()
            ->where('slug', $slug)
            ->with([
                'categories' => fn ($q) => $q->active()->orderBy('sort_order')->orderBy('name'),
                'sources' => fn ($q) => $q
                    ->where('source_references.verification_status', ContentGovernanceService::VERIFICATION_REVIEWED)
                    ->orderBy('title'),
            ])
            ->first();

        if (! $hadith) {
            return null;
        }

        $related = Hadith::query()
            ->publiclyVisible()
            ->whereKeyNot($hadith->id)
            ->with(['categories' => fn ($q) => $q->active()])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Hadith $item) => $this->mapHadithCard($item))
            ->values()
            ->all();

        return [
            'id' => $hadith->id,
            'type' => ContentGovernanceService::TYPE_HADITH,
            'title' => $hadith->title,
            'slug' => $hadith->slug,
            'arabic_text' => $hadith->arabic_text,
            'translation' => $hadith->translation,
            'transliteration' => $hadith->transliteration,
            'narrator' => $hadith->narrator,
            'collection_name' => $hadith->collection_name,
            'reference_number' => $hadith->reference_number,
            'grading' => $hadith->grading,
            'verification_status' => $hadith->verification_status,
            'published_at_iso' => $hadith->published_at?->toIso8601String(),
            'categories' => $this->mapCategories($hadith->categories),
            'sources' => $hadith->sources->map(fn ($ref) => $this->governance->formatPublicReference($ref))->values()->all(),
            'related' => $related,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function computePublishedCounts(): array
    {
        $totalArticleRows = Article::query()->publiclyVisible()->count();
        $readingArticles = Article::query()
            ->publiclyVisible()
            ->whereRaw("TRIM(COALESCE(body, '')) != ''")
            ->count();
        $videos = Article::query()
            ->publiclyVisible()
            ->whereNotNull('youtube_video_id')
            ->where('youtube_video_id', '!=', '')
            ->whereNotNull('youtube_url')
            ->where('youtube_url', '!=', '')
            ->count();
        $hadiths = Hadith::query()->publiclyVisible()->count();

        return [
            'semua' => $totalArticleRows + $hadiths,
            'artikel' => $readingArticles,
            'hadis' => $hadiths,
            'video' => $videos,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listActiveBanners(): array
    {
        return KebaikanBanner::query()
            ->publiclyVisible()
            ->get()
            ->map(function (KebaikanBanner $banner): ?array {
                $imageUrl = $this->governance->publicMediaUrl($banner->image_path);
                if ($imageUrl === null) {
                    return null;
                }

                $normalizedYoutube = $banner->youtube_url
                    ? YouTubeUrlHelper::normalize($banner->youtube_url)
                    : null;

                return [
                    'id' => $banner->id,
                    'label' => $banner->label,
                    'title' => $banner->title,
                    'subtitle' => $banner->subtitle,
                    'image_url' => $imageUrl,
                    'image_alt' => $banner->image_alt,
                    'youtube_url' => $normalizedYoutube['youtube_url'] ?? null,
                    'youtube_video_id' => $normalizedYoutube['youtube_video_id'] ?? null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findFeaturedHadith(): ?array
    {
        $hadith = Hadith::query()
            ->publiclyVisible()
            ->with(['categories' => fn ($q) => $q->active()])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->first();

        return $hadith ? $this->mapHadithCard($hadith) : null;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryPublicArticles(array $filters, ?string $like, bool $excludeVideoOnly = false): Builder
    {
        return Article::query()
            ->publiclyVisible()
            ->with(['categories' => fn ($q) => $q->active(), 'tags'])
            ->when(
                $excludeVideoOnly,
                fn (Builder $q) => $q->whereRaw("TRIM(COALESCE(body, '')) != ''")
            )
            ->when(
                $filters['kategori'] !== '',
                fn (Builder $q) => $q->whereHas(
                    'categories',
                    fn (Builder $cat) => $cat->active()->where('slug', $filters['kategori'])
                )
            )
            ->when(
                $filters['tag'] !== '',
                fn (Builder $q) => $q->whereHas(
                    'tags',
                    fn (Builder $tag) => $tag->where('slug', $filters['tag'])
                )
            )
            ->when(
                $like !== null,
                fn (Builder $q) => $q->where(function (Builder $search) use ($like): void {
                    $search
                        ->where('title', 'like', $like)
                        ->orWhere('excerpt', 'like', $like);
                })
            )
            ->orderByDesc('published_at');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryPublicVideos(array $filters, ?string $like): Builder
    {
        return $this->queryPublicArticles($filters, $like, false)
            ->whereNotNull('youtube_video_id')
            ->where('youtube_video_id', '!=', '')
            ->whereNotNull('youtube_url')
            ->where('youtube_url', '!=', '');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function queryPublicHadiths(array $filters, ?string $like): Builder
    {
        return Hadith::query()
            ->publiclyVisible()
            ->with(['categories' => fn ($q) => $q->active()])
            ->when(
                $filters['kategori'] !== '',
                fn (Builder $q) => $q->whereHas(
                    'categories',
                    fn (Builder $cat) => $cat->active()->where('slug', $filters['kategori'])
                )
            )
            ->when(
                $like !== null,
                fn (Builder $q) => $q->where(function (Builder $search) use ($like): void {
                    $search
                        ->where('title', 'like', $like)
                        ->orWhere('translation', 'like', $like)
                        ->orWhere('collection_name', 'like', $like)
                        ->orWhere('narrator', 'like', $like)
                        ->orWhere('reference_number', 'like', $like);
                })
            )
            ->orderByDesc('published_at');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listActiveCategories(): array
    {
        return Category::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description'])
            ->map(fn (Category $cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'description' => $cat->description,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function listPublicTags(): array
    {
        return Tag::query()
            ->whereHas('articles', fn (Builder $q) => $q->publiclyVisible())
            ->orderBy('name')
            ->get(['name', 'slug'])
            ->map(fn (Tag $tag) => [
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function mapArticleCard(Article $article): array
    {
        $normalizedYoutube = $article->youtube_url
            ? YouTubeUrlHelper::normalize($article->youtube_url)
            : null;
        $hasYoutube = $normalizedYoutube !== null;
        $isVideoOnly = $hasYoutube && trim((string) $article->body) === '';

        return [
            'id' => $article->id,
            'type' => ContentGovernanceService::TYPE_ARTICLE,
            'content_kind' => $isVideoOnly ? 'video' : $article->content_kind,
            'kind_label' => $isVideoOnly ? 'Video' : $this->articleKindLabel($article->content_kind),
            'title' => $article->title,
            'slug' => $article->slug,
            'summary' => $article->excerpt,
            'duration_label' => (! $isVideoOnly && $article->reading_minutes) ? "{$article->reading_minutes} mnt baca" : null,
            'cover_image_url' => $this->governance->publicMediaUrl($article->featured_image_path),
            'cover_image_alt' => $article->featured_image_alt,
            'has_youtube' => $hasYoutube,
            'is_video_only' => $isVideoOnly,
            'youtube_url' => $normalizedYoutube['youtube_url'] ?? null,
            'youtube_video_id' => $normalizedYoutube['youtube_video_id'] ?? null,
            'is_featured' => $article->is_featured,
            'published_at_iso' => $article->published_at?->toIso8601String(),
            'categories' => $this->mapCategories($article->categories),
            'url' => $isVideoOnly
                ? ($normalizedYoutube['youtube_url'] ?? route('kebaikan.articles.show', ['slug' => $article->slug], false))
                : route('kebaikan.articles.show', ['slug' => $article->slug], false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapHadithCard(Hadith $hadith): array
    {
        $summary = $hadith->translation !== null && trim($hadith->translation) !== ''
            ? $hadith->translation
            : $hadith->collection_name;

        return [
            'id' => $hadith->id,
            'type' => ContentGovernanceService::TYPE_HADITH,
            'content_kind' => 'hadis',
            'kind_label' => 'Hadis',
            'title' => $hadith->title ?: $hadith->collection_name,
            'slug' => $hadith->slug,
            'summary' => mb_strlen($summary) > 180 ? rtrim(mb_substr($summary, 0, 177)) . '...' : $summary,
            'arabic_text' => $hadith->arabic_text,
            'translation' => $hadith->translation,
            'narrator' => $hadith->narrator,
            'collection_name' => $hadith->collection_name,
            'reference_number' => $hadith->reference_number,
            'grading' => $hadith->grading,
            'is_featured' => $hadith->is_featured,
            'published_at_iso' => $hadith->published_at?->toIso8601String(),
            'categories' => $this->mapCategories($hadith->categories),
            'url' => route('kebaikan.hadiths.show', ['slug' => $hadith->slug], false),
        ];
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return array<int, array<string, string>>
     */
    private function mapCategories(Collection $categories): array
    {
        return $categories
            ->map(fn (Category $cat) => ['name' => $cat->name, 'slug' => $cat->slug])
            ->values()
            ->all();
    }

    private function articleKindLabel(string $kind): string
    {
        return match ($kind) {
            'edukasi' => 'Edukasi',
            'sirah' => 'Sirah',
            default => 'Artikel',
        };
    }
}
