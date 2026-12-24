<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SystemAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function createUserWithRole(string $roleSlug, string $email): User
    {
        $user = User::query()->create([
            'name' => ucfirst(str_replace('_', ' ', $roleSlug)),
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }

    public function test_guest_is_redirected_and_editor_is_forbidden(): void
    {
        $this->get('/admin/audit-logs')->assertRedirect('/admin/login');
        $this->get('/admin/pengguna')->assertRedirect('/admin/login');
        $this->get('/admin/pengaturan/umum')->assertRedirect('/admin/login');

        $editor = $this->createUserWithRole('editor', 'editor-6c@nurtala.test');
        $this->actingAs($editor);

        $this->get('/admin/audit-logs')->assertForbidden();
        $this->get('/admin/pengguna')->assertForbidden();
        $this->get('/admin/pengaturan/umum')->assertForbidden();
    }

    public function test_super_admin_can_view_audit_logs_and_filter(): void
    {
        $admin = $this->createUserWithRole('super_admin', 'admin-6c@nurtala.test');
        $editorRole = Role::query()->where('slug', 'editor')->firstOrFail();
        $this->actingAs($admin);

        $this->post('/admin/pengguna', [
            'name' => 'Editor Audit',
            'email' => 'editor-audit@nurtala.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_active' => true,
            'role_ids' => [$editorRole->id],
        ], ['X-Request-Id' => 'req-audit-filter'])->assertRedirect('/admin/pengguna');

        $this->get('/admin/audit-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data', 1)
                ->where('logs.data.0.request_id', 'req-audit-filter')
                ->missing('logs.data.0.ip_address')
                ->missing('logs.data.0.metadata'));

        $this->get('/admin/audit-logs?q=req-audit-filter&action=user.created&entity_type=user')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data', 1));

        $this->get('/admin/audit-logs?q=admin-6c@nurtala.test')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/AuditLogs/Index')
                ->has('logs.data', 1));
    }

    public function test_super_admin_can_manage_users_and_cannot_deactivate_self(): void
    {
        $admin = $this->createUserWithRole('super_admin', 'admin-user@nurtala.test');
        $superAdminRole = Role::query()->where('slug', 'super_admin')->firstOrFail();
        $editorRole = Role::query()->where('slug', 'editor')->firstOrFail();
        $this->actingAs($admin);

        $this->post('/admin/pengguna', [
            'name' => 'Editor Baru',
            'email' => 'editor-baru@nurtala.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'is_active' => true,
            'role_ids' => [$editorRole->id],
        ], ['X-Request-Id' => 'req-user-create'])->assertRedirect('/admin/pengguna');

        $created = User::query()->where('email', 'editor-baru@nurtala.test')->firstOrFail();
        $this->assertTrue($created->is_active);

        $createLog = AuditLog::query()->where('action', 'user.created')->where('entity_id', (string) $created->id)->firstOrFail();
        $this->assertSame($admin->id, $createLog->actor_user_id);
        $this->assertSame('req-user-create', $createLog->request_id);
        $this->assertNull($createLog->before_snapshot);
        $this->assertSame('editor-baru@nurtala.test', $createLog->after_snapshot['email'] ?? null);
        $this->assertArrayNotHasKey('password', $createLog->after_snapshot ?? []);

        $this->put("/admin/pengguna/{$created->id}", [
            'name' => 'Editor Revisi',
            'email' => 'editor-baru@nurtala.test',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => true,
            'role_ids' => [$editorRole->id],
        ], ['X-Request-Id' => 'req-user-update'])->assertRedirect('/admin/pengguna');

        $updateLog = AuditLog::query()->where('action', 'user.updated')->where('entity_id', (string) $created->id)->firstOrFail();
        $this->assertSame('Editor Baru', $updateLog->before_snapshot['name'] ?? null);
        $this->assertSame('Editor Revisi', $updateLog->after_snapshot['name'] ?? null);
        $this->assertFalse($updateLog->after_snapshot['password_changed'] ?? true);

        $this->patch("/admin/pengguna/{$created->id}/toggle-active", [], ['X-Request-Id' => 'req-user-toggle'])
            ->assertSessionHas('success');
        $this->assertFalse($created->refresh()->is_active);

        $toggleLog = AuditLog::query()->where('action', 'user.status_toggled')->where('entity_id', (string) $created->id)->firstOrFail();
        $this->assertTrue($toggleLog->before_snapshot['is_active'] ?? false);
        $this->assertFalse($toggleLog->after_snapshot['is_active'] ?? true);

        // Self-guards
        $this->patch("/admin/pengguna/{$admin->id}/toggle-active")
            ->assertSessionHas('error');
        $this->assertTrue($admin->refresh()->is_active);

        $this->put("/admin/pengguna/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_active' => true,
            'role_ids' => [$editorRole->id],
        ])->assertSessionHas('error');
        $this->assertTrue($admin->refresh()->roles()->where('roles.id', $superAdminRole->id)->exists());
    }

    public function test_super_admin_can_update_general_settings(): void
    {
        $admin = $this->createUserWithRole('super_admin', 'admin-set@nurtala.test');
        $this->actingAs($admin);

        $this->get('/admin/pengaturan/umum')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Settings/Index'));

        $this->put('/admin/pengaturan/umum', [
            'site_name' => 'NURTALA Digital',
            'site_tagline' => 'Cahaya Ilmu, Teman Ibadah.',
            'contact_email' => 'halo@nurtala.id',
            'footer_note' => 'Platform edukasi dan kebaikan.',
        ], ['X-Request-Id' => 'req-settings-update'])->assertSessionHas('success');

        $this->assertSame('NURTALA Digital', AppSetting::getValue('site_name'));
        $this->assertSame('halo@nurtala.id', AppSetting::getValue('contact_email'));

        $log = AuditLog::query()->where('action', 'settings.updated')->firstOrFail();
        $this->assertSame($admin->id, $log->actor_user_id);
        $this->assertSame('req-settings-update', $log->request_id);
        $this->assertSame('app_setting', $log->entity_type);
        $this->assertSame('NURTALA Digital', $log->after_snapshot['site_name'] ?? null);
        $this->assertContains('site_name', $log->after_snapshot['changed_keys'] ?? []);
    }
}
