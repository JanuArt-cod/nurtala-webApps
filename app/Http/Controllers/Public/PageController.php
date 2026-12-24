<?php

namespace App\Http\Controllers\Public;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Domain\Dakwah\Services\DakwahQueryService;
use App\Domain\HomeBanner\Services\HomeBannerService;
use App\Domain\HomeSection\Services\HomeSectionService;
use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use PDOException;
use Throwable;

class PageController extends Controller
{
    public function home(
        HomeBannerService $bannerService,
        DakwahQueryService $dakwahQuery,
        HomeSectionService $homeSectionService,
    ): Response {
        $bannerPayload = $bannerService->publicBannersForHome();

        $featuredItems = [];
        try {
            $dakwahPayload = $dakwahQuery->getIndexPayload([
                'tab' => 'semua',
                'page' => 1,
            ]);

            $rawItems = $dakwahPayload['items']['data'] ?? [];
            if (is_array($rawItems)) {
                $featuredItems = collect($rawItems)
                    ->filter(static fn ($item): bool => is_array($item))
                    ->take(3)
                    ->map(fn (array $item): array => $this->mapFeaturedItem($item))
                    ->values()
                    ->all();
            }
        } catch (QueryException|PDOException) {
            $featuredItems = [];
        }

        $homeSections = [];
        try {
            $homeSections = $homeSectionService->publicSectionsForHome();
        } catch (QueryException|PDOException) {
            $homeSections = [];
        }

        return Inertia::render('Public/Home', [
            'banners' => $bannerPayload['banners'],
            'bannerLoadFailed' => $bannerPayload['failed'],
            'featuredContent' => $featuredItems,
            'homeSections' => $homeSections,
            'meta' => [
                'title' => 'NURTALA — Platform Digital Islami',
                'description' => "Platform digital Islami untuk Al-Qur'an Digital, pembelajaran, ibadah harian, dan dakwah dengan rujukan yang jelas.",
                'canonical' => route('home'),
            ],
        ]);
    }

    public function learning(): Response
    {
        return Inertia::render('Public/Learning/Index', [
            'meta' => [
                'title' => "Belajar Al-Qur'an",
                'description' => 'Latihan hafalan mandiri, target bacaan harian, target khatam, dan ringkasan progres di perangkat Anda.',
                'canonical' => route('learning.index'),
            ],
        ]);
    }

    public function worship(): Response
    {
        return Inertia::render('Public/Worship/Index', [
            'meta' => [
                'title' => 'Ibadah Harian',
                'description' => 'Jadwal salat, imsak, doa, zikir, dan tasbih digital.',
                'canonical' => route('worship.index'),
            ],
        ]);
    }

    public function tasbih(): Response
    {
        return Inertia::render('Public/Worship/Tasbih', [
            'meta' => [
                'title' => 'Tasbih Digital',
                'description' => 'Tasbih digital tampilan fokus yang praktis dan tersimpan di perangkat Anda.',
                'canonical' => route('worship.tasbih'),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function mapFeaturedItem(array $item): array
    {
        $type = (string) ($item['type'] ?? '');
        $isHadith = $type === ContentGovernanceService::TYPE_HADITH;
        $isVideoOnly = (bool) ($item['is_video_only'] ?? false);
        $typeLabel = $isHadith ? 'Hadis' : ($isVideoOnly ? 'Video' : 'Artikel');

        [$href, $isExternal] = $this->normalizeFeaturedUrl((string) ($item['url'] ?? ''));

        $publishedLabel = null;
        $publishedIso = $item['published_at_iso'] ?? null;
        if (is_string($publishedIso) && $publishedIso !== '') {
            try {
                $publishedLabel = Carbon::parse($publishedIso)
                    ->timezone('Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('d M Y');
            } catch (Throwable) {
                $publishedLabel = null;
            }
        }

        return [
            'type' => $type,
            'type_label' => $typeLabel,
            'title' => (string) ($item['title'] ?? ''),
            'slug' => (string) ($item['slug'] ?? ''),
            'summary' => (string) ($item['summary'] ?? ''),
            'url' => $href,
            'is_external' => $isExternal,
            'published_at_label' => $publishedLabel,
        ];
    }

    /**
     * @return array{0: string, 1: bool}
     */
    private function normalizeFeaturedUrl(string $rawUrl): array
    {
        $trimmed = trim($rawUrl);
        $fallback = route('kebaikan.index', [], false);

        if ($trimmed === '') {
            return [$fallback, false];
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return [$trimmed, false];
        }

        $appHost = parse_url(url('/'), PHP_URL_HOST);
        $urlHost = parse_url($trimmed, PHP_URL_HOST);

        if (is_string($urlHost) && is_string($appHost) && strcasecmp($urlHost, $appHost) === 0) {
            $path = parse_url($trimmed, PHP_URL_PATH) ?: $fallback;
            $query = parse_url($trimmed, PHP_URL_QUERY);

            return [$query ? "{$path}?{$query}" : $path, false];
        }

        if (str_starts_with($trimmed, 'https://')) {
            return [$trimmed, true];
        }

        return [$fallback, false];
    }
}
