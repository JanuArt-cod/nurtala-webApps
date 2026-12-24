<?php

namespace App\Http\Controllers\Admin;

use App\Domain\HomeBanner\Services\HomeBannerService;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(HomeBannerService $bannerService): Response
    {
        $bannerSummary = $bannerService->statusSummary();

        // Hitung data konten nyata dari database secara aman
        $articleCount = $this->safeCount(\App\Models\Article::class, 'articles');
        $articlePublished = $this->safePublishedCount(\App\Models\Article::class, 'articles');

        $hadithCount = $this->safeCount(\App\Models\Hadith::class, 'hadiths');
        $hadithPublished = $this->safePublishedCount(\App\Models\Hadith::class, 'hadiths');

        $kebaikanBannerCount = $this->safeCount(\App\Models\KebaikanBanner::class, 'kebaikan_banners');
        $homeBannerCount = $this->safeCount(\App\Models\HomeBanner::class, 'home_banners');

        $categoryCount = $this->safeCount(\App\Models\Category::class, 'categories');
        $tagCount = $this->safeCount(\App\Models\Tag::class, 'tags');
        $sourceCount = $this->safeCount(\App\Models\SourceReference::class, 'source_references');

        // KPI Utama (Akses & Sistem)
        $stats = [
            ['label' => 'Admin Aktif', 'value' => User::where('is_active', true)->count(), 'note' => 'Akun aktif di database'],
            ['label' => 'Peran RBAC', 'value' => Role::count(), 'note' => 'Struktur peran aktif'],
            ['label' => 'Permission', 'value' => Permission::count(), 'note' => 'Deny-by-default aktif'],
            ['label' => 'Audit Log', 'value' => AuditLog::count(), 'note' => 'Append-only tercatat'],
        ];

        // Ringkasan Konten Aktual
        $contentStats = [
            [
                'label' => 'Artikel & Video',
                'value' => $articleCount,
                'note' => "{$articlePublished} tayang publik",
            ],
            [
                'label' => 'Hadis',
                'value' => $hadithCount,
                'note' => "{$hadithPublished} tayang publik",
            ],
            [
                'label' => 'Banner Kebaikan',
                'value' => $kebaikanBannerCount,
                'note' => 'Sorotan Berbagi Kebaikan',
            ],
            [
                'label' => 'Banner Beranda',
                'value' => $homeBannerCount,
                'note' => $bannerSummary['using_fallback'] ? 'Fallback aktif' : $bannerSummary['active'].' aktif tayang',
            ],
            [
                'label' => 'Kategori & Tag',
                'value' => $categoryCount + $tagCount,
                'note' => "{$categoryCount} kategori · {$tagCount} tag",
            ],
            [
                'label' => 'Sumber Referensi',
                'value' => $sourceCount,
                'note' => 'Rujukan konten dakwah',
            ],
        ];

        $recentLogs = AuditLog::with('actor:id,name,email')
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'entity' => trim($log->entity_type.($log->entity_id ? ' #'.$log->entity_id : '')),
                'actor' => $log->actor?->name ?? 'Sistem',
                'created_at' => $log->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
            ]);

        $systemChecks = [
            ['name' => 'Autentikasi & RBAC Admin', 'status' => 'active', 'label' => 'Aktif'],
            ['name' => 'Audit Log Append-Only', 'status' => 'active', 'label' => 'Aktif'],
            ['name' => 'Integrasi EQuran.id API v2', 'status' => 'active', 'label' => 'Aktif'],
            [
                'name' => 'Banner Beranda Dinamis',
                'status' => $bannerSummary['using_fallback'] ? 'pending' : 'active',
                'label' => $bannerSummary['using_fallback'] ? 'Fallback Aktif' : $bannerSummary['active'].' Aktif',
            ],
            ['name' => "Al-Qur'an Digital & Belajar", 'status' => 'active', 'label' => 'Aktif'],
            ['name' => 'Ibadah Harian & Tasbih', 'status' => 'active', 'label' => 'Aktif'],
            ['name' => 'Berbagi Kebaikan (CMS)', 'status' => 'active', 'label' => 'Aktif'],
            ['name' => 'Pengaturan Beranda & Umum', 'status' => 'active', 'label' => 'Aktif'],
            ['name' => 'Dataset & Font Mushaf MSI', 'status' => 'pending', 'label' => 'Pending P-006/P-007'],
        ];

        return Inertia::render('Admin/Dashboard', [
            'stats' => $stats,
            'contentStats' => $contentStats,
            'recentLogs' => $recentLogs,
            'systemChecks' => $systemChecks,
            'meta' => [
                'title' => 'Ringkasan Panel Admin',
            ],
        ]);
    }

    private function safeCount(string $modelClass, string $table): int
    {
        if (!class_exists($modelClass) || !Schema::hasTable($table)) {
            return 0;
        }

        return (int) $modelClass::query()->count();
    }

    private function safePublishedCount(string $modelClass, string $table): int
    {
        if (!class_exists($modelClass) || !Schema::hasTable($table) || !Schema::hasColumn($table, 'status')) {
            return 0;
        }

        return (int) $modelClass::query()->where('status', 'published')->count();
    }
}
