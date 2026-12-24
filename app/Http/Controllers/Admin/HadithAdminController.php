<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HadithAdminRequest;
use App\Models\Category;
use App\Models\Hadith;
use App\Models\SourceReference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class HadithAdminController extends Controller
{
    public function __construct(
        private readonly ContentGovernanceService $governance,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $verification = (string) $request->query('verification_status', '');
        $search = trim((string) $request->query('q', ''));

        $query = Hadith::query()
            ->with(['categories:id,name', 'sources:id,title,verification_status'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (in_array($status, [
            ContentGovernanceService::STATUS_DRAFT,
            ContentGovernanceService::STATUS_PUBLISHED,
            ContentGovernanceService::STATUS_ARCHIVED,
        ], true)) {
            $query->where('status', $status);
        }

        if (in_array($verification, [
            ContentGovernanceService::VERIFICATION_UNREVIEWED,
            ContentGovernanceService::VERIFICATION_REVIEWED,
            ContentGovernanceService::VERIFICATION_NEEDS_CORRECTION,
        ], true)) {
            $query->where('verification_status', $verification);
        }

        if ($search !== '') {
            $escaped = $this->governance->escapeLikePattern($search);
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('title', 'like', "%{$escaped}%")
                    ->orWhere('collection_name', 'like', "%{$escaped}%")
                    ->orWhere('narrator', 'like', "%{$escaped}%")
                    ->orWhere('reference_number', 'like', "%{$escaped}%")
                    ->orWhere('translation', 'like', "%{$escaped}%");
            });
        }

        $hadiths = $query->paginate(15)->withQueryString()->through(fn (Hadith $h): array => [
            'id' => $h->id,
            'title' => $h->title,
            'slug' => $h->slug,
            'collection_name' => $h->collection_name,
            'narrator' => $h->narrator,
            'reference_number' => $h->reference_number,
            'grading' => $h->grading,
            'verification_status' => $h->verification_status,
            'status' => $h->status,
            'is_featured' => $h->is_featured,
            'reviewed_sources_count' => $h->sources
                ->where('verification_status', ContentGovernanceService::VERIFICATION_REVIEWED)
                ->count(),
            'sources_count' => $h->sources->count(),
            'categories' => $h->categories->pluck('name')->values()->all(),
            'published_at' => $h->published_at?->toIso8601String(),
            'updated_at' => $h->updated_at?->toIso8601String(),
        ]);

        return Inertia::render('Admin/Kebaikan/Hadiths/Index', [
            'hadiths' => $hadiths,
            'filters' => [
                'status' => $status,
                'verification_status' => $verification,
                'q' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kebaikan/Hadiths/Form', [
            'hadith' => null,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'sources' => SourceReference::query()->orderBy('title')->get(['id', 'title', 'verification_status', 'publisher']),
        ]);
    }

    public function store(HadithAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $slugSource = trim((string) ($data['title'] ?? '')) !== ''
            ? (string) $data['title']
            : trim($data['collection_name'] . ' ' . ($data['reference_number'] ?? '') . ' ' . ($data['narrator'] ?? ''));

        $wantsPublish = $data['status'] === ContentGovernanceService::STATUS_PUBLISHED;
        $initialStatus = $wantsPublish ? ContentGovernanceService::STATUS_DRAFT : $data['status'];
        $isReviewed = $data['verification_status'] === ContentGovernanceService::VERIFICATION_REVIEWED;

        $hadith = DB::transaction(function () use ($data, $slugSource, $wantsPublish, $initialStatus, $isReviewed, $request): Hadith {
            $hadith = Hadith::query()->create([
                'author_id' => $request->user()?->id,
                'title' => $data['title'] ?? null,
                'slug' => $this->governance->generateUniqueSlug(Hadith::class, $slugSource ?: 'hadis'),
                'arabic_text' => $request->input('arabic_text'),
                'translation' => $data['translation'] ?? null,
                'transliteration' => $data['transliteration'] ?? null,
                'narrator' => $data['narrator'] ?? null,
                'collection_name' => $data['collection_name'],
                'reference_number' => $data['reference_number'] ?? null,
                'grading' => $data['grading'] ?? null,
                'verification_status' => $data['verification_status'],
                'editor_note' => $data['editor_note'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'status' => $initialStatus,
                'reviewed_by' => $isReviewed ? $request->user()?->id : null,
                'reviewed_at' => $isReviewed ? now() : null,
                'published_at' => $wantsPublish ? ($data['published_at'] ?? null) : ($data['published_at'] ?? null),
            ]);

            $hadith->categories()->sync($data['category_ids'] ?? []);
            $hadith->sources()->sync($data['source_ids'] ?? []);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'hadith.created',
                entityType: ContentGovernanceService::TYPE_HADITH,
                entityId: $hadith->id,
                before: null,
                after: $this->snapshot($hadith),
                request: $request,
            );

            if ($wantsPublish) {
                try {
                    $hadith = $this->governance->publishHadith($hadith->refresh(), $request->user(), $request);
                } catch (InvalidArgumentException $e) {
                    throw ValidationException::withMessages(['status' => $e->getMessage()]);
                }
            }

            return $hadith;
        });

        $label = $hadith->title ?: $hadith->collection_name;

        return redirect()
            ->route('admin.kebaikan.hadiths.index')
            ->with('success', "Hadis \"{$label}\" berhasil disimpan.");
    }

    public function edit(Hadith $hadith): Response
    {
        $hadith->load(['categories:id', 'sources:id']);

        return Inertia::render('Admin/Kebaikan/Hadiths/Form', [
            'hadith' => [
                'id' => $hadith->id,
                'title' => $hadith->title,
                'slug' => $hadith->slug,
                'arabic_text' => $hadith->arabic_text,
                'translation' => $hadith->translation,
                'transliteration' => $hadith->transliteration,
                'narrator' => $hadith->narrator,
                'collection_name' => $hadith->collection_name,
                'reference_number' => $hadith->reference_number,
                'grading' => $hadith->grading,
                'verification_status' => $hadith->verification_status,
                'editor_note' => $hadith->editor_note,
                'is_featured' => $hadith->is_featured,
                'status' => $hadith->status,
                'published_at' => $hadith->published_at?->format('Y-m-d\TH:i'),
                'category_ids' => $hadith->categories->pluck('id')->all(),
                'source_ids' => $hadith->sources->pluck('id')->all(),
            ],
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'sources' => SourceReference::query()->orderBy('title')->get(['id', 'title', 'verification_status', 'publisher']),
        ]);
    }

    public function update(HadithAdminRequest $request, Hadith $hadith): RedirectResponse
    {
        $data = $request->validated();
        $wasPublished = $hadith->status === ContentGovernanceService::STATUS_PUBLISHED;
        $wantsPublish = $data['status'] === ContentGovernanceService::STATUS_PUBLISHED;
        $isReviewed = $data['verification_status'] === ContentGovernanceService::VERIFICATION_REVIEWED;

        DB::transaction(function () use ($data, $wasPublished, $wantsPublish, $isReviewed, $request, $hadith): void {
            $before = $this->snapshot($hadith);

            $hadith->update([
                'title' => $data['title'] ?? null,
                'arabic_text' => $request->input('arabic_text'),
                'translation' => $data['translation'] ?? null,
                'transliteration' => $data['transliteration'] ?? null,
                'narrator' => $data['narrator'] ?? null,
                'collection_name' => $data['collection_name'],
                'reference_number' => $data['reference_number'] ?? null,
                'grading' => $data['grading'] ?? null,
                'verification_status' => $data['verification_status'],
                'editor_note' => $data['editor_note'] ?? null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'status' => ($wantsPublish && ! $wasPublished) ? ContentGovernanceService::STATUS_DRAFT : $data['status'],
                'reviewed_by' => $isReviewed ? ($hadith->reviewed_by ?? $request->user()?->id) : null,
                'reviewed_at' => $isReviewed ? ($hadith->reviewed_at ?? now()) : null,
                'published_at' => $data['published_at'] ?? $hadith->published_at,
            ]);

            $hadith->categories()->sync($data['category_ids'] ?? []);
            $hadith->sources()->sync($data['source_ids'] ?? []);

            $hadith->refresh();

            if ($wantsPublish) {
                $errors = $this->governance->validateHadithPublishability($hadith);
                if ($errors !== []) {
                    throw ValidationException::withMessages(['status' => implode(' ', $errors)]);
                }
            }

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'hadith.updated',
                entityType: ContentGovernanceService::TYPE_HADITH,
                entityId: $hadith->id,
                before: $before,
                after: $this->snapshot($hadith),
                request: $request,
            );

            if ($wantsPublish && ! $wasPublished) {
                try {
                    $this->governance->publishHadith($hadith->refresh(), $request->user(), $request);
                } catch (InvalidArgumentException $e) {
                    throw ValidationException::withMessages(['status' => $e->getMessage()]);
                }
            }
        });

        $label = $hadith->title ?: $hadith->collection_name;

        return redirect()
            ->route('admin.kebaikan.hadiths.index')
            ->with('success', "Hadis \"{$label}\" berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Hadith $hadith): RedirectResponse
    {
        if ($hadith->status === ContentGovernanceService::STATUS_PUBLISHED) {
            DB::transaction(function () use ($request, $hadith): void {
                $before = $this->snapshot($hadith);
                $hadith->update(['status' => ContentGovernanceService::STATUS_DRAFT]);

                $this->auditLogger->record(
                    actor: $request->user(),
                    action: 'hadith.status_changed',
                    entityType: ContentGovernanceService::TYPE_HADITH,
                    entityId: $hadith->id,
                    before: $before,
                    after: $this->snapshot($hadith->refresh()),
                    request: $request,
                );
            });

            return back()->with('success', 'Hadis disembunyikan dari halaman publik.');
        }

        try {
            $this->governance->publishHadith($hadith, $request->user(), $request);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Hadis berhasil diterbitkan.');
    }

    public function destroy(Request $request, Hadith $hadith): RedirectResponse
    {
        $label = $hadith->title ?: $hadith->collection_name;

        DB::transaction(function () use ($request, $hadith): void {
            $before = $this->snapshot($hadith);
            $id = $hadith->id;

            $hadith->categories()->detach();
            $hadith->sources()->detach();
            $hadith->delete();

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'hadith.deleted',
                entityType: ContentGovernanceService::TYPE_HADITH,
                entityId: $id,
                before: $before,
                after: null,
                request: $request,
            );
        });

        return redirect()
            ->route('admin.kebaikan.hadiths.index')
            ->with('success', "Hadis \"{$label}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Hadith $hadith): array
    {
        return [
            'title' => $hadith->title,
            'slug' => $hadith->slug,
            'collection_name' => $hadith->collection_name,
            'reference_number' => $hadith->reference_number,
            'verification_status' => $hadith->verification_status,
            'status' => $hadith->status,
            'is_featured' => $hadith->is_featured,
            'published_at' => $hadith->published_at?->toIso8601String(),
        ];
    }
}
