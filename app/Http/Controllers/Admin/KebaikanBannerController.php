<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Domain\Dakwah\Services\YouTubeUrlHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KebaikanBannerRequest;
use App\Models\KebaikanBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class KebaikanBannerController extends Controller
{
    private const STORAGE_DIR = 'kebaikan-banners';
    private const ENTITY_TYPE = 'kebaikan_banner';

    public function __construct(
        private readonly ContentGovernanceService $governance,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');

        $query = KebaikanBanner::query()
            ->orderBy('sort_order')
            ->orderByDesc('id');

        if (in_array($status, [
            KebaikanBanner::STATUS_DRAFT,
            KebaikanBanner::STATUS_PUBLISHED,
            KebaikanBanner::STATUS_ARCHIVED,
        ], true)) {
            $query->where('status', $status);
        }

        $banners = $query->get()->map(fn (KebaikanBanner $b): array => [
            'id' => $b->id,
            'label' => $b->label,
            'title' => $b->title,
            'subtitle' => $b->subtitle,
            'image_url' => $this->governance->publicMediaUrl($b->image_path),
            'image_alt' => $b->image_alt,
            'youtube_url' => $b->youtube_url,
            'youtube_video_id' => $b->youtube_video_id,
            'sort_order' => $b->sort_order,
            'status' => $b->status,
            'starts_at' => $b->starts_at?->toIso8601String(),
            'ends_at' => $b->ends_at?->toIso8601String(),
            'updated_at' => $b->updated_at?->toIso8601String(),
        ]);

        return Inertia::render('Admin/Kebaikan/Banners/Index', [
            'banners' => $banners,
            'filters' => [
                'status' => $status,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kebaikan/Banners/Form', [
            'banner' => null,
        ]);
    }

    public function store(KebaikanBannerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $yt = YouTubeUrlHelper::normalize($data['youtube_url'] ?? null);
        $imagePath = $this->storeImage($request->file('image'));

        try {
            $banner = DB::transaction(function () use ($data, $yt, $imagePath, $request): KebaikanBanner {
                $banner = KebaikanBanner::query()->create([
                    'label' => $data['label'] ?? null,
                    'title' => $data['title'],
                    'subtitle' => $data['subtitle'] ?? null,
                    'image_path' => $imagePath,
                    'image_alt' => $data['image_alt'],
                    'youtube_url' => $yt['youtube_url'] ?? null,
                    'youtube_video_id' => $yt['youtube_video_id'] ?? null,
                    'sort_order' => (int) ($data['sort_order'] ?? 0),
                    'status' => $data['status'],
                    'starts_at' => $data['starts_at'] ?? null,
                    'ends_at' => $data['ends_at'] ?? null,
                    'created_by' => $request->user()?->id,
                    'updated_by' => $request->user()?->id,
                ]);

                $this->auditLogger->record(
                    actor: $request->user(),
                    action: 'kebaikan_banner.created',
                    entityType: self::ENTITY_TYPE,
                    entityId: $banner->id,
                    before: null,
                    after: $this->snapshot($banner),
                    request: $request,
                );

                return $banner;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($imagePath);
            throw $e;
        }

        return redirect()
            ->route('admin.kebaikan.banners.index')
            ->with('success', "Banner \"{$banner->title}\" berhasil ditambahkan.");
    }

    public function edit(KebaikanBanner $kebaikanBanner): Response
    {
        return Inertia::render('Admin/Kebaikan/Banners/Form', [
            'banner' => [
                'id' => $kebaikanBanner->id,
                'label' => $kebaikanBanner->label,
                'title' => $kebaikanBanner->title,
                'subtitle' => $kebaikanBanner->subtitle,
                'image_url' => $this->governance->publicMediaUrl($kebaikanBanner->image_path),
                'image_alt' => $kebaikanBanner->image_alt,
                'youtube_url' => $kebaikanBanner->youtube_url,
                'youtube_video_id' => $kebaikanBanner->youtube_video_id,
                'sort_order' => $kebaikanBanner->sort_order,
                'status' => $kebaikanBanner->status,
                'starts_at' => $kebaikanBanner->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $kebaikanBanner->ends_at?->format('Y-m-d\TH:i'),
            ],
        ]);
    }

    public function update(KebaikanBannerRequest $request, KebaikanBanner $kebaikanBanner): RedirectResponse
    {
        $data = $request->validated();
        $yt = YouTubeUrlHelper::normalize($data['youtube_url'] ?? null);

        $oldImagePath = $kebaikanBanner->image_path;
        $uploadedPath = $request->hasFile('image')
            ? $this->storeImage($request->file('image'))
            : null;
        $newImagePath = $uploadedPath ?? $oldImagePath;

        try {
            DB::transaction(function () use ($data, $yt, $newImagePath, $request, $kebaikanBanner): void {
                $before = $this->snapshot($kebaikanBanner);

                $kebaikanBanner->update([
                    'label' => $data['label'] ?? null,
                    'title' => $data['title'],
                    'subtitle' => $data['subtitle'] ?? null,
                    'image_path' => $newImagePath,
                    'image_alt' => $data['image_alt'],
                    'youtube_url' => $yt['youtube_url'] ?? null,
                    'youtube_video_id' => $yt['youtube_video_id'] ?? null,
                    'sort_order' => (int) ($data['sort_order'] ?? 0),
                    'status' => $data['status'],
                    'starts_at' => $data['starts_at'] ?? null,
                    'ends_at' => $data['ends_at'] ?? null,
                    'updated_by' => $request->user()?->id,
                ]);

                $this->auditLogger->record(
                    actor: $request->user(),
                    action: 'kebaikan_banner.updated',
                    entityType: self::ENTITY_TYPE,
                    entityId: $kebaikanBanner->id,
                    before: $before,
                    after: $this->snapshot($kebaikanBanner->refresh()),
                    request: $request,
                );
            });
        } catch (Throwable $e) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }
            throw $e;
        }

        if ($uploadedPath !== null && $oldImagePath && $oldImagePath !== $uploadedPath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('admin.kebaikan.banners.index')
            ->with('success', "Banner \"{$kebaikanBanner->title}\" berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, KebaikanBanner $kebaikanBanner): RedirectResponse
    {
        $nextStatus = $kebaikanBanner->status === KebaikanBanner::STATUS_PUBLISHED
            ? KebaikanBanner::STATUS_DRAFT
            : KebaikanBanner::STATUS_PUBLISHED;

        DB::transaction(function () use ($request, $kebaikanBanner, $nextStatus): void {
            $before = $this->snapshot($kebaikanBanner);

            $kebaikanBanner->update([
                'status' => $nextStatus,
                'updated_by' => $request->user()?->id,
            ]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'kebaikan_banner.status_changed',
                entityType: self::ENTITY_TYPE,
                entityId: $kebaikanBanner->id,
                before: $before,
                after: $this->snapshot($kebaikanBanner->refresh()),
                request: $request,
            );
        });

        return back()->with('success', $nextStatus === KebaikanBanner::STATUS_PUBLISHED
            ? 'Banner ditampilkan kembali.'
            : 'Banner disembunyikan dari halaman publik.');
    }

    public function destroy(Request $request, KebaikanBanner $kebaikanBanner): RedirectResponse
    {
        $imagePath = $kebaikanBanner->image_path;
        $title = $kebaikanBanner->title;

        DB::transaction(function () use ($request, $kebaikanBanner): void {
            $before = $this->snapshot($kebaikanBanner);
            $id = $kebaikanBanner->id;
            $kebaikanBanner->delete();

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'kebaikan_banner.deleted',
                entityType: self::ENTITY_TYPE,
                entityId: $id,
                before: $before,
                after: null,
                request: $request,
            );
        });

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()
            ->route('admin.kebaikan.banners.index')
            ->with('success', "Banner \"{$title}\" berhasil dihapus.");
    }

    private function storeImage(UploadedFile $file): string
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $filename = Str::uuid()->toString() . '.' . $ext;
        Storage::disk('public')->putFileAs(self::STORAGE_DIR, $file, $filename);

        return self::STORAGE_DIR . '/' . $filename;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(KebaikanBanner $banner): array
    {
        return [
            'title' => $banner->title,
            'status' => $banner->status,
            'sort_order' => $banner->sort_order,
            'image_path' => $banner->image_path,
            'youtube_video_id' => $banner->youtube_video_id,
            'starts_at' => $banner->starts_at?->toIso8601String(),
            'ends_at' => $banner->ends_at?->toIso8601String(),
        ];
    }
}
