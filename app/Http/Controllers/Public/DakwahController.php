<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Dakwah\Services\DakwahQueryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DakwahController extends Controller
{
    public function __construct(
        private readonly DakwahQueryService $dakwahQuery,
    ) {}

    public function index(Request $request): Response
    {
        $payload = $this->dakwahQuery->getIndexPayload($request->query());
        $isFiltered = $this->dakwahQuery->hasActiveFilter($payload['activeFilters']);

        return Inertia::render('Public/Dakwah/Index', [
            ...$payload,
            'meta' => [
                'title' => 'Berbagi Kebaikan — NURTALA',
                'description' => 'Artikel, hadis dengan rujukan yang dapat ditelusuri, dan video pilihan.',
                'canonical' => route('kebaikan.index'),
                'robots' => $isFiltered ? 'noindex, follow' : 'index, follow',
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $payload = $this->dakwahQuery->getIndexPayload($request->query());

        return response()
            ->json([
                'status' => 'ok',
                'data' => $payload,
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function articles(Request $request): Response
    {
        $payload = $this->dakwahQuery->getArticlesPage($request->query());
        $isFiltered = $this->dakwahQuery->hasActiveFilter($payload['activeFilters'], 'artikel');

        return Inertia::render('Public/Dakwah/Index', [
            ...$payload,
            'banners' => [],
            'featuredHadith' => null,
            'counts' => null,
            'meta' => [
                'title' => 'Daftar Artikel — Berbagi Kebaikan — NURTALA',
                'description' => 'Kumpulan artikel dan edukasi Islam pilihan.',
                'canonical' => route('kebaikan.articles.index'),
                'robots' => $isFiltered ? 'noindex, follow' : 'index, follow',
            ],
        ]);
    }

    public function hadiths(Request $request): Response
    {
        $payload = $this->dakwahQuery->getHadithsPage($request->query());
        $isFiltered = $this->dakwahQuery->hasActiveFilter($payload['activeFilters'], 'hadis');

        return Inertia::render('Public/Dakwah/Index', [
            ...$payload,
            'banners' => [],
            'featuredHadith' => null,
            'tags' => [],
            'counts' => null,
            'meta' => [
                'title' => 'Daftar Hadis — Berbagi Kebaikan — NURTALA',
                'description' => 'Hadis pilihan dengan rujukan kitab, perawi, dan derajat yang dapat ditelusuri.',
                'canonical' => route('kebaikan.hadiths.index'),
                'robots' => $isFiltered ? 'noindex, follow' : 'index, follow',
            ],
        ]);
    }

    public function videos(Request $request): Response
    {
        $payload = $this->dakwahQuery->getVideosPage($request->query());
        $isFiltered = $this->dakwahQuery->hasActiveFilter($payload['activeFilters'], 'video');

        return Inertia::render('Public/Dakwah/Index', [
            ...$payload,
            'banners' => [],
            'featuredHadith' => null,
            'tags' => [],
            'counts' => null,
            'meta' => [
                'title' => 'Daftar Video — Berbagi Kebaikan — NURTALA',
                'description' => 'Video berbagi kebaikan pilihan dari YouTube.',
                'canonical' => route('kebaikan.videos.index'),
                'robots' => $isFiltered ? 'noindex, follow' : 'index, follow',
            ],
        ]);
    }

    public function article(string $slug): Response
    {
        $article = $this->dakwahQuery->findPublishedArticle($slug);
        abort_if($article === null, 404);

        return Inertia::render('Public/Dakwah/ArticleShow', [
            'article' => $article,
            'meta' => [
                'title' => "{$article['title']} — Berbagi Kebaikan — NURTALA",
                'description' => mb_substr(strip_tags((string) $article['excerpt']), 0, 160),
                'canonical' => route('kebaikan.articles.show', ['slug' => $article['slug']]),
                'robots' => 'index, follow',
            ],
        ]);
    }

    public function hadith(string $slug): Response
    {
        $hadith = $this->dakwahQuery->findPublishedHadith($slug);
        abort_if($hadith === null, 404);

        $titleText = $hadith['title'] ?: $hadith['collection_name'];

        return Inertia::render('Public/Dakwah/HadithShow', [
            'hadith' => $hadith,
            'meta' => [
                'title' => "{$titleText} — Hadis — NURTALA",
                'description' => mb_substr(
                    (string) ($hadith['translation'] ?: "Rujukan hadis dari {$hadith['collection_name']}"),
                    0,
                    160
                ),
                'canonical' => route('kebaikan.hadiths.show', ['slug' => $hadith['slug']]),
                'robots' => 'index, follow',
            ],
        ]);
    }
}
