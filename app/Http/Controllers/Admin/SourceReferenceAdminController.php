<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SourceReferenceAdminRequest;
use App\Models\SourceReference;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SourceReferenceAdminController extends Controller
{
    private const ENTITY_TYPE = 'source_reference';

    public function __construct(
        private readonly ContentGovernanceService $governance,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $verification = (string) $request->query('verification_status', '');
        $search = trim((string) $request->query('q', ''));

        $query = SourceReference::query()
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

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
                    ->orWhere('publisher', 'like', "%{$escaped}%")
                    ->orWhere('author', 'like', "%{$escaped}%")
                    ->orWhere('identifier', 'like', "%{$escaped}%");
            });
        }

        $sources = $query->paginate(15)->withQueryString()->through(fn (SourceReference $s): array => [
            'id' => $s->id,
            'title' => $s->title,
            'publisher' => $s->publisher,
            'author' => $s->author,
            'source_type' => $s->source_type,
            'url' => $s->url,
            'identifier' => $s->identifier,
            'verification_status' => $s->verification_status,
            'linked_count' => DB::table('content_source')
                ->where('source_reference_id', $s->id)
                ->count(),
            'updated_at' => $s->updated_at?->toIso8601String(),
        ]);

        return Inertia::render('Admin/Kebaikan/Sources/Index', [
            'sources' => $sources,
            'filters' => [
                'verification_status' => $verification,
                'q' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kebaikan/Sources/Form', [
            'source' => null,
        ]);
    }

    public function store(SourceReferenceAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isReviewed = $data['verification_status'] === ContentGovernanceService::VERIFICATION_REVIEWED;

        $source = DB::transaction(function () use ($data, $isReviewed, $request): SourceReference {
            $source = SourceReference::query()->create([
                'title' => $data['title'],
                'publisher' => $data['publisher'] ?? null,
                'author' => $data['author'] ?? null,
                'source_type' => $data['source_type'],
                'url' => $data['url'] ?? null,
                'identifier' => $data['identifier'] ?? null,
                'accessed_at' => $data['accessed_at'] ?? null,
                'license_note' => $data['license_note'] ?? null,
                'attribution_text' => $data['attribution_text'] ?? null,
                'verification_status' => $data['verification_status'],
                'verified_by' => $isReviewed ? $request->user()?->id : null,
                'verified_at' => $isReviewed ? now() : null,
            ]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'source_reference.created',
                entityType: self::ENTITY_TYPE,
                entityId: $source->id,
                before: null,
                after: $this->snapshot($source),
                request: $request,
            );

            return $source;
        });

        return redirect()
            ->route('admin.kebaikan.sources.index')
            ->with('success', "Sumber referensi \"{$source->title}\" berhasil ditambahkan.");
    }

    public function edit(SourceReference $source): Response
    {
        return Inertia::render('Admin/Kebaikan/Sources/Form', [
            'source' => [
                'id' => $source->id,
                'title' => $source->title,
                'publisher' => $source->publisher,
                'author' => $source->author,
                'source_type' => $source->source_type,
                'url' => $source->url,
                'identifier' => $source->identifier,
                'accessed_at' => $source->accessed_at?->format('Y-m-d'),
                'license_note' => $source->license_note,
                'attribution_text' => $source->attribution_text,
                'verification_status' => $source->verification_status,
            ],
        ]);
    }

    public function update(SourceReferenceAdminRequest $request, SourceReference $source): RedirectResponse
    {
        $data = $request->validated();
        $isReviewed = $data['verification_status'] === ContentGovernanceService::VERIFICATION_REVIEWED;

        DB::transaction(function () use ($data, $isReviewed, $request, $source): void {
            $before = $this->snapshot($source);

            $source->update([
                'title' => $data['title'],
                'publisher' => $data['publisher'] ?? null,
                'author' => $data['author'] ?? null,
                'source_type' => $data['source_type'],
                'url' => $data['url'] ?? null,
                'identifier' => $data['identifier'] ?? null,
                'accessed_at' => $data['accessed_at'] ?? null,
                'license_note' => $data['license_note'] ?? null,
                'attribution_text' => $data['attribution_text'] ?? null,
                'verification_status' => $data['verification_status'],
                'verified_by' => $isReviewed ? ($source->verified_by ?? $request->user()?->id) : null,
                'verified_at' => $isReviewed ? ($source->verified_at ?? now()) : null,
            ]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'source_reference.updated',
                entityType: self::ENTITY_TYPE,
                entityId: $source->id,
                before: $before,
                after: $this->snapshot($source->refresh()),
                request: $request,
            );
        });

        return redirect()
            ->route('admin.kebaikan.sources.index')
            ->with('success', "Sumber referensi \"{$source->title}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, SourceReference $source): RedirectResponse
    {
        $isReferenced = DB::table('content_source')
            ->where('source_reference_id', $source->id)
            ->exists();

        if ($isReferenced) {
            return back()->with('error', 'Sumber referensi ini masih digunakan oleh konten dan tidak dapat dihapus.');
        }

        $title = $source->title;

        try {
            DB::transaction(function () use ($request, $source): void {
                $before = $this->snapshot($source);
                $id = $source->id;
                $source->delete();

                $this->auditLogger->record(
                    actor: $request->user(),
                    action: 'source_reference.deleted',
                    entityType: self::ENTITY_TYPE,
                    entityId: $id,
                    before: $before,
                    after: null,
                    request: $request,
                );
            });
        } catch (QueryException) {
            return back()->with('error', 'Sumber referensi ini masih digunakan oleh konten dan tidak dapat dihapus.');
        }

        return redirect()
            ->route('admin.kebaikan.sources.index')
            ->with('success', "Sumber referensi \"{$title}\" berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(SourceReference $source): array
    {
        return [
            'title' => $source->title,
            'source_type' => $source->source_type,
            'identifier' => $source->identifier,
            'verification_status' => $source->verification_status,
        ];
    }
}
