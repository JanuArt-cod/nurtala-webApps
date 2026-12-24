<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HomeBanner;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeBannerAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RbacSeeder::class);
    }

    public function test_guest_redirected_and_editor_cannot_mutate_home_banners(): void
    {
        $this->get('/admin/pengaturan/banner-beranda')
            ->assertRedirect('/admin/login')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $editor = $this->createUserWithRole('editor');

        $this->actingAs($editor)
            ->get('/admin/pengaturan/banner-beranda')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/HomeBanners/Index', false)
                ->where('summary.total', 0)
                ->where('summary.using_fallback', true)
                ->where('can.view', true)
                ->where('can.create', false)
                ->where('can.publish', false)
            );

        $this->actingAs($editor)
            ->get('/admin/pengaturan/banner-beranda/tambah')
            ->assertForbidden();

        $this->actingAs($editor)
            ->post('/admin/pengaturan/banner-beranda', [
                'title' => 'Tidak Diizinkan',
                'cta_type' => 'none',
                'status' => 'draft',
            ])
            ->assertForbidden();
    }

    public function test_prevents_privilege_escalation_from_create_update_to_publish(): void
    {
        $role = Role::create(['name' => 'Draft Banner', 'slug' => 'draft_banner']);
        $role->permissions()->sync(
            Permission::whereIn('slug', ['admin.access', 'home_banners.view', 'home_banners.create', 'home_banners.update'])->pluck('id')->all()
        );
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->sync([$role->id]);

        // Tidak boleh langsung publish saat create
        $this->actingAs($user)
            ->post('/admin/pengaturan/banner-beranda', [
                'title' => 'Coba Publish Langsung',
                'image_mobile' => UploadedFile::fake()->createWithContent('m.png', $this->makePng(800, 450)),
                'image_alt' => 'Alt teks uji',
                'cta_type' => 'none',
                'status' => 'published',
            ])
            ->assertForbidden();

        // Boleh buat draft
        $this->actingAs($user)
            ->post('/admin/pengaturan/banner-beranda', [
                'title' => 'Draft Valid',
                'image_mobile' => UploadedFile::fake()->createWithContent('m.png', $this->makePng(800, 450)),
                'image_alt' => 'Alt teks uji',
                'cta_type' => 'none',
                'status' => 'draft',
            ])
            ->assertRedirect('/admin/pengaturan/banner-beranda');

        $banner = HomeBanner::firstOrFail();

        // Tidak boleh menaikkan status draft -> published lewat update
        $this->actingAs($user)
            ->post('/admin/pengaturan/banner-beranda/' . $banner->id, [
                'title' => 'Draft Naik',
                'image_alt' => 'Alt teks uji',
                'cta_type' => 'none',
                'status' => 'published',
            ])
            ->assertForbidden();
    }

    public function test_super_admin_full_lifecycle_with_fallback_guard_and_audit_logs(): void
    {
        $admin = $this->createUserWithRole('super_admin');

        // 1. Create banner 1 (draft tanpa gambar terlebih dulu — diperbolehkan)
        $this->actingAs($admin)
            ->post('/admin/pengaturan/banner-beranda', [
                'label' => 'Utama',
                'title' => 'Selamat Datang Uji',
                'subtitle' => 'Subjudul netral',
                'cta_type' => 'internal',
                'cta_label' => 'Buka Quran',
                'cta_target' => '/quran',
                'status' => 'draft',
            ])
            ->assertRedirect('/admin/pengaturan/banner-beranda');

        $banner1 = HomeBanner::firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'home_banner.created',
            'entity_type' => 'home_banner',
            'entity_id' => (string) $banner1->id,
        ]);

        // 2. Publish tanpa gambar mobile / alt wajib gagal validasi
        $this->actingAs($admin)
            ->from('/admin/pengaturan/banner-beranda')
            ->post('/admin/pengaturan/banner-beranda/' . $banner1->id . '/publish')
            ->assertSessionHasErrors(['image_mobile', 'image_alt']);

        // 3. Unggah gambar mobile & desktop lalu publish
        $this->actingAs($admin)
            ->post('/admin/pengaturan/banner-beranda/' . $banner1->id, [
                'label' => 'Utama',
                'title' => 'Selamat Datang Uji',
                'subtitle' => 'Subjudul diperbarui',
                'image_mobile' => UploadedFile::fake()->createWithContent('mob.png', $this->makePng(800, 450)),
                'image_desktop' => UploadedFile::fake()->createWithContent('desk.png', $this->makePng(1280, 480)),
                'image_alt' => 'Ilustrasi geometris uji',
                'focal_point_mobile' => 'top center',
                'focal_point_desktop' => 'center center',
                'cta_type' => 'internal',
                'cta_label' => 'Buka Quran',
                'cta_target' => '/quran',
                'status' => 'published',
            ])
            ->assertRedirect('/admin/pengaturan/banner-beranda');

        $banner1->refresh();
        $this->assertSame('published', $banner1->status);
        $this->assertNotNull($banner1->image_mobile_path);
        $this->assertNotNull($banner1->image_desktop_path);
        Storage::disk('public')->assertExists($banner1->image_mobile_path);
        Storage::disk('public')->assertExists($banner1->image_desktop_path);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'home_banner.published',
            'entity_id' => (string) $banner1->id,
        ]);

        // 4. Mengarsipkan satu-satunya banner aktif tanpa konfirmasi fallback ditolak
        $this->actingAs($admin)
            ->from('/admin/pengaturan/banner-beranda')
            ->post('/admin/pengaturan/banner-beranda/' . $banner1->id . '/archive')
            ->assertSessionHasErrors('confirm_fallback');

        // 5. Tambah banner 2 & reorder
        $this->actingAs($admin)
            ->post('/admin/pengaturan/banner-beranda', [
                'title' => 'Banner Kedua',
                'image_mobile' => UploadedFile::fake()->createWithContent('mob2.png', $this->makePng(800, 450)),
                'image_alt' => 'Ilustrasi kedua',
                'cta_type' => 'external',
                'cta_label' => 'Panduan',
                'cta_target' => 'https://example.org/panduan',
                'status' => 'published',
            ])
            ->assertRedirect('/admin/pengaturan/banner-beranda');

        $banner2 = HomeBanner::where('id', '!=', $banner1->id)->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/pengaturan/banner-beranda/reorder', [
                'order' => [$banner2->id, $banner1->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(10, $banner2->fresh()->sort_order);
        $this->assertSame(20, $banner1->fresh()->sort_order);
        $this->assertDatabaseHas('audit_logs', ['action' => 'home_banner.reordered']);

        // 6. Arsipkan banner 1 (aman karena banner 2 masih aktif)
        $this->actingAs($admin)
            ->post('/admin/pengaturan/banner-beranda/' . $banner1->id . '/archive')
            ->assertSessionHasNoErrors();

        // 7. Arsipkan banner 2 dengan confirm_fallback=true
        $this->actingAs($admin)
            ->post('/admin/pengaturan/banner-beranda/' . $banner2->id . '/archive', [
                'confirm_fallback' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('archived', $banner2->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'home_banner.archived',
            'entity_id' => (string) $banner2->id,
        ]);

        // Wildcard '%' di search tidak mengembalikan semua banner
        $this->actingAs($admin)
            ->get('/admin/pengaturan/banner-beranda?q=%25')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/HomeBanners/Index', false)
                ->where('banners', [])
            );
    }

    private function createUserWithRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->sync([Role::where('slug', $slug)->firstOrFail()->id]);

        return $user;
    }

    private function makePng(int $width, int $height): string
    {
        $raw = str_repeat("\x00" . str_repeat("\x07\x5b\x48", $width), $height);
        $ihdr = pack('N2C5', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            . $this->pngChunk('IHDR', $ihdr)
            . $this->pngChunk('IDAT', (string) gzcompress($raw, 1))
            . $this->pngChunk('IEND', '');
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
