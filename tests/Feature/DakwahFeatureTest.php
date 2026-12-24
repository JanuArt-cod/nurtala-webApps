<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Models\Article;
use App\Models\Category;
use App\Models\Hadith;
use App\Models\KebaikanBanner;
use App\Models\SourceReference;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use InvalidArgumentException;
use Tests\TestCase;

class DakwahFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_kebaikan_index_empty_state_returns_no_fabricated_content(): void
    {
        $response = $this->get('/kebaikan');

        $response->assertOk();
        $response->assertHeaderMissing('X-Robots-Tag');
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Dakwah/Index')
            ->where('banners', [])
            ->where('featuredHadith', null)
            ->where('items.data', [])
            ->where('counts', [
                'semua' => 0,
                'artikel' => 0,
                'hadis' => 0,
                'video' => 0,
            ])
            ->where('meta.canonical', url('/kebaikan'))
            ->where('meta.robots', 'index, follow')
        );
    }

    public function test_filtered_kebaikan_sets_noindex_meta_and_escapes_like_wildcards(): void
    {
        $author = User::factory()->create();

        Article::create([
            'author_id' => $author->id,
            'content_kind' => 'artikel',
            'title' => 'Panduan Uji Amanah',
            'slug' => 'panduan-uji-amanah',
            'excerpt' => 'Ringkasan teks uji netral.',
            'body' => '<p>Isi netral.</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        // Wildcard '%' tidak boleh mencocokkan semua baris
        $this->get('/kebaikan?tab=artikel&q=%25')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/Index')
                ->where('items.data', [])
                ->where('meta.canonical', url('/kebaikan'))
                ->where('meta.robots', 'noindex, follow')
            );

        $this->get('/kebaikan/artikel?q=%25')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/Index')
                ->where('items.data', [])
                ->where('meta.canonical', url('/kebaikan/artikel'))
                ->where('meta.robots', 'noindex, follow')
            );
    }

    public function test_draft_archived_and_future_content_never_leak_publicly(): void
    {
        $author = User::factory()->create();

        $draft = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'artikel',
            'title' => 'Draft Rahasia',
            'slug' => 'draft-rahasia',
            'excerpt' => 'Draft.',
            'body' => '<p>Draft.</p>',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $archived = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'artikel',
            'title' => 'Arsip Lama',
            'slug' => 'arsip-lama',
            'excerpt' => 'Arsip.',
            'body' => '<p>Arsip.</p>',
            'status' => 'archived',
            'published_at' => now()->subDay(),
        ]);

        $future = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'edukasi',
            'title' => 'Terjadwal Besok',
            'slug' => 'terjadwal-besok',
            'excerpt' => 'Terjadwal.',
            'body' => '<p>Besok.</p>',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        $this->get('/kebaikan')->assertInertia(fn (Assert $page) => $page->where('items.data', []));
        $this->get('/kebaikan/artikel')->assertInertia(fn (Assert $page) => $page->where('items.data', []));
        $this->get('/kebaikan/artikel/' . $draft->slug)->assertNotFound();
        $this->get('/kebaikan/artikel/' . $archived->slug)->assertNotFound();
        $this->get('/kebaikan/artikel/' . $future->slug)->assertNotFound();
    }

    public function test_kebaikan_subpages_separate_reading_articles_hadiths_and_videos(): void
    {
        $author = User::factory()->create();
        $source = SourceReference::create([
            'title' => 'Kitab Uji Terverifikasi',
            'source_type' => 'book',
            'identifier' => 'REF-SUB-01',
            'verification_status' => 'reviewed',
            'verified_by' => $author->id,
            'verified_at' => now(),
        ]);

        $readingOnly = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'artikel',
            'title' => 'Artikel Bacaan Saja',
            'slug' => 'artikel-bacaan-saja',
            'excerpt' => 'Ringkasan bacaan.',
            'body' => '<p>Isi bacaan lengkap.</p>',
            'reading_minutes' => 4,
            'status' => 'published',
            'published_at' => now()->subMinutes(4),
        ]);

        $hybrid = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'edukasi',
            'title' => 'Artikel Dengan Video',
            'slug' => 'artikel-dengan-video',
            'excerpt' => 'Ringkasan hybrid.',
            'body' => '<p>Isi bacaan disertai video.</p>',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'youtube_video_id' => 'dQw4w9WgXcQ',
            'status' => 'published',
            'published_at' => now()->subMinutes(3),
        ]);

        $videoOnly = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'artikel',
            'title' => 'Video Pilihan Saja',
            'slug' => 'video-pilihan-saja',
            'excerpt' => 'Video ringkas.',
            'body' => '',
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'youtube_video_id' => 'aqz-KE-bpKQ',
            'status' => 'published',
            'published_at' => now()->subMinutes(2),
        ]);

        $hadith = Hadith::create([
            'title' => 'Hadis Uji Subhalaman',
            'slug' => 'hadis-uji-subhalaman',
            'arabic_text' => 'بِسْمِ اللَّهِ',
            'translation' => 'Terjemahan uji.',
            'collection_name' => 'Koleksi Uji',
            'verification_status' => 'reviewed',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $hadith->sources()->attach($source->id);

        $this->get('/kebaikan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/Index')
                ->where('counts', [
                    'semua' => 4,
                    'artikel' => 2,
                    'hadis' => 1,
                    'video' => 2,
                ])
                ->has('items.data', 4)
                ->where('meta.robots', 'index, follow')
            );

        $this->get('/kebaikan/artikel')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/Index')
                ->where('banners', [])
                ->where('featuredHadith', null)
                ->where('counts', null)
                ->where('activeFilters.tab', 'artikel')
                ->where('items.data', fn ($items) => collect($items)->pluck('slug')->all() === [
                    $hybrid->slug,
                    $readingOnly->slug,
                ])
                ->where('meta.canonical', url('/kebaikan/artikel'))
                ->where('meta.robots', 'index, follow')
            );

        $this->get('/kebaikan/hadis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/Index')
                ->where('banners', [])
                ->where('featuredHadith', null)
                ->where('tags', [])
                ->where('counts', null)
                ->where('activeFilters.tab', 'hadis')
                ->where('items.data', fn ($items) => collect($items)->pluck('slug')->all() === [$hadith->slug])
                ->where('meta.canonical', url('/kebaikan/hadis'))
                ->where('meta.robots', 'index, follow')
            );

        $this->get('/kebaikan/video')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/Index')
                ->where('banners', [])
                ->where('featuredHadith', null)
                ->where('tags', [])
                ->where('counts', null)
                ->where('activeFilters.tab', 'video')
                ->has('items.data', 2)
                ->where('items.data.0.slug', $videoOnly->slug)
                ->where('items.data.0.is_video_only', true)
                ->where('items.data.0.content_kind', 'video')
                ->where('items.data.0.kind_label', 'Video')
                ->where('items.data.0.url', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ')
                ->where('items.data.1.slug', $hybrid->slug)
                ->where('items.data.1.is_video_only', false)
                ->where('items.data.1.has_youtube', true)
                ->where('items.data.1.url', route('kebaikan.articles.show', ['slug' => $hybrid->slug], false))
                ->where('meta.canonical', url('/kebaikan/video'))
                ->where('meta.robots', 'index, follow')
            );
    }

    public function test_kebaikan_banners_filter_visibility_order_and_sanitize_media_and_youtube(): void
    {
        $admin = User::factory()->create();

        // Tidak boleh tampil: draft, archived, jadwal belum mulai, jadwal berakhir, path kosong, SVG
        KebaikanBanner::create([
            'label' => 'Draft',
            'title' => 'Banner Draft',
            'subtitle' => 'Tidak publik.',
            'image_path' => 'kebaikan/draft.webp',
            'image_alt' => 'Alt draft',
            'sort_order' => 0,
            'status' => KebaikanBanner::STATUS_DRAFT,
            'created_by' => $admin->id,
        ]);
        KebaikanBanner::create([
            'label' => 'Arsip',
            'title' => 'Banner Arsip',
            'subtitle' => 'Tidak publik.',
            'image_path' => 'kebaikan/arsip.webp',
            'image_alt' => 'Alt arsip',
            'sort_order' => 0,
            'status' => KebaikanBanner::STATUS_ARCHIVED,
            'created_by' => $admin->id,
        ]);
        KebaikanBanner::create([
            'label' => 'Mendatang',
            'title' => 'Banner Besok',
            'subtitle' => 'Belum aktif.',
            'image_path' => 'kebaikan/besok.webp',
            'image_alt' => 'Alt besok',
            'sort_order' => 0,
            'status' => KebaikanBanner::STATUS_PUBLISHED,
            'starts_at' => now()->addDay(),
            'created_by' => $admin->id,
        ]);
        KebaikanBanner::create([
            'label' => 'Kedaluwarsa',
            'title' => 'Banner Lama',
            'subtitle' => 'Sudah berakhir.',
            'image_path' => 'kebaikan/lama.webp',
            'image_alt' => 'Alt lama',
            'sort_order' => 0,
            'status' => KebaikanBanner::STATUS_PUBLISHED,
            'ends_at' => now()->subMinute(),
            'created_by' => $admin->id,
        ]);
        KebaikanBanner::create([
            'label' => 'Kosong',
            'title' => 'Banner Tanpa Gambar',
            'subtitle' => 'Harus diabaikan.',
            'image_path' => '',
            'image_alt' => 'Alt kosong',
            'sort_order' => 0,
            'status' => KebaikanBanner::STATUS_PUBLISHED,
            'created_by' => $admin->id,
        ]);
        KebaikanBanner::create([
            'label' => 'SVG',
            'title' => 'Banner SVG',
            'subtitle' => 'Harus ditolak.',
            'image_path' => 'kebaikan/berbahaya.svg',
            'image_alt' => 'Alt svg',
            'sort_order' => 0,
            'status' => KebaikanBanner::STATUS_PUBLISHED,
            'created_by' => $admin->id,
        ]);

        // Banner valid: uji urutan sort_order ASC, lalu id DESC + normalisasi/sanitasi YouTube
        $second = KebaikanBanner::create([
            'label' => 'Pilihan',
            'title' => 'Banner Kedua',
            'subtitle' => 'URL YouTube tidak aman disanitasi.',
            'image_path' => 'kebaikan/banner-kedua.webp',
            'image_alt' => 'Alt kedua',
            'youtube_url' => 'javascript:alert(1)',
            'youtube_video_id' => null,
            'sort_order' => 2,
            'status' => KebaikanBanner::STATUS_PUBLISHED,
            'created_by' => $admin->id,
        ]);
        $firstOlder = KebaikanBanner::create([
            'label' => 'Sorotan',
            'title' => 'Banner Sort 1 Lama',
            'subtitle' => 'Urutan kedua karena id lebih kecil.',
            'image_path' => 'kebaikan/banner-satu-lama.webp',
            'image_alt' => 'Alt satu lama',
            'youtube_url' => 'https://youtu.be/aqz-KE-bpKQ',
            'youtube_video_id' => 'aqz-KE-bpKQ',
            'sort_order' => 1,
            'status' => KebaikanBanner::STATUS_PUBLISHED,
            'created_by' => $admin->id,
        ]);
        $firstNewer = KebaikanBanner::create([
            'label' => 'Utama',
            'title' => 'Banner Sort 1 Baru',
            'subtitle' => 'Tampil paling depan.',
            'image_path' => 'kebaikan/banner-satu-baru.webp',
            'image_alt' => 'Alt satu baru',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'youtube_video_id' => 'dQw4w9WgXcQ',
            'sort_order' => 1,
            'status' => KebaikanBanner::STATUS_PUBLISHED,
            'created_by' => $admin->id,
        ]);

        $this->get('/kebaikan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/Index')
                ->has('banners', 3)
                ->where('banners.0.id', $firstNewer->id)
                ->where('banners.0.image_url', fn ($url) => is_string($url) && str_contains($url, 'kebaikan/banner-satu-baru.webp'))
                ->where('banners.0.youtube_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
                ->where('banners.0.youtube_video_id', 'dQw4w9WgXcQ')
                ->where('banners.1.id', $firstOlder->id)
                ->where('banners.1.youtube_url', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ')
                ->where('banners.2.id', $second->id)
                ->where('banners.2.youtube_url', null)
                ->where('banners.2.youtube_video_id', null)
            );
    }

    public function test_hadith_governance_blocks_unreviewed_or_sourceless_hadith_and_preserves_arabic(): void
    {
        $admin = User::factory()->create();
        $governance = app(ContentGovernanceService::class);

        $unreviewedSource = SourceReference::create([
            'title' => 'Kitab Uji Belum Direview',
            'source_type' => 'book',
            'verification_status' => 'unreviewed',
        ]);

        $reviewedSource = SourceReference::create([
            'title' => 'Kitab Uji Terverifikasi',
            'source_type' => 'book',
            'identifier' => 'REF-UJI-01',
            'verification_status' => 'reviewed',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        // 1. Hadis unreviewed + sumber reviewed tetap diblokir
        $hadithUnreviewed = Hadith::create([
            'title' => 'Uji Unreviewed',
            'slug' => 'uji-unreviewed',
            'arabic_text' => 'نَصٌّ تَجْرِيبِيٌّ',
            'collection_name' => 'Koleksi Uji',
            'narrator' => 'Perawi Uji',
            'verification_status' => 'unreviewed',
            'editor_note' => 'Catatan internal rahasia',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $hadithUnreviewed->sources()->attach($reviewedSource->id);

        // 2. Hadis reviewed tanpa sumber reviewed tetap diblokir
        $hadithNoReviewedSource = Hadith::create([
            'title' => 'Uji Tanpa Sumber Valid',
            'slug' => 'uji-tanpa-sumber-valid',
            'arabic_text' => 'نَصٌّ تَجْرِيبِيٌّ',
            'collection_name' => 'Koleksi Uji',
            'narrator' => 'Perawi Uji',
            'verification_status' => 'reviewed',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $hadithNoReviewedSource->sources()->attach($unreviewedSource->id);

        $this->get('/kebaikan/hadis/' . $hadithUnreviewed->slug)->assertNotFound();
        $this->get('/kebaikan/hadis/' . $hadithNoReviewedSource->slug)->assertNotFound();

        try {
            $governance->publishHadith($hadithNoReviewedSource, $admin);
            $this->fail('publishHadith seharusnya menolak hadis tanpa sumber reviewed.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // 3. Hadis reviewed + sumber reviewed dapat diterbitkan & tercatat di audit_logs
        $draftValid = Hadith::create([
            'title' => 'Uji Valid',
            'slug' => 'uji-valid',
            'arabic_text' => 'بِسْمِ اللَّهِ',
            'translation' => 'Teks terjemahan uji netral.',
            'collection_name' => 'Koleksi Uji',
            'reference_number' => '123',
            'verification_status' => 'reviewed',
            'editor_note' => 'Tidak boleh tampil publik',
            'status' => 'draft',
        ]);
        $draftValid->sources()->attach($reviewedSource->id);

        $published = $governance->publishHadith($draftValid, $admin);
        $this->assertSame('published', $published->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'hadith.published',
            'entity_type' => 'hadith',
            'entity_id' => (string) $draftValid->id,
        ]);

        $this->get('/kebaikan/hadis/' . $draftValid->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/HadithShow')
                ->where('hadith.arabic_text', 'بِسْمِ اللَّهِ')
                ->missing('hadith.editor_note')
                ->has('hadith.sources', 1)
                ->where('meta.canonical', route('kebaikan.hadiths.show', ['slug' => $draftValid->slug]))
                ->where('meta.robots', 'index, follow')
            );
    }

    public function test_article_detail_sanitizes_html_media_and_youtube_and_protects_sources(): void
    {
        $author = User::factory()->create();
        $category = Category::create(['name' => 'Akhlak', 'slug' => 'akhlak', 'is_active' => true]);
        $tag = Tag::create(['name' => 'Digital', 'slug' => 'digital']);

        $source = SourceReference::create([
            'title' => 'Rujukan Artikel Uji',
            'source_type' => 'official_website',
            'url' => 'https://example.org/ref',
            'verification_status' => 'reviewed',
        ]);

        $article = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'artikel',
            'title' => 'Artikel Uji Keamanan',
            'slug' => 'artikel-uji-keamanan',
            'excerpt' => 'Ringkasan.',
            'body' => '<p>Paragraf aman</p><script>alert(1)</script>',
            'featured_image_path' => 'dakwah/bahaya.svg',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'youtube_video_id' => 'dQw4w9WgXcQ',
            'review_note' => 'Catatan reviewer internal',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $article->categories()->attach($category->id);
        $article->tags()->attach($tag->id);
        $article->sources()->attach($source->id);

        $unsafeYoutubeArticle = Article::create([
            'author_id' => $author->id,
            'content_kind' => 'artikel',
            'title' => 'Artikel URL YouTube Palsu',
            'slug' => 'artikel-url-youtube-palsu',
            'excerpt' => 'Ringkasan.',
            'body' => '<p>Aman.</p>',
            'youtube_url' => 'javascript:alert(1)',
            'youtube_video_id' => null,
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        $this->get('/kebaikan/artikel/' . $article->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/ArticleShow')
                ->where('article.body_html', '<p>Paragraf aman</p>')
                ->where('article.featured_image_url', null)
                ->where('article.has_youtube', true)
                ->where('article.youtube_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
                ->where('article.youtube_video_id', 'dQw4w9WgXcQ')
                ->missing('article.review_note')
                ->has('article.sources', 1)
                ->where('meta.canonical', route('kebaikan.articles.show', ['slug' => $article->slug]))
                ->where('meta.robots', 'index, follow')
            );

        $this->get('/kebaikan/artikel/' . $unsafeYoutubeArticle->slug)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Dakwah/ArticleShow')
                ->where('article.has_youtube', false)
                ->where('article.youtube_url', null)
                ->where('article.youtube_video_id', null)
            );

        // Sumber yang dirujuk tidak boleh terhapus (restrictOnDelete)
        try {
            $source->delete();
            $this->fail('SourceReference seharusnya tidak dapat dihapus saat masih dirujuk.');
        } catch (QueryException) {
            $this->assertDatabaseHas('source_references', ['id' => $source->id]);
        }

        // Menghapus artikel melepas pivot tanpa menghapus source_references
        $article->delete();
        $this->assertDatabaseMissing('content_source', [
            'content_type' => 'article',
            'content_id' => $article->id,
        ]);
        $this->assertDatabaseHas('source_references', ['id' => $source->id]);
    }

    public function test_legacy_dakwah_routes_redirect_301_and_removed_endpoints_return_404(): void
    {
        $this->get('/dakwah')
            ->assertStatus(301)
            ->assertRedirect('/kebaikan');

        $this->get('/dakwah/artikel/contoh-artikel')
            ->assertStatus(301)
            ->assertRedirect(route('kebaikan.articles.show', ['slug' => 'contoh-artikel']));

        $this->get('/dakwah/hadis/contoh-hadis')
            ->assertStatus(301)
            ->assertRedirect(route('kebaikan.hadiths.show', ['slug' => 'contoh-hadis']));

        $this->get('/dakwah/kajian/contoh-kajian')->assertNotFound();
        $this->getJson('/dakwah/data')->assertNotFound();
    }

    public function test_kebaikan_data_endpoint_sets_no_store_and_noindex(): void
    {
        $response = $this->getJson('/kebaikan/data?tab=semua');

        $response->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'status',
                'data' => ['banners', 'featuredHadith', 'items', 'categories', 'tags', 'counts', 'activeFilters'],
            ]);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_unique_slug_generator_handles_collisions(): void
    {
        $governance = app(ContentGovernanceService::class);
        $first = $governance->generateUniqueSlug(Category::class, 'Akhlak & Adab');
        $this->assertSame('akhlak-adab', $first);

        Category::create(['name' => 'Akhlak & Adab', 'slug' => $first, 'is_active' => true]);
        $second = $governance->generateUniqueSlug(Category::class, 'Akhlak & Adab');
        $this->assertSame('akhlak-adab-2', $second);
    }
}
