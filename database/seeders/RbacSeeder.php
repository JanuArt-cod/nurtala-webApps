<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // Struktur awal PROPOSED (P-010: dapat disesuaikan setelah kebijakan role final disetujui)
        $permissions = [
            ['slug' => 'admin.access', 'name' => 'Akses Panel Admin', 'module' => 'admin'],
            ['slug' => 'dashboard.view', 'name' => 'Lihat Dashboard', 'module' => 'dashboard'],
            ['slug' => 'articles.manage', 'name' => 'Kelola Artikel', 'module' => 'dakwah'],
            ['slug' => 'hadiths.manage', 'name' => 'Kelola Hadis', 'module' => 'dakwah'],
            ['slug' => 'study_events.manage', 'name' => 'Kelola Kajian', 'module' => 'dakwah'],
            ['slug' => 'taxonomy.manage', 'name' => 'Kelola Kategori & Tag', 'module' => 'dakwah'],
            ['slug' => 'sources.manage', 'name' => 'Kelola Sumber Referensi', 'module' => 'governance'],
            ['slug' => 'home_banners.view', 'name' => 'Lihat Banner Beranda', 'module' => 'home_banners'],
            ['slug' => 'home_banners.create', 'name' => 'Buat Banner Beranda', 'module' => 'home_banners'],
            ['slug' => 'home_banners.update', 'name' => 'Ubah Banner Beranda', 'module' => 'home_banners'],
            ['slug' => 'home_banners.publish', 'name' => 'Terbitkan Banner Beranda', 'module' => 'home_banners'],
            ['slug' => 'home_banners.archive', 'name' => 'Arsipkan Banner Beranda', 'module' => 'home_banners'],
            ['slug' => 'settings.manage', 'name' => 'Kelola Pengaturan Sistem', 'module' => 'settings'],
            ['slug' => 'users.manage', 'name' => 'Kelola Pengguna & RBAC', 'module' => 'users'],
            ['slug' => 'audit_logs.view', 'name' => 'Lihat Audit Log', 'module' => 'audit'],
        ];

        $permissionIds = [];
        foreach ($permissions as $item) {
            $permission = Permission::updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'module' => $item['module']]
            );
            $permissionIds[$item['slug']] = $permission->id;
        }

        $superAdmin = Role::updateOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'description' => 'Akses penuh manajemen NURTALA (PROPOSED P-010).']
        );
        $superAdmin->permissions()->sync(array_values($permissionIds));

        $editor = Role::updateOrCreate(
            ['slug' => 'editor'],
            ['name' => 'Editor Konten', 'description' => 'Pengelolaan konten dakwah dan sumber (PROPOSED P-010).']
        );
        $editor->permissions()->sync([
            $permissionIds['admin.access'],
            $permissionIds['dashboard.view'],
            $permissionIds['articles.manage'],
            $permissionIds['hadiths.manage'],
            $permissionIds['study_events.manage'],
            $permissionIds['taxonomy.manage'],
            $permissionIds['sources.manage'],
            $permissionIds['home_banners.view'],
        ]);
    }
}