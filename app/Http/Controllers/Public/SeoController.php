<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\About\Services\AboutPageService;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Hadith;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /kebaikan/data',
            'Disallow: /quran/surah/*/tafsir',
            'Disallow: /belajar-al-quran/surat',
            'Disallow: /belajar-al-quran/surah/',
            'Disallow: /ibadah/wilayah/',
            'Disallow: /ibadah/jadwal-salat',
            'Disallow: /ibadah/imsakiyah',
            'Disallow: /ibadah/doa',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function sitemap(AboutPageService $aboutService): Response
    {
        // Hanya menyertakan route publik kanonik lokal & konten DB terbit/terverifikasi.
        // Detail /quran/surah/{slug} sengaja tidak ditarik dari API eksternal saat crawl
        // untuk mematuhi rate limit dan kebijakan konservatif P-001 (SEO_SPEC.md §4).
        $entries = [
            ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0', 'lastmod' => null],
            ['loc' => route('quran.index'), 'changefreq' => 'weekly', 'priority' => '0.9', 'lastmod' => null],
            ['loc' => route('learning.index'), 'changefreq' => 'weekly', 'priority' => '0.8', 'lastmod' => null],
            ['loc' => route('worship.index'), 'changefreq' => 'daily', 'priority' => '0.8', 'lastmod' => null],
            ['loc' => route('worship.prayer-times'), 'changefreq' => 'daily', 'priority' => '0.8', 'lastmod' => null],
            ['loc' => route('worship.tasbih'), 'changefreq' => 'monthly', 'priority' => '0.7', 'lastmod' => null],
            ['loc' => route('kebaikan.index'), 'changefreq' => 'daily', 'priority' => '0.8', 'lastmod' => null],
            ['loc' => route('kebaikan.articles.index'), 'changefreq' => 'daily', 'priority' => '0.7', 'lastmod' => null],
            ['loc' => route('kebaikan.hadiths.index'), 'changefreq' => 'weekly', 'priority' => '0.7', 'lastmod' => null],
            ['loc' => route('kebaikan.videos.index'), 'changefreq' => 'weekly', 'priority' => '0.7', 'lastmod' => null],
            ['loc' => route('about.show'), 'changefreq' => 'monthly', 'priority' => '0.5', 'lastmod' => $aboutService->getLastModifiedAtom()],
        ];

        $articles = Article::query()
            ->publiclyVisible()
            ->select(['slug', 'published_at', 'updated_at'])
            ->orderByDesc('published_at')
            ->limit(5000)
            ->get();

        foreach ($articles as $article) {
            $lastmod = $article->updated_at ?? $article->published_at;
            $entries[] = [
                'loc' => route('kebaikan.articles.show', ['slug' => $article->slug]),
                'changefreq' => 'monthly',
                'priority' => '0.6',
                'lastmod' => $lastmod?->toAtomString(),
            ];
        }

        $hadiths = Hadith::query()
            ->publiclyVisible()
            ->select(['slug', 'published_at', 'updated_at'])
            ->orderByDesc('published_at')
            ->limit(5000)
            ->get();

        foreach ($hadiths as $hadith) {
            $lastmod = $hadith->updated_at ?? $hadith->published_at;
            $entries[] = [
                'loc' => route('kebaikan.hadiths.show', ['slug' => $hadith->slug]),
                'changefreq' => 'monthly',
                'priority' => '0.6',
                'lastmod' => $lastmod?->toAtomString(),
            ];
        }

        $xml = ['<' . '?xml version="1.0" encoding="UTF-8"?' . '>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($entries as $entry) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . $this->xmlEscape($entry['loc']) . '</loc>';
            if ($entry['lastmod'] !== null) {
                $xml[] = '    <lastmod>' . $this->xmlEscape($entry['lastmod']) . '</lastmod>';
            }
            $xml[] = '    <changefreq>' . $entry['changefreq'] . '</changefreq>';
            $xml[] = '    <priority>' . $entry['priority'] . '</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml) . "\n", 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}