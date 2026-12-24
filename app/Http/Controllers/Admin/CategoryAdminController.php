<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryAdminRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryAdminController extends Controller
{
    private const ENTITY_TYPE = 'category';

    public function __construct(
        private readonly ContentGovernanceService $governance,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        $categories = Category::query()
            ->with('parent:id,name')
            ->withCount(['articles', 'hadiths'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (Category $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'description' => $c->description,
                'parent_id' => $c->parent_id,
                'parent_name' => $c->parent?->name,
                'is_active' => $c->is_active,
                'sort_order' => $c->sort_order,
                'articles_count' => $c->articles_count,
                'hadiths_count' => $c->hadiths_count,
            ]);

        return Inertia::render('Admin/Kebaikan/Categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kebaikan/Categories/Form', [
            'category' => null,
            'parentOptions' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(CategoryAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $category = DB::transaction(function () use ($data, $request): Category {
            $category = Category::query()->create([
                'name' => $data['name'],
                'slug' => $this->governance->generateUniqueSlug(Category::class, $data['name']),
                'description' => $data['description'] ?? null,
                'parent_id' => $data['parent_id'] ?? null,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'category.created',
                entityType: self::ENTITY_TYPE,
                entityId: $category->id,
                before: null,
                after: $this->snapshot($category),
                request: $request,
            );

            return $category;
        });

        return redirect()
            ->route('admin.kebaikan.categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil ditambahkan.");
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('Admin/Kebaikan/Categories/Form', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'description' => $category->description,
                'parent_id' => $category->parent_id,
                'is_active' => $category->is_active,
                'sort_order' => $category->sort_order,
            ],
            'parentOptions' => Category::query()
                ->where('id', '!=', $category->id)
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function update(CategoryAdminRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($parentId !== null && $this->wouldCreateCycle($category->id, $parentId)) {
            throw ValidationException::withMessages([
                'parent_id' => 'Kategori induk tidak boleh menunjuk ke dirinya sendiri atau turunannya.',
            ]);
        }

        DB::transaction(function () use ($data, $parentId, $request, $category): void {
            $before = $this->snapshot($category);

            $category->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'parent_id' => $parentId,
                'is_active' => (bool) ($data['is_active'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'category.updated',
                entityType: self::ENTITY_TYPE,
                entityId: $category->id,
                before: $before,
                after: $this->snapshot($category->refresh()),
                request: $request,
            );
        });

        return redirect()
            ->route('admin.kebaikan.categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Kategori ini masih memiliki sub-kategori. Pindahkan atau hapus sub-kategori terlebih dahulu.');
        }

        $name = $category->name;

        DB::transaction(function () use ($request, $category): void {
            $before = $this->snapshot($category);
            $id = $category->id;
            $category->delete();

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'category.deleted',
                entityType: self::ENTITY_TYPE,
                entityId: $id,
                before: $before,
                after: null,
                request: $request,
            );
        });

        return redirect()
            ->route('admin.kebaikan.categories.index')
            ->with('success', "Kategori \"{$name}\" berhasil dihapus.");
    }

    private function wouldCreateCycle(int $categoryId, int $candidateParentId): bool
    {
        $visited = [];
        $currentId = $candidateParentId;

        while ($currentId !== null) {
            if ($currentId === $categoryId || isset($visited[$currentId])) {
                return true;
            }
            $visited[$currentId] = true;
            $currentId = Category::query()->whereKey($currentId)->value('parent_id');
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Category $category): array
    {
        return [
            'name' => $category->name,
            'slug' => $category->slug,
            'parent_id' => $category->parent_id,
            'is_active' => $category->is_active,
            'sort_order' => $category->sort_order,
        ];
    }
}
