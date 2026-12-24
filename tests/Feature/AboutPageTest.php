<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\About\Services\AboutPageService;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AboutPageTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleSlug): User
    {
        $this->seed(RbacSeeder::class);

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_public_about_page_renders_defaults_with_canonical_meta(): void
    {
        $this->get('/tentang')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/About/Show')
                ->where('meta.canonical', route('about.show'))
                ->where('about.page_title', 'Tentang NURTALA')
                ->has('about.sources', 5)
            );
    }

    public function test_legacy_about_url_redirects_permanently_to_tentang(): void
    {
        $this->get('/about')
            ->assertStatus(301)
            ->assertRedirect(route('about.show'));
    }

    public function test_sitemap_includes_tentang_url(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('about.show'), false);
    }

    public function test_guest_and_editor_cannot_access_or_update_about_settings(): void
    {
        $this->get('/admin/pengaturan/tentang')
            ->assertRedirect(route('admin.login'));

        $this->put('/admin/pengaturan/tentang', ['page_title' => 'Test'])
            ->assertRedirect(route('admin.login'));

        $editor = $this->createUserWithRole('editor');
        $this->actingAs($editor);

        $this->get('/admin/pengaturan/tentang')->assertForbidden();
        $this->put('/admin/pengaturan/tentang', [
            'page_title' => 'Ubah',
            'description' => 'Deskripsi uji',
            'privacy_title' => 'Privasi',
            'privacy_body' => 'Isi privasi',
        ])->assertForbidden();
    }

    public function test_super_admin_can_update_about_page_and_records_audit_log(): void
    {
        $admin = $this->createUserWithRole('super_admin');
        $this->actingAs($admin);

        $this->get('/admin/pengaturan/tentang')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/About/Index'));

        $this->put('/admin/pengaturan/tentang', [
            'page_title' => 'Tentang Aplikasi Kami',
            'subtitle' => 'Subjudul baru',
            'description' => "Paragraf pertama.\nParagraf kedua.",
            'vision' => 'Visi uji',
            'missions' => ['Misi satu', '  ', 'Misi dua'],
            'sources' => [
                [
                    'category' => "Al-Qur'an",
                    'name' => 'EQuran.id',
                    'url' => 'https://equran.id',
                    'note' => 'Atribusi resmi.',
                ],
            ],
            'privacy_title' => 'Privasi Perangkat',
            'privacy_body' => 'Data tersimpan di browser.',
            'disclaimer_body' => 'Catatan penting.',
            'maintainer_name' => 'Tim Uji',
            'contact_email' => 'kontak@contoh.test',
            'contact_links' => [
                ['label' => 'Website', 'url' => 'https://contoh.test'],
            ],
            'meta_title' => 'Tentang Kami — NURTALA',
            'meta_description' => 'Deskripsi SEO halaman tentang.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('app_settings', [
            'key' => AboutPageService::SETTING_KEY,
            'group' => 'about',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'about_page.updated',
            'entity_type' => 'app_setting',
            'entity_id' => AboutPageService::SETTING_KEY,
            'actor_user_id' => $admin->id,
        ]);

        $this->get('/tentang')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('about.page_title', 'Tentang Aplikasi Kami')
                ->where('about.contact_email', 'kontak@contoh.test')
                ->has('about.missions', 2)
                ->has('about.sources', 1)
                ->has('about.contact_links', 1)
                ->where('meta.title', 'Tentang Kami — NURTALA')
            );
    }

    public function test_update_rejects_unsafe_urls_and_invalid_email(): void
    {
        $admin = $this->createUserWithRole('super_admin');
        $this->actingAs($admin);

        $this->put('/admin/pengaturan/tentang', [
            'page_title' => 'Tentang',
            'description' => 'Deskripsi',
            'privacy_title' => 'Privasi',
            'privacy_body' => 'Isi',
            'contact_email' => 'bukan-email',
            'sources' => [
                ['category' => 'Quran', 'name' => 'HTTP', 'url' => 'http://equran.id', 'note' => ''],
                ['category' => 'Doa', 'name' => 'JS', 'url' => 'javascript:alert(1)', 'note' => ''],
            ],
            'contact_links' => [
                ['label' => 'Buruk', 'url' => 'data:text/html,<script>alert(1)</script>'],
            ],
        ])->assertSessionHasErrors([
            'contact_email',
            'sources.0.url',
            'sources.1.url',
            'contact_links.0.url',
        ]);

        $this->assertSame(0, AuditLog::query()->where('action', 'about_page.updated')->count());
    }

    public function test_public_about_falls_back_to_general_settings_contact_email(): void
    {
        AppSetting::query()->create([
            'key' => 'contact_email',
            'group' => 'contact',
            'label' => 'Email Kontak',
            'value' => 'umum@contoh.test',
            'type' => 'email',
        ]);

        $this->get('/tentang')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('about.contact_email', 'umum@contoh.test')
            );
    }
}