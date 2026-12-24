<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\HomeSection\Services\HomeSectionService;
use App\Models\AppSetting;
use App\Models\Article;
use App\Models\Hadith;
use App\Models\Role;
use App\Models\SourceReference;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeRevampTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createUserWithRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user->roles()->attach($role->id);
        return $user;
    }

    private function fakePng(string $name = 'card.png'): UploadedFile
    {
        $bytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true
        );

        return UploadedFile::fake()->createWithContent($name, (string) $bytes);
    }

    public function test_public_home_uses_default_section_preset_and_keeps_featured_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('banners')
                ->has('featuredContent')
                ->has('homeSections', 1)
                ->where('homeSections.0.title', 'Konten Pilihan')
                ->where('homeSections.0.source_type', 'latest_all')
            );
    }

    public function test_guest_and_editor_cannot_access_home_sections_admin(): void
    {
        $this->get('/admin/pengaturan/beranda')->assertRedirect('/admin/login');

        $editor = $this->createUserWithRole('editor');
        $this->actingAs($editor);

        $this->get('/admin/pengaturan/beranda')->assertForbidden();
        $this->put('/admin/pengaturan/beranda', ['sections' => []])->assertForbidden();
        $this->postJson('/admin/pengaturan/beranda/upload-image', ['image' => $this->fakePng()])->assertForbidden();
    }

    public function test_super_admin_saves_custom_and_manual_sections_without_leaking_drafts(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('super_admin');
        $this->actingAs($admin);

        // Artikel terbit & draf
        $publishedArticle = Article::query()->create([
            'author_id' => $admin->id,
            'content_kind' => 'artikel',
            'title' => 'Artikel Publik Beranda',
            'slug' => 'artikel-publik-beranda',
            'excerpt' => 'Ringkasan publik.',
            'body' => '<p>Isi aman.</p>',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $draftArticle = Article::query()->create([
            'author_id' => $admin->id,
            'content_kind' => 'artikel',
            'title' => 'Artikel Draf Rahasia',
            'slug' => 'artikel-draf-rahasia',
            'excerpt' => 'Jangan tampil.',
            'body' => '<p>Draf.</p>',
            'status' => 'draft',
        ]);

        // Hadis unreviewed tanpa sumber reviewed
        $unreviewedHadith = Hadith::query()->create([
            'author_id' => $admin->id,
            'title' => 'Hadis Belum Ditinjau',
            'slug' => 'hadis-belum-ditinjau',
            'arabic_text' => 'بِسْمِ اللَّهِ',
            'translation' => 'Dengan nama Allah.',
            'collection_name' => 'Kitab Uji',
            'verification_status' => 'unreviewed',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);

        // Upload gambar: tolak SVG, terima PNG
        $svg = UploadedFile::fake()->create('evil.svg', 10, 'image/svg+xml');
        $this->postJson('/admin/pengaturan/beranda/upload-image', ['image' => $svg])
            ->assertStatus(422);

        $upload = $this->postJson('/admin/pengaturan/beranda/upload-image', ['image' => $this->fakePng()])
            ->assertOk()
            ->json();

        Storage::disk('public')->assertExists($upload['path']);

        // Tolak URL berbahaya javascript:
        $this->put('/admin/pengaturan/beranda', [
            'sections' => [
                [
                    'id' => 'bad-sec',
                    'title' => 'Bagian Bahaya',
                    'layout' => 'cards',
                    'source_type' => 'custom_cards',
                    'cta_url' => 'javascript:alert(1)',
                    'is_active' => true,
                    'custom_items' => [
                        ['id' => 'c1', 'title' => 'Kartu 1', 'youtube_url' => 'http://evil.example/watch?v=abc'],
                    ],
                ],
            ],
        ])->assertSessionHasErrors([
            'sections.0.cta_url',
            'sections.0.custom_items.0.youtube_url',
        ]);

        // Simpan konfigurasi valid
        $this->put('/admin/pengaturan/beranda', [
            'sections' => [
                [
                    'id' => 'pengumuman-custom',
                    'title' => 'Program & Pengumuman',
                    'subtitle' => 'Sorotan langsung dari Admin',
                    'icon' => 'bell',
                    'layout' => 'highlight',
                    'source_type' => 'custom_cards',
                    'cta_label' => 'Buka Kebaikan',
                    'cta_url' => '/kebaikan',
                    'is_active' => true,
                    'custom_items' => [
                        [
                            'id' => 'card-1',
                            'badge' => 'Program',
                            'title' => 'Tadarus Bersama Ramadhan',
                            'summary' => 'Jadwal harian dan pengingat.',
                            'image_path' => $upload['path'],
                            'image_alt' => 'Banner Tadarus',
                            'cta_label' => 'Ikuti',
                            'cta_url' => '/belajar-al-quran',
                            'youtube_url' => '',
                        ],
                    ],
                ],
                [
                    'id' => 'kurasi-editorial',
                    'title' => 'Pilihan Editor',
                    'icon' => 'sparkles',
                    'layout' => 'list',
                    'source_type' => 'manual_pick',
                    'is_active' => true,
                    'picked_items' => [
                        ['type' => 'article', 'id' => $publishedArticle->id],
                        ['type' => 'article', 'id' => $draftArticle->id],
                        ['type' => 'hadith', 'id' => $unreviewedHadith->id],
                    ],
                ],
                [
                    'id' => 'disembunyikan',
                    'title' => 'Bagian Nonaktif',
                    'icon' => 'info',
                    'layout' => 'cards',
                    'source_type' => 'latest_all',
                    'is_active' => false,
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('app_settings', ['key' => HomeSectionService::SETTING_KEY]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'home_sections.updated']);

        // Verifikasi halaman / publik
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('homeSections', 2)
                ->where('homeSections.0.title', 'Program & Pengumuman')
                ->where('homeSections.0.items.0.cover_image_url', $upload['url'])
                ->where('homeSections.1.title', 'Pilihan Editor')
                ->has('homeSections.1.items', 1)
                ->where('homeSections.1.items.0.title', 'Artikel Publik Beranda')
            );
    }

    public function test_reviewed_hadith_with_reviewed_source_can_be_picked(): void
    {
        $admin = $this->createUserWithRole('super_admin');
        $source = SourceReference::query()->create([
            'title' => 'Shahih Bukhari',
            'source_type' => 'book',
            'verification_status' => 'reviewed',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $hadith = Hadith::query()->create([
            'author_id' => $admin->id,
            'title' => 'Keutamaan Niat',
            'slug' => 'keutamaan-niat',
            'arabic_text' => 'إِنَّمَا الأَعْمَالُ بِالنِّيَّاتِ',
            'translation' => 'Sesungguhnya amal itu tergantung niatnya.',
            'collection_name' => 'Shahih Bukhari',
            'reference_number' => '1',
            'verification_status' => 'reviewed',
            'status' => 'published',
            'published_at' => now()->subMinute(),
        ]);
        $hadith->sources()->attach($source->id);

        AppSetting::query()->create([
            'key' => HomeSectionService::SETTING_KEY,
            'group' => HomeSectionService::SETTING_GROUP,
            'label' => 'Konfigurasi Bagian Beranda',
            'type' => 'json',
            'value' => json_encode([
                [
                    'id' => 'hadis-pilihan',
                    'title' => 'Hadis Pilihan',
                    'icon' => 'scroll',
                    'layout' => 'cards',
                    'source_type' => 'manual_pick',
                    'is_active' => true,
                    'sort_order' => 1,
                    'picked_items' => [['type' => 'hadith', 'id' => $hadith->id]],
                    'custom_items' => [],
                ],
            ]),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('homeSections', 1)
                ->has('homeSections.0.items', 1)
                ->where('homeSections.0.items.0.title', 'Keutamaan Niat')
            );
    }
}
