<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Hadith;
use App\Models\KebaikanBanner;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SourceReference;
use App\Models\Tag;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KebaikanAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createUserWithRole(string $roleSlug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);
        return $user;
    }

    /**
     * @param  string[]  $permissionSlugs
     */
    private function createUserWithPermissions(array $permissionSlugs): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::query()->create([
            'slug' => 'custom_' . $user->id,
            'name' => 'Custom Test Role',
        ]);
        $permIds = Permission::query()
            ->whereIn('slug', array_unique(array_merge(['admin.access', 'dashboard.view'], $permissionSlugs)))
            ->pluck('id')
            ->all();
        $role->permissions()->sync($permIds);
        $user->roles()->attach($role->id);
        return $user;
    }

    private function fakePng(string $name = 'banner.png'): UploadedFile
    {
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true
        );

        return UploadedFile::fake()->createWithContent($name, (string) $bytes);
    }

    public function test_guest_is_redirected_and_rbac_isolates_submodules(): void
    {
        $this->get('/admin/kebaikan/banners')->assertRedirect('/admin/login');
        $this->get('/admin/kebaikan/hadiths')->assertRedirect('/admin/login');

        $hadithOnlyUser = $this->createUserWithPermissions(['hadiths.manage']);
        $this->actingAs($hadithOnlyUser);

        $this->get('/admin/kebaikan/hadiths')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Kebaikan/Hadiths/Index'));

        $this->get('/admin/kebaikan/banners')->assertForbidden();
        $this->get('/admin/kebaikan/articles')->assertForbidden();
        $this->get('/admin/kebaikan/categories')->assertForbidden();
        $this->get('/admin/kebaikan/tags')->assertForbidden();
        $this->get('/admin/kebaikan/sources')->assertForbidden();

        $articleOnlyUser = $this->createUserWithPermissions(['articles.manage']);
        $this->actingAs($articleOnlyUser);

        $this->get('/admin/kebaikan/banners')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Kebaikan/Banners/Index'));
        $this->get('/admin/kebaikan/articles')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Kebaikan/Articles/Index'));

        $this->get('/admin/kebaikan/hadiths')->assertForbidden();
        $this->get('/admin/kebaikan/categories')->assertForbidden();
        $this->get('/admin/kebaikan/tags')->assertForbidden();
        $this->get('/admin/kebaikan/sources')->assertForbidden();
    }

    public function test_banner_crud_rejects_svg_normalizes_youtube_toggles_and_cleans_file(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('super_admin');
        $this->actingAs($admin);

        // SVG wajib ditolak
        $svg = UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml');
        $this->post('/admin/kebaikan/banners', [
            'title' => 'Banner SVG',
            'image' => $svg,
            'image_alt' => 'Alt SVG',
            'status' => 'draft',
        ])->assertSessionHasErrors('image');

        // Store dengan URL youtu.be -> dinormalisasi
        $this->post('/admin/kebaikan/banners', [
            'label' => 'Sorotan',
            'title' => 'Banner Kebaikan Uji',
            'subtitle' => 'Subjudul uji',
            'image' => $this->fakePng('satu.png'),
            'image_alt' => 'Alt Banner Uji',
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'sort_order' => 2,
            'status' => 'published',
        ])->assertRedirect('/admin/kebaikan/banners');

        $banner = KebaikanBanner::query()->firstOrFail();
        $firstImage = $banner->image_path;
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $banner->youtube_url);
        $this->assertSame('dQw4w9WgXcQ', $banner->youtube_video_id);
        Storage::disk('public')->assertExists($firstImage);

        // 1) URL berbahaya harus ditolak validasi tanpa menimpa gambar lama
        $this->post("/admin/kebaikan/banners/{$banner->id}", [
            '_method' => 'put',
            'title' => 'Banner Kebaikan Diperbarui',
            'image' => $this->fakePng('dua.png'),
            'image_alt' => 'Alt Baru',
            'youtube_url' => 'javascript:alert(1)',
            'sort_order' => 1,
            'status' => 'published',
        ])->assertSessionHasErrors('youtube_url');
        $this->assertSame($firstImage, $banner->refresh()->image_path);
        Storage::disk('public')->assertExists($firstImage);

        // 2) Mengosongkan link YouTube secara eksplisit harus berhasil
        $this->post("/admin/kebaikan/banners/{$banner->id}", [
            '_method' => 'put',
            'title' => 'Banner Kebaikan Diperbarui',
            'image' => $this->fakePng('dua.png'),
            'image_alt' => 'Alt Baru',
            'youtube_url' => '',
            'sort_order' => 1,
            'status' => 'published',
        ])->assertRedirect('/admin/kebaikan/banners');

        $banner->refresh();
        $this->assertSame('Banner Kebaikan Diperbarui', $banner->title);
        $this->assertNull($banner->youtube_url);
        $this->assertNull($banner->youtube_video_id);
        $this->assertNotSame($firstImage, $banner->image_path);
        Storage::disk('public')->assertMissing($firstImage);
        Storage::disk('public')->assertExists($banner->image_path);

        // Toggle status published -> draft
        $this->patch("/admin/kebaikan/banners/{$banner->id}/toggle-status")
            ->assertRedirect();
        $this->assertSame('draft', $banner->refresh()->status);

        // Destroy membersihkan file & mencatat audit log
        $secondImage = $banner->image_path;
        $this->delete("/admin/kebaikan/banners/{$banner->id}")
            ->assertRedirect('/admin/kebaikan/banners');

        $this->assertDatabaseMissing('kebaikan_banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($secondImage);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'kebaikan_banner.deleted',
            'entity_id' => (string) $banner->id,
        ]);
    }

    public function test_article_video_only_sanitizes_html_and_removes_featured_image(): void
    {
        Storage::fake('public');
        $editor = $this->createUserWithRole('editor');
        $category = Category::query()->create(['name' => 'Akhlak', 'slug' => 'akhlak', 'is_active' => true]);
        $tag = Tag::query()->create(['name' => 'Refleksi', 'slug' => 'refleksi']);
        $this->actingAs($editor);

        // Create video-only (body kosong) + gambar sampul
        $this->post('/admin/kebaikan/articles', [
            'content_kind' => 'artikel',
            'title' => 'Video Refleksi Uji',
            'excerpt' => 'Ringkasan video saja.',
            'body' => '',
            'featured_image' => $this->fakePng('cover.png'),
            'featured_image_alt' => 'Cover Video',
            'youtube_url' => 'https://youtu.be/aqz-KE-bpKQ',
            'is_featured' => 1,
            'status' => 'published',
            'category_ids' => [$category->id],
            'tag_ids' => [$tag->id],
        ])->assertRedirect('/admin/kebaikan/articles');

        $article = Article::query()->firstOrFail();
        $this->assertTrue($article->isVideoOnly());
        $this->assertSame('aqz-KE-bpKQ', $article->youtube_video_id);
        $coverPath = $article->featured_image_path;
        Storage::disk('public')->assertExists($coverPath);

        // Update dengan remove_featured_image=1 + script tag yang wajib disanitasi
        $this->post("/admin/kebaikan/articles/{$article->id}", [
            '_method' => 'put',
            'content_kind' => 'edukasi',
            'title' => 'Artikel Plus Video',
            'excerpt' => 'Ringkasan diperbarui.',
            'body' => '<p>Isi aman</p><script>alert(1)</script>',
            'remove_featured_image' => 1,
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'is_featured' => 0,
            'status' => 'draft',
            'category_ids' => [$category->id],
            'tag_ids' => [],
        ])->assertRedirect('/admin/kebaikan/articles');

        $article->refresh();
        $this->assertNull($article->featured_image_path);
        Storage::disk('public')->assertMissing($coverPath);
        $this->assertStringNotContainsString('<script>', (string) $article->body);
        $this->assertStringContainsString('<p>Isi aman</p>', (string) $article->body);
    }

    public function test_hadith_publish_guard_returns_validation_error_on_store_update_and_toggle(): void
    {
        $editor = $this->createUserWithRole('editor');
        $unreviewedSource = SourceReference::query()->create([
            'title' => 'Sumber Belum Ditinjau',
            'source_type' => 'book',
            'verification_status' => 'unreviewed',
        ]);
        $reviewedSource = SourceReference::query()->create([
            'title' => 'Sumber Terverifikasi',
            'source_type' => 'book',
            'verification_status' => 'reviewed',
            'verified_by' => $editor->id,
            'verified_at' => now(),
        ]);

        $this->actingAs($editor);

        // 1. Store dengan status published padahal unreviewed -> error validasi status
        $this->post('/admin/kebaikan/hadiths', [
            'title' => 'Hadis Uji Diblokir',
            'arabic_text' => 'بِسْمِ اللَّهِ',
            'collection_name' => 'Kitab Uji',
            'verification_status' => 'unreviewed',
            'status' => 'published',
            'source_ids' => [$reviewedSource->id],
        ])->assertSessionHasErrors('status');

        // 2. Store sebagai draf (verbatim UTF-8)
        $this->post('/admin/kebaikan/hadiths', [
            'title' => 'Hadis Uji Draf',
            'arabic_text' => 'إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ',
            'collection_name' => 'Kitab Uji',
            'verification_status' => 'unreviewed',
            'status' => 'draft',
            'source_ids' => [$unreviewedSource->id],
        ])->assertRedirect('/admin/kebaikan/hadiths');

        $hadith = Hadith::query()->firstOrFail();
        $this->assertSame('إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ', $hadith->arabic_text);

        // 3. Update draf -> published tanpa verifikasi/sumber reviewed -> error validasi (BUKAN 500)
        $this->put("/admin/kebaikan/hadiths/{$hadith->id}", [
            'title' => 'Hadis Uji Draf',
            'arabic_text' => 'إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ',
            'collection_name' => 'Kitab Uji',
            'verification_status' => 'reviewed',
            'status' => 'published',
            'source_ids' => [$unreviewedSource->id],
        ])->assertSessionHasErrors('status');
        $this->assertSame('draft', $hadith->refresh()->status);

        // 4. Toggle status -> flash error
        $this->patch("/admin/kebaikan/hadiths/{$hadith->id}/toggle-status")
            ->assertSessionHas('error');
        $this->assertSame('draft', $hadith->refresh()->status);

        // 5. Update valid: reviewed + sumber reviewed -> berhasil tayang & tercatat di audit log
        $this->put("/admin/kebaikan/hadiths/{$hadith->id}", [
            'title' => 'Hadis Uji Terbit',
            'arabic_text' => 'إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ',
            'collection_name' => 'Kitab Uji',
            'narrator' => 'Perawi Uji',
            'reference_number' => '123',
            'verification_status' => 'reviewed',
            'status' => 'published',
            'source_ids' => [$reviewedSource->id],
        ])->assertRedirect('/admin/kebaikan/hadiths');

        $this->assertSame('published', $hadith->refresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'hadith.published',
            'entity_type' => 'hadith',
            'entity_id' => (string) $hadith->id,
        ]);
    }

    public function test_category_with_children_and_referenced_source_cannot_be_deleted(): void
    {
        $editor = $this->createUserWithRole('editor');
        $this->actingAs($editor);

        $parent = Category::query()->create(['name' => 'Induk', 'slug' => 'induk', 'is_active' => true]);
        $child = Category::query()->create([
            'name' => 'Anak',
            'slug' => 'anak',
            'parent_id' => $parent->id,
            'is_active' => true,
        ]);

        $this->delete("/admin/kebaikan/categories/{$parent->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $parent->id]);

        $this->delete("/admin/kebaikan/categories/{$child->id}")
            ->assertRedirect('/admin/kebaikan/categories');
        $this->assertDatabaseMissing('categories', ['id' => $child->id]);

        $source = SourceReference::query()->create([
            'title' => 'Rujukan Dipakai',
            'source_type' => 'book',
            'verification_status' => 'reviewed',
        ]);
        $article = Article::query()->create([
            'author_id' => $editor->id,
            'content_kind' => 'artikel',
            'title' => 'Artikel Perujuk',
            'slug' => 'artikel-perujuk',
            'excerpt' => 'Ringkasan.',
            'body' => '<p>Isi.</p>',
            'status' => 'draft',
        ]);
        $article->sources()->attach($source->id);

        $this->delete("/admin/kebaikan/sources/{$source->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('source_references', ['id' => $source->id]);

        $article->sources()->detach($source->id);
        $this->delete("/admin/kebaikan/sources/{$source->id}")
            ->assertRedirect('/admin/kebaikan/sources');
        $this->assertDatabaseMissing('source_references', ['id' => $source->id]);
    }
}
