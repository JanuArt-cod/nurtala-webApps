<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Models\Article;
use App\Models\Hadith;
use App\Models\SourceReference;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_excludes_admin_and_json_endpoints_and_points_to_sitemap(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $body = (string) $response->getContent();

        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Disallow: /kebaikan/data', $body);
        $this->assertStringContainsString('Disallow: /quran/surah/*/tafsir', $body);
        $this->assertStringContainsString('Disallow: /ibadah/jadwal-salat', $body);
        $this->assertStringContainsString('Sitemap: ' . url('/sitemap.xml'), $body);
        $this->assertStringNotContainsString('Disallow: /dakwah', $body);
    }

    public function test_sitemap_xml_lists_only_public_canonical_urls_without_outbound_http(): void
    {
        Http::fake();

        $publishedArticle = Article::create([
            'content_kind' => 'artikel',
            'title' => 'Artikel Terbit',
            'slug' => 'artikel-terbit',
            'excerpt' => 'Ringkasan artikel terbit.',
            'body' => '<p>Isi artikel.</p>',
            'status' => ContentGovernanceService::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        Article::create([
            'content_kind' => 'artikel',
            'title' => 'Artikel Draft',
            'slug' => 'artikel-draft',
            'excerpt' => 'Ringkasan draft.',
            'body' => '<p>Draft.</p>',
            'status' => ContentGovernanceService::STATUS_DRAFT,
            'published_at' => now()->subDay(),
        ]);

        Article::create([
            'content_kind' => 'artikel',
            'title' => 'Artikel Arsip',
            'slug' => 'artikel-arsip',
            'excerpt' => 'Ringkasan arsip.',
            'body' => '<p>Arsip.</p>',
            'status' => ContentGovernanceService::STATUS_ARCHIVED,
            'published_at' => now()->subDay(),
        ]);

        Article::create([
            'content_kind' => 'artikel',
            'title' => 'Artikel Masa Depan',
            'slug' => 'artikel-masa-depan',
            'excerpt' => 'Ringkasan masa depan.',
            'body' => '<p>Terjadwal.</p>',
            'status' => ContentGovernanceService::STATUS_PUBLISHED,
            'published_at' => now()->addDays(2),
        ]);

        $reviewedSource = SourceReference::create([
            'title' => 'Sumber Terverifikasi',
            'source_type' => 'book',
            'verification_status' => ContentGovernanceService::VERIFICATION_REVIEWED,
        ]);

        $validHadith = Hadith::create([
            'title' => 'Hadis Valid',
            'slug' => 'hadis-valid',
            'arabic_text' => 'إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ',
            'translation' => 'Sesungguhnya amal itu tergantung niatnya.',
            'collection_name' => 'Shahih Bukhari',
            'verification_status' => ContentGovernanceService::VERIFICATION_REVIEWED,
            'status' => ContentGovernanceService::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $validHadith->sources()->attach($reviewedSource->id, [
            'content_type' => ContentGovernanceService::TYPE_HADITH,
        ]);

        $unreviewedHadith = Hadith::create([
            'title' => 'Hadis Belum Review',
            'slug' => 'hadis-belum-review',
            'arabic_text' => 'نص تجريبي',
            'collection_name' => 'Contoh',
            'verification_status' => ContentGovernanceService::VERIFICATION_UNREVIEWED,
            'status' => ContentGovernanceService::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);
        $unreviewedHadith->sources()->attach($reviewedSource->id, [
            'content_type' => ContentGovernanceService::TYPE_HADITH,
        ]);

        Hadith::create([
            'title' => 'Hadis Tanpa Sumber',
            'slug' => 'hadis-tanpa-sumber',
            'arabic_text' => 'نص تجريبي',
            'collection_name' => 'Contoh',
            'verification_status' => ContentGovernanceService::VERIFICATION_REVIEWED,
            'status' => ContentGovernanceService::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/sitemap.xml');

        Http::assertNothingSent();
        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $xmlString = (string) $response->getContent();
        $parsed = simplexml_load_string($xmlString);
        $this->assertNotFalse($parsed, 'Sitemap XML harus valid.');

        $locs = [];
        foreach ($parsed->url as $urlNode) {
            $locs[] = (string) $urlNode->loc;
        }

        $this->assertContains(route('home'), $locs);
        $this->assertContains(route('quran.index'), $locs);
        $this->assertContains(route('learning.index'), $locs);
        $this->assertContains(route('worship.index'), $locs);
        $this->assertContains(route('worship.prayer-times'), $locs);
        $this->assertContains(route('worship.tasbih'), $locs);
        $this->assertContains(route('kebaikan.index'), $locs);
        $this->assertContains(route('kebaikan.articles.index'), $locs);
        $this->assertContains(route('kebaikan.hadiths.index'), $locs);
        $this->assertContains(route('kebaikan.videos.index'), $locs);
        $this->assertContains(route('kebaikan.articles.show', ['slug' => $publishedArticle->slug]), $locs);
        $this->assertContains(route('kebaikan.hadiths.show', ['slug' => $validHadith->slug]), $locs);

        $this->assertStringNotContainsString('artikel-draft', $xmlString);
        $this->assertStringNotContainsString('artikel-arsip', $xmlString);
        $this->assertStringNotContainsString('artikel-masa-depan', $xmlString);
        $this->assertStringNotContainsString('hadis-belum-review', $xmlString);
        $this->assertStringNotContainsString('hadis-tanpa-sumber', $xmlString);
        $this->assertStringNotContainsString('/admin', $xmlString);
        $this->assertStringNotContainsString('/dakwah', $xmlString);
        $this->assertStringNotContainsString('/kebaikan/data', $xmlString);
        $this->assertStringNotContainsString('/quran/surah/', $xmlString);
    }

    public function test_open_graph_metadata_renders_safely_and_is_omitted_on_admin(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('property="og:site_name" content="NURTALA"', false);
        $home->assertSee('property="og:locale" content="id_ID"', false);
        $home->assertSee('property="og:type" content="website"', false);
        $home->assertSee('name="twitter:card" content="summary"', false);

        $article = Article::create([
            'content_kind' => 'artikel',
            'title' => 'Panduan & "Catatan" Ibadah',
            'slug' => 'panduan-catatan-ibadah',
            'excerpt' => 'Ringkasan <aman> & jelas.',
            'body' => '<p>Isi artikel.</p>',
            'status' => ContentGovernanceService::STATUS_PUBLISHED,
            'published_at' => now()->subDay(),
        ]);

        $show = $this->get('/kebaikan/artikel/' . $article->slug);
        $show->assertOk();
        $show->assertSee('property="og:type" content="article"', false);
        $show->assertSee('Panduan &amp; &quot;Catatan&quot; Ibadah — Berbagi Kebaikan — NURTALA', false);
        $show->assertSee('property="og:url" content="' . route('kebaikan.articles.show', ['slug' => $article->slug]) . '"', false);

        $adminLogin = $this->get('/admin/login');
        $adminLogin->assertOk();
        $adminLogin->assertDontSee('property="og:site_name"', false);
    }
}
