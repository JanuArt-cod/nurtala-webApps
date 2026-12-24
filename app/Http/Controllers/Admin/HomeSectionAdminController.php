<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Domain\HomeSection\Services\HomeSectionService;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HomeSectionAdminController extends Controller
{
    public function __construct(
        private readonly HomeSectionService $homeSections,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $state = $this->homeSections->getAdminState();

        return Inertia::render('Admin/HomeSections/Index', [
            'sections' => $state['sections'],
            'isDefaultPreset' => $state['is_default'],
            'updatedAt' => $state['updated_at'],
            'pickerOptions' => $this->homeSections->getPickerOptions(),
            'iconOptions' => HomeSectionService::ALLOWED_ICONS,
            'layoutOptions' => [
                ['value' => 'cards', 'label' => 'Kartu Grid (1–3 kolom)'],
                ['value' => 'list', 'label' => 'Daftar Ringkas'],
                ['value' => 'highlight', 'label' => 'Sorotan Utama + Daftar'],
                ['value' => 'slider', 'label' => 'Slider Geser (Mobile)'],
            ],
            'sourceOptions' => [
                ['value' => 'latest_all', 'label' => 'Otomatis — Semua Kebaikan Terbaru'],
                ['value' => 'latest_articles', 'label' => 'Otomatis — Artikel Terbaru'],
                ['value' => 'latest_videos', 'label' => 'Otomatis — Video YouTube Terbaru'],
                ['value' => 'latest_hadiths', 'label' => 'Otomatis — Hadis Terverifikasi Terbaru'],
                ['value' => 'manual_pick', 'label' => 'Kurasi Manual — Pilih Artikel / Hadis'],
                ['value' => 'custom_cards', 'label' => 'Kartu Bebas / Custom'],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'sections' => ['present', 'array', 'max:' . HomeSectionService::MAX_SECTIONS],
        ]);

        $oldSections = $this->homeSections->getStoredSections();
        $normalized = $this->homeSections->validateAndNormalizeForSave((array) $request->input('sections', []));
        $encoded = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($encoded === false) {
            throw ValidationException::withMessages([
                'sections' => 'Gagal memproses konfigurasi bagian beranda.',
            ]);
        }

        if (strlen($encoded) > 60000) {
            throw ValidationException::withMessages([
                'sections' => 'Ukuran konfigurasi terlalu besar. Kurangi jumlah kartu atau ringkasan teks.',
            ]);
        }

        DB::transaction(function () use ($request, $oldSections, $normalized, $encoded): void {
            AppSetting::query()->updateOrCreate(
                ['key' => HomeSectionService::SETTING_KEY],
                [
                    'group' => HomeSectionService::SETTING_GROUP,
                    'label' => 'Konfigurasi Bagian Beranda',
                    'type' => 'json',
                    'value' => $encoded,
                    'description' => 'Susunan bagian dinamis yang ditampilkan pada halaman beranda publik.',
                    'updated_by' => $request->user()->id,
                ],
            );

            $this->auditLogger->record(
                $request->user(),
                'home_sections.updated',
                'app_setting',
                HomeSectionService::SETTING_KEY,
                ['count' => count($oldSections)],
                [
                    'count' => count($normalized),
                    'active_count' => count(array_filter($normalized, static fn (array $s): bool => (bool) $s['is_active'])),
                    'titles' => array_map(static fn (array $s): string => (string) $s['title'], $normalized),
                ],
                $request,
            );
        });

        $this->homeSections->deleteOrphanedImages($oldSections, $normalized);

        return back()->with('success', 'Konfigurasi bagian beranda berhasil disimpan dan diterapkan ke halaman utama.');
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $file = $request->file('image');
        $info = @getimagesize((string) $file->getRealPath());
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (! is_array($info) || ($info[0] ?? 0) <= 0 || ($info[1] ?? 0) <= 0 || ! isset($allowedMimes[$info['mime'] ?? ''])) {
            return response()->json([
                'message' => 'File gambar tidak valid. Gunakan gambar raster JPG, PNG, atau WEBP.',
            ], 422);
        }

        $ext = $allowedMimes[$info['mime']];
        $filename = Str::uuid()->toString() . '.' . $ext;
        $storedPath = $file->storeAs(HomeSectionService::STORAGE_DIR, $filename, 'public');

        if (! is_string($storedPath) || $storedPath === '') {
            return response()->json([
                'message' => 'Gagal menyimpan gambar ke server.',
            ], 500);
        }

        $this->auditLogger->record(
            $request->user(),
            'home_sections.image_uploaded',
            'app_setting',
            HomeSectionService::SETTING_KEY,
            null,
            ['path' => $storedPath, 'mime' => $info['mime']],
            $request,
        );

        return response()->json([
            'path' => $storedPath,
            'url' => '/storage/' . ltrim($storedPath, '/'),
        ]);
    }
}
