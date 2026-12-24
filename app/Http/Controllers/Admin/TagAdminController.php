<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TagAdminRequest;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TagAdminController extends Controller
{
    private const ENTITY_TYPE = 'tag';

    public function __construct(
        private readonly ContentGovernanceService $governance,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $tags = Tag::query()
            ->withCount('articles')
            ->orderBy('name')
            ->get()
            ->map(fn (Tag $t): array => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
                'articles_count' => $t->articles_count,
            ]);

        return Inertia::render('Admin/Kebaikan/Tags/Index', [
            'tags' => $tags,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kebaikan/Tags/Form', [
            'tag' => null,
        ]);
    }

    public function store(TagAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $tag = DB::transaction(function () use ($data, $request): Tag {
            $tag = Tag::query()->create([
                'name' => $data['name'],
                'slug' => $this->governance->generateUniqueSlug(Tag::class, $data['name']),
            ]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'tag.created',
                entityType: self::ENTITY_TYPE,
                entityId: $tag->id,
                before: null,
                after: ['name' => $tag->name, 'slug' => $tag->slug],
                request: $request,
            );

            return $tag;
        });

        return redirect()
            ->route('admin.kebaikan.tags.index')
            ->with('success', "Tag \"{$tag->name}\" berhasil ditambahkan.");
    }

    public function edit(Tag $tag): Response
    {
        return Inertia::render('Admin/Kebaikan/Tags/Form', [
            'tag' => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ],
        ]);
    }

    public function update(TagAdminRequest $request, Tag $tag): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request, $tag): void {
            $before = ['name' => $tag->name, 'slug' => $tag->slug];
            $tag->update(['name' => $data['name']]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'tag.updated',
                entityType: self::ENTITY_TYPE,
                entityId: $tag->id,
                before: $before,
                after: ['name' => $tag->name, 'slug' => $tag->slug],
                request: $request,
            );
        });

        return redirect()
            ->route('admin.kebaikan.tags.index')
            ->with('success', "Tag \"{$tag->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Tag $tag): RedirectResponse
    {
        $name = $tag->name;

        DB::transaction(function () use ($request, $tag): void {
            $before = ['name' => $tag->name, 'slug' => $tag->slug];
            $id = $tag->id;
            $tag->articles()->detach();
            $tag->delete();

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'tag.deleted',
                entityType: self::ENTITY_TYPE,
                entityId: $id,
                before: $before,
                after: null,
                request: $request,
            );
        });

        return redirect()
            ->route('admin.kebaikan.tags.index')
            ->with('success', "Tag \"{$name}\" berhasil dihapus.");
    }
}
