<?php

use App\Http\Controllers\Admin\AboutAdminController;
use App\Http\Controllers\Admin\ArticleAdminController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HadithAdminController;
use App\Http\Controllers\Admin\HomeBannerController;
use App\Http\Controllers\Admin\HomeSectionAdminController;
use App\Http\Controllers\Admin\KebaikanBannerController;
use App\Http\Controllers\Admin\SettingAdminController;
use App\Http\Controllers\Admin\SourceReferenceAdminController;
use App\Http\Controllers\Admin\TagAdminController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Public\AboutController;
use App\Http\Controllers\Public\DakwahController;
use App\Http\Controllers\Public\LearningController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\QuranController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Public\WorshipController;
use Illuminate\Support\Facades\Route;

// Route publik kanonik 5 pilar (SEO_SPEC.md §2)
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/robots.txt', [SeoController::class, 'robots'])
    ->middleware('throttle:60,1')
    ->name('seo.robots');

Route::get('/tentang', [AboutController::class, 'show'])->name('about.show');
Route::get('/about', fn () => redirect()->route('about.show', [], 301));

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])
    ->middleware('throttle:30,1')
    ->name('seo.sitemap');

Route::get('/quran', [QuranController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('quran.index');
Route::get('/quran/surah/{slug}', [QuranController::class, 'show'])
    ->where('slug', '[A-Za-z0-9-]+')
    ->middleware('throttle:60,1')
    ->name('quran.show');
Route::get('/quran/surah/{slug}/tafsir', [QuranController::class, 'tafsir'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:30,1')
    ->name('quran.tafsir');

// Pilar 2 — Pembelajaran Al-Qur'an (progres personal disimpan lokal di IndexedDB)
Route::get('/belajar-al-quran', [LearningController::class, 'index'])->name('learning.index');
Route::get('/belajar-al-quran/surat', [LearningController::class, 'surahs'])
    ->middleware('throttle:30,1')
    ->name('learning.surahs');
Route::get('/belajar-al-quran/surah/{slug}', [LearningController::class, 'surah'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:30,1')
    ->name('learning.surah');

// Pilar 3 — Ibadah Harian (data eksternal real-time dengan kebijakan konservatif no-store)
Route::get('/ibadah', [WorshipController::class, 'index'])->name('worship.index');
Route::get('/ibadah/waktu-salat', [WorshipController::class, 'prayerTimes'])->name('worship.prayer-times');
Route::get('/ibadah/tasbih', [WorshipController::class, 'tasbih'])->name('worship.tasbih');
Route::get('/ibadah/wilayah/provinsi', [WorshipController::class, 'provinces'])
    ->middleware('throttle:30,1')
    ->name('worship.regions.provinces');
Route::get('/ibadah/wilayah/kabkota', [WorshipController::class, 'regencies'])
    ->middleware('throttle:30,1')
    ->name('worship.regions.regencies');
Route::get('/ibadah/jadwal-salat', [WorshipController::class, 'schedule'])
    ->middleware('throttle:30,1')
    ->name('worship.schedule');
Route::get('/ibadah/imsakiyah/provinsi', [WorshipController::class, 'imsakiyahProvinces'])
    ->middleware('throttle:30,1')
    ->name('worship.imsakiyah.provinces');
Route::get('/ibadah/imsakiyah/kabkota', [WorshipController::class, 'imsakiyahRegencies'])
    ->middleware('throttle:30,1')
    ->name('worship.imsakiyah.regencies');
Route::get('/ibadah/imsakiyah', [WorshipController::class, 'imsakiyah'])
    ->middleware('throttle:30,1')
    ->name('worship.imsakiyah');
Route::get('/ibadah/doa', [WorshipController::class, 'duas'])
    ->middleware('throttle:30,1')
    ->name('worship.duas.index');
Route::get('/ibadah/doa/{id}', [WorshipController::class, 'duaDetail'])
    ->whereNumber('id')
    ->middleware('throttle:30,1')
    ->name('worship.duas.show');
// Pilar 4 — Berbagi Kebaikan (Artikel, Hadis, Video YouTube)
Route::get('/kebaikan', [DakwahController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('kebaikan.index');
Route::get('/kebaikan/data', [DakwahController::class, 'data'])
    ->middleware('throttle:60,1')
    ->name('kebaikan.data');
Route::get('/kebaikan/artikel', [DakwahController::class, 'articles'])
    ->middleware('throttle:60,1')
    ->name('kebaikan.articles.index');
Route::get('/kebaikan/artikel/{slug}', [DakwahController::class, 'article'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:60,1')
    ->name('kebaikan.articles.show');
Route::get('/kebaikan/hadis', [DakwahController::class, 'hadiths'])
    ->middleware('throttle:60,1')
    ->name('kebaikan.hadiths.index');
Route::get('/kebaikan/hadis/{slug}', [DakwahController::class, 'hadith'])
    ->where('slug', '[a-z0-9-]+')
    ->middleware('throttle:60,1')
    ->name('kebaikan.hadiths.show');
Route::get('/kebaikan/video', [DakwahController::class, 'videos'])
    ->middleware('throttle:60,1')
    ->name('kebaikan.videos.index');

// Redirect 301 dari URL lama /dakwah ke /kebaikan
Route::redirect('/dakwah', '/kebaikan', 301);
Route::get('/dakwah/artikel/{slug}', fn (string $slug) => redirect()->route('kebaikan.articles.show', ['slug' => $slug], 301))
    ->where('slug', '[a-z0-9-]+');
Route::get('/dakwah/hadis/{slug}', fn (string $slug) => redirect()->route('kebaikan.hadiths.show', ['slug' => $slug], 301))
    ->where('slug', '[a-z0-9-]+');
Route::get('/dakwah/kajian/{slug}', fn () => abort(404))
    ->where('slug', '[a-z0-9-]+');

// Autentikasi & dashboard Panel Admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'admin.access'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // Fase 6A — Pengaturan Sistem -> Banner Beranda Dinamis
        Route::prefix('pengaturan/banner-beranda')->name('home-banners.')->group(function () {
            Route::get('/', [HomeBannerController::class, 'index'])
                ->middleware('permission:home_banners.view')
                ->name('index');
            Route::get('/tambah', [HomeBannerController::class, 'create'])
                ->middleware('permission:home_banners.create')
                ->name('create');
            Route::post('/', [HomeBannerController::class, 'store'])
                ->middleware('permission:home_banners.create')
                ->name('store');
            Route::post('/reorder', [HomeBannerController::class, 'reorder'])
                ->middleware('permission:home_banners.update')
                ->name('reorder');
            Route::get('/{banner}/edit', [HomeBannerController::class, 'edit'])
                ->whereNumber('banner')
                ->middleware('permission:home_banners.update')
                ->name('edit');
            Route::match(['put', 'post'], '/{banner}', [HomeBannerController::class, 'update'])
                ->whereNumber('banner')
                ->middleware('permission:home_banners.update')
                ->name('update');
            Route::post('/{banner}/publish', [HomeBannerController::class, 'publish'])
                ->whereNumber('banner')
                ->middleware('permission:home_banners.publish')
                ->name('publish');
            Route::post('/{banner}/archive', [HomeBannerController::class, 'archive'])
                ->whereNumber('banner')
                ->middleware('permission:home_banners.archive')
                ->name('archive');
        });

        // Fase 6C — Audit Log, Manajemen Pengguna/RBAC & Pengaturan Sistem
        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit_logs.view')
            ->name('audit-logs.index');

        Route::middleware('permission:users.manage')->prefix('pengguna')->name('users.')->group(function () {
            Route::get('/', [UserAdminController::class, 'index'])->name('index');
            Route::get('/tambah', [UserAdminController::class, 'create'])->name('create');
            Route::post('/', [UserAdminController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [UserAdminController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserAdminController::class, 'update'])->name('update');
            Route::patch('/{user}/toggle-active', [UserAdminController::class, 'toggleActive'])->name('toggle-active');
        });

        Route::middleware('permission:settings.manage')->prefix('pengaturan/umum')->name('settings.')->group(function () {
            Route::get('/', [SettingAdminController::class, 'index'])->name('index');
            Route::put('/', [SettingAdminController::class, 'update'])->name('update');
        });

        // Pengaturan Bagian Beranda Dinamis (Home Section Builder)
        Route::middleware('permission:settings.manage')
            ->prefix('pengaturan/beranda')
            ->name('home-sections.')
            ->group(function () {
                Route::get('/', [HomeSectionAdminController::class, 'index'])->name('index');
                Route::put('/', [HomeSectionAdminController::class, 'update'])->name('update');
                Route::post('/upload-image', [HomeSectionAdminController::class, 'uploadImage'])->name('upload-image');
            });

        // Fase 6B — Panel Admin Kebaikan (RBAC per sub-modul)
        Route::prefix('kebaikan')->name('kebaikan.')->group(function () {
            Route::middleware('permission:articles.manage')->group(function () {
                Route::prefix('banners')->name('banners.')->group(function () {
                    Route::get('/', [KebaikanBannerController::class, 'index'])->name('index');
                    Route::get('/tambah', [KebaikanBannerController::class, 'create'])->name('create');
                    Route::post('/', [KebaikanBannerController::class, 'store'])->name('store');
                    Route::get('/{kebaikanBanner}/edit', [KebaikanBannerController::class, 'edit'])->name('edit');
                    Route::put('/{kebaikanBanner}', [KebaikanBannerController::class, 'update'])->name('update');
                    Route::patch('/{kebaikanBanner}/toggle-status', [KebaikanBannerController::class, 'toggleStatus'])->name('toggle-status');
                    Route::delete('/{kebaikanBanner}', [KebaikanBannerController::class, 'destroy'])->name('destroy');
                });

                Route::prefix('articles')->name('articles.')->group(function () {
                    Route::get('/', [ArticleAdminController::class, 'index'])->name('index');
                    Route::get('/tambah', [ArticleAdminController::class, 'create'])->name('create');
                    Route::post('/', [ArticleAdminController::class, 'store'])->name('store');
                    Route::get('/{article}/edit', [ArticleAdminController::class, 'edit'])->name('edit');
                    Route::put('/{article}', [ArticleAdminController::class, 'update'])->name('update');
                    Route::patch('/{article}/toggle-status', [ArticleAdminController::class, 'toggleStatus'])->name('toggle-status');
                    Route::delete('/{article}', [ArticleAdminController::class, 'destroy'])->name('destroy');
                });
            });

            Route::prefix('hadiths')
                ->name('hadiths.')
                ->middleware('permission:hadiths.manage')
                ->group(function () {
                    Route::get('/', [HadithAdminController::class, 'index'])->name('index');
                    Route::get('/tambah', [HadithAdminController::class, 'create'])->name('create');
                    Route::post('/', [HadithAdminController::class, 'store'])->name('store');
                    Route::get('/{hadith}/edit', [HadithAdminController::class, 'edit'])->name('edit');
                    Route::put('/{hadith}', [HadithAdminController::class, 'update'])->name('update');
                    Route::patch('/{hadith}/toggle-status', [HadithAdminController::class, 'toggleStatus'])->name('toggle-status');
                    Route::delete('/{hadith}', [HadithAdminController::class, 'destroy'])->name('destroy');
                });

            Route::middleware('permission:taxonomy.manage')->group(function () {
                Route::prefix('categories')->name('categories.')->group(function () {
                    Route::get('/', [CategoryAdminController::class, 'index'])->name('index');
                    Route::get('/tambah', [CategoryAdminController::class, 'create'])->name('create');
                    Route::post('/', [CategoryAdminController::class, 'store'])->name('store');
                    Route::get('/{category}/edit', [CategoryAdminController::class, 'edit'])->name('edit');
                    Route::put('/{category}', [CategoryAdminController::class, 'update'])->name('update');
                    Route::delete('/{category}', [CategoryAdminController::class, 'destroy'])->name('destroy');
                });

                Route::prefix('tags')->name('tags.')->group(function () {
                    Route::get('/', [TagAdminController::class, 'index'])->name('index');
                    Route::get('/tambah', [TagAdminController::class, 'create'])->name('create');
                    Route::post('/', [TagAdminController::class, 'store'])->name('store');
                    Route::get('/{tag}/edit', [TagAdminController::class, 'edit'])->name('edit');
                    Route::put('/{tag}', [TagAdminController::class, 'update'])->name('update');
                    Route::delete('/{tag}', [TagAdminController::class, 'destroy'])->name('destroy');
                });
            });

            Route::prefix('sources')
                ->name('sources.')
                ->middleware('permission:sources.manage')
                ->group(function () {
                    Route::get('/', [SourceReferenceAdminController::class, 'index'])->name('index');
                    Route::get('/tambah', [SourceReferenceAdminController::class, 'create'])->name('create');
                    Route::post('/', [SourceReferenceAdminController::class, 'store'])->name('store');
                    Route::get('/{source}/edit', [SourceReferenceAdminController::class, 'edit'])->name('edit');
                    Route::put('/{source}', [SourceReferenceAdminController::class, 'update'])->name('update');
                    Route::delete('/{source}', [SourceReferenceAdminController::class, 'destroy'])->name('destroy');
                });
        });
        Route::middleware('permission:settings.manage')
            ->prefix('pengaturan/tentang')
            ->name('about-page.')
            ->group(function () {
                Route::get('/', [AboutAdminController::class, 'index'])->name('index');
                Route::put('/', [AboutAdminController::class, 'update'])->name('update');
            });
    });
});