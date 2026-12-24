<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\HomeBanner\Services\HomeBannerService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeBannerRequest;
use App\Models\HomeBanner;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeBannerController extends Controller
{
    public function __construct(
        private readonly HomeBannerService $bannerService,
    ) {}

    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $query = HomeBanner::query()
            ->with(['creator:id,name', 'updater:id,name'])
            ->orderBy('sort_order')
            ->orderBy('id');

        if (in_array($status, HomeBanner::STATUSES, true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $pattern = "%{$escaped}%";
            $query->where(function ($sub) use ($pattern): void {
                $sub->where('title', 'like', $pattern)
                    ->orWhere('label', 'like', $pattern)
                    ->orWhere('subtitle', 'like', $pattern);
            });
        }

        $banners = $query->get()->map(fn (HomeBanner $banner) => $this->bannerService->mapForAdmin($banner))->values();
        $user = $request->user();

        return Inertia::render('Admin/HomeBanners/Index', [
            'banners' => $banners,
            'summary' => $this->bannerService->statusSummary(),
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
            'limits' => $this->bannerService->uploadLimits(),
            'can' => $this->permissionFlags($user),
            'meta' => [
                'title' => 'Banner Beranda — Pengaturan Sistem',
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/HomeBanners/Form', [
            'mode' => 'create',
            'banner' => [
                'id' => null,
                'label' => '',
                'title' => '',
                'subtitle' => '',
                'image_mobile_url' => null,
                'image_desktop_url' => null,
                'has_desktop_image' => false,
                'image_alt' => '',
                'focal_point_mobile' => 'center center',
                'focal_point_desktop' => 'center center',
                'cta_label' => '',
                'cta_type' => HomeBanner::CTA_NONE,
                'cta_target' => '',
                'sort_order' => ((int) HomeBanner::max('sort_order')) + 10,
                'status' => HomeBanner::STATUS_DRAFT,
                'effective_state' => 'draft',
                'is_currently_active' => false,
                'starts_at_input' => '',
                'ends_at_input' => '',
            ],
            'activeBannerCount' => $this->bannerService->statusSummary()['active'],
            'focalPointOptions' => $this->bannerService->focalPointOptions(),
            'internalRouteSuggestions' => $this->bannerService->internalRouteSuggestions(),
            'limits' => $this->bannerService->uploadLimits(),
            'can' => $this->permissionFlags($request->user()),
            'meta' => [
                'title' => 'Tambah Banner Beranda',
            ],
        ]);
    }

    public function store(HomeBannerRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $requestedStatus = (string) $validated['status'];

        if (in_array($requestedStatus, [HomeBanner::STATUS_PUBLISHED, HomeBanner::STATUS_SCHEDULED], true)) {
            if (! $user?->hasPermission('home_banners.publish')) {
                abort(403, 'Anda tidak memiliki izin untuk menerbitkan atau menjadwalkan banner.');
            }
        }

        if ($requestedStatus === HomeBanner::STATUS_ARCHIVED) {
            if (! $user?->hasPermission('home_banners.archive')) {
                abort(403, 'Anda tidak memiliki izin untuk mengarsipkan banner.');
            }
        }

        $this->bannerService->create(
            $validated,
            $user,
            $request->file('image_mobile'),
            $request->file('image_desktop'),
            $request,
        );

        return redirect()
            ->route('admin.home-banners.index')
            ->with('success', 'Banner beranda berhasil disimpan.');
    }

    public function edit(Request $request, HomeBanner $banner): Response
    {
        $banner->load(['creator:id,name', 'updater:id,name']);

        return Inertia::render('Admin/HomeBanners/Form', [
            'mode' => 'edit',
            'banner' => $this->bannerService->mapForAdmin($banner),
            'activeBannerCount' => $this->bannerService->statusSummary()['active'],
            'focalPointOptions' => $this->bannerService->focalPointOptions(),
            'internalRouteSuggestions' => $this->bannerService->internalRouteSuggestions(),
            'limits' => $this->bannerService->uploadLimits(),
            'can' => $this->permissionFlags($request->user()),
            'meta' => [
                'title' => 'Ubah Banner Beranda',
            ],
        ]);
    }

    public function update(HomeBannerRequest $request, HomeBanner $banner): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $newStatus = (string) $validated['status'];

        if ($newStatus !== $banner->status) {
            if (in_array($newStatus, [HomeBanner::STATUS_PUBLISHED, HomeBanner::STATUS_SCHEDULED], true)) {
                if (! $user?->hasPermission('home_banners.publish')) {
                    abort(403, 'Anda tidak memiliki izin untuk menerbitkan atau menjadwalkan banner.');
                }
            }

            if (
                $newStatus === HomeBanner::STATUS_ARCHIVED
                || (
                    $newStatus === HomeBanner::STATUS_DRAFT
                    && in_array($banner->status, [HomeBanner::STATUS_PUBLISHED, HomeBanner::STATUS_SCHEDULED], true)
                )
            ) {
                if (! $user?->hasPermission('home_banners.archive')) {
                    abort(403, 'Anda tidak memiliki izin untuk menonaktifkan atau mengarsipkan banner.');
                }
            }
        }

        $this->bannerService->update(
            $banner,
            $validated,
            $user,
            $request->file('image_mobile'),
            $request->file('image_desktop'),
            $request->boolean('remove_desktop_image'),
            $request->boolean('confirm_fallback'),
            $request,
        );

        return redirect()
            ->route('admin.home-banners.index')
            ->with('success', 'Perubahan banner beranda berhasil disimpan.');
    }

    public function publish(Request $request, HomeBanner $banner): RedirectResponse
    {
        $this->bannerService->publish($banner, $request->user(), $request);

        return back()->with('success', 'Banner beranda berhasil diterbitkan.');
    }

    public function archive(Request $request, HomeBanner $banner): RedirectResponse
    {
        $this->bannerService->archive(
            $banner,
            $request->user(),
            $request->boolean('confirm_fallback'),
            $request,
        );

        return back()->with('success', 'Banner beranda berhasil diarsipkan.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['required', 'integer', 'min:1'],
        ]);

        $this->bannerService->reorder($data['order'], $request->user(), $request);

        return back()->with('success', 'Urutan banner beranda berhasil diperbarui.');
    }

    /**
     * @return array{view: bool, create: bool, update: bool, publish: bool, archive: bool}
     */
    private function permissionFlags(?User $user): array
    {
        return [
            'view' => $user?->hasPermission('home_banners.view') ?? false,
            'create' => $user?->hasPermission('home_banners.create') ?? false,
            'update' => $user?->hasPermission('home_banners.update') ?? false,
            'publish' => $user?->hasPermission('home_banners.publish') ?? false,
            'archive' => $user?->hasPermission('home_banners.archive') ?? false,
        ];
    }
}
