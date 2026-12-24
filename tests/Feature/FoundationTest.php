<?php

namespace Tests\Feature;

use App\Domain\Quran\Contracts\QuranProvider;
use App\Domain\Quran\DTOs\ProviderSourceMeta;
use App\Domain\Quran\DTOs\SurahCollection;
use App\Domain\Quran\DTOs\SurahDetail;
use App\Domain\Quran\DTOs\TafsirCollection;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_public_home_returns_ok_with_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_public_pillar_routes_render_expected_components_with_canonical_meta(): void
    {
        // Stub offline agar FoundationTest tidak memanggil API eksternal live untuk /quran.
        $this->app->instance(QuranProvider::class, new class implements QuranProvider
        {
            public function listSurahs(): SurahCollection
            {
                return new SurahCollection(
                    source: new ProviderSourceMeta(
                        provider: 'equran.id',
                        contract: 'quran-v2',
                        endpointPath: '/api/v2/surat',
                        retrievedAt: '2026-12-21T00:00:00Z',
                        attributionName: 'EQuran.id',
                        attributionUrl: 'https://equran.id',
                        cachePolicyVersion: 'conservative-test',
                        contentCacheAllowed: false,
                        offlineAllowed: false,
                    ),
                    surahs: [],
                    totalSurahs: 0,
                    totalAyahs: 0,
                );
            }

            public function getSurah(int $surahNumber): SurahDetail
            {
                throw new LogicException('Tidak dipanggil pada FoundationTest.');
            }

            public function getTafsir(int $surahNumber): ?TafsirCollection
            {
                return null;
            }
        });

        $routes = [
            ['uri' => '/', 'component' => 'Public/Home'],
            ['uri' => '/quran', 'component' => 'Public/Quran/Index'],
            ['uri' => '/belajar-al-quran', 'component' => 'Public/Learning/Index'],
            ['uri' => '/ibadah', 'component' => 'Public/Worship/Index'],
            ['uri' => '/ibadah/tasbih', 'component' => 'Public/Worship/Tasbih'],
            ['uri' => '/kebaikan', 'component' => 'Public/Dakwah/Index'],
        ];

        foreach ($routes as $item) {
            $response = $this->get($item['uri']);

            $response->assertOk();
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $response->assertHeaderMissing('X-Robots-Tag');

            $response->assertInertia(fn (Assert $page) => $page
                ->component($item['component'])
                ->has('meta.title')
                ->has('meta.description')
                ->where('meta.canonical', url($item['uri']))
            );
        }
    }

    public function test_guest_is_redirected_to_admin_login_with_no_store_and_noindex(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_admin_login_page_returns_ok_with_no_store_header(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_user_without_admin_permission_cannot_login(): void
    {
        $user = User::factory()->create([
            'email' => 'biasa@example.test',
            'password' => 'PasswordKuat123!',
            'is_active' => true,
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => $user->email,
            'password' => 'PasswordKuat123!',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.login_denied',
            'actor_user_id' => $user->id,
        ]);
    }

    public function test_inactive_super_admin_cannot_login(): void
    {
        $admin = User::factory()->create([
            'email' => 'nonaktif@example.test',
            'password' => 'PasswordKuat123!',
            'is_active' => false,
        ]);
        $admin->roles()->sync([Role::where('slug', 'super_admin')->firstOrFail()->id]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'PasswordKuat123!',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_login_is_rate_limited_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/admin/login')->post('/admin/login', [
                'email' => 'throttle@example.test',
                'password' => 'SalahPassword!',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'throttle@example.test',
            'password' => 'SalahPassword!',
        ]);

        $response->assertSessionHasErrors('email');
        $message = (string) session('errors')->first('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', $message);
    }

    public function test_authenticated_user_without_dashboard_permission_gets_403(): void
    {
        $role = Role::create([
            'name' => 'Akses Terbatas',
            'slug' => 'limited_access',
        ]);
        $role->permissions()->sync([
            Permission::where('slug', 'admin.access')->firstOrFail()->id,
        ]);

        $user = User::factory()->create([
            'email' => 'terbatas@example.test',
            'password' => 'PasswordKuat123!',
            'is_active' => true,
        ]);
        $user->roles()->sync([$role->id]);

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_super_admin_can_login_access_dashboard_and_logout(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.test',
            'password' => 'PasswordKuat123!',
            'is_active' => true,
        ]);
        $admin->roles()->sync([Role::where('slug', 'super_admin')->firstOrFail()->id]);

        $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'PasswordKuat123!',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.login',
            'actor_user_id' => $admin->id,
        ]);

        $dashboard = $this->get('/admin');
        $dashboard->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashboard->headers->get('Cache-Control'));

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'admin.logout',
            'actor_user_id' => $admin->id,
        ]);
    }
}
