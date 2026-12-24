<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\HomeBanner\Services\HomeBannerService;
use App\Models\HomeBanner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomeBannerPublicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_format_display_returns_null_when_date_is_null(): void
    {
        $service = app(HomeBannerService::class);
        $this->assertNull($service->formatDisplay(null));
        $this->assertStringEndsWith(' WIB', (string) $service->formatDisplay(now()));
    }

    public function test_public_home_displays_only_active_ordered_banners_and_safe_ctas(): void
    {
        // Kondisi kosong -> fallback
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('banners', [])
                ->where('bannerLoadFailed', false)
            );

        $second = HomeBanner::create([
            'label' => 'Info',
            'title' => 'Banner Kedua',
            'subtitle' => 'Subjudul 2',
            'image_mobile_path' => 'home-banners/test-two.png',
            'image_alt' => 'Gambar dua',
            'cta_type' => 'external',
            'cta_label' => 'Kunjungi',
            'cta_target' => 'https://example.org/aman',
            'sort_order' => 20,
            'status' => 'published',
        ]);

        $first = HomeBanner::create([
            'label' => 'Utama',
            'title' => 'Banner Pertama',
            'image_mobile_path' => 'home-banners/test-one.png',
            'image_desktop_path' => 'home-banners/test-one-desktop.png',
            'image_alt' => 'Gambar satu',
            'cta_type' => 'internal',
            'cta_label' => 'Buka Quran',
            'cta_target' => '/quran',
            'sort_order' => 10,
            'status' => 'scheduled',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
        ]);

        // Data CTA berbahaya yang sengaja dimasukkan langsung ke DB harus dinetralkan
        DB::table('home_banners')->where('id', $second->id)->update([
            'cta_target' => 'javascript:alert(1)',
        ]);

        // Banner yang tidak boleh tampil
        HomeBanner::create(['title' => 'Draft', 'image_mobile_path' => 'home-banners/d.png', 'image_alt' => 'd', 'status' => 'draft']);
        HomeBanner::create(['title' => 'Arsip', 'image_mobile_path' => 'home-banners/a.png', 'image_alt' => 'a', 'status' => 'archived']);
        HomeBanner::create(['title' => 'Belum Mulai', 'image_mobile_path' => 'home-banners/f.png', 'image_alt' => 'f', 'status' => 'scheduled', 'starts_at' => now()->addHour()]);
        HomeBanner::create(['title' => 'Expired', 'image_mobile_path' => 'home-banners/e.png', 'image_alt' => 'e', 'status' => 'published', 'ends_at' => now()->subMinute()]);

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('bannerLoadFailed', false)
                ->has('banners', 2)
                ->where('banners.0.id', $first->id)
                ->where('banners.0.cta.target', '/quran')
                ->where('banners.1.id', $second->id)
                ->where('banners.1.cta', null)
            );
    }

    public function test_admin_dashboard_reflects_live_home_banner_status(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->roles()->sync([Role::where('slug', 'super_admin')->firstOrFail()->id]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard', false)
                ->where('systemChecks.3.label', 'Fallback Aktif')
            );

        HomeBanner::create([
            'title' => 'Aktif Satu',
            'image_mobile_path' => 'home-banners/aktif.png',
            'image_alt' => 'Gambar aktif',
            'status' => 'published',
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard', false)
                ->where('systemChecks.3.status', 'active')
                ->where('systemChecks.3.label', '1 Aktif')
            );
    }
}
