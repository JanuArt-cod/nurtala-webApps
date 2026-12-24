<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Domain\Dakwah\Services\ContentGovernanceService;
use App\Domain\Dakwah\Services\YouTubeUrlHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleAdminRequest;
use App\Models\Article;
use App\Models\Category;
use App\Models\SourceReference;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ArticleAdminController extends Controller
{
    private const STORAGE_DIR = 'kebaikan-articles';

    public function __construct(
        private readonly ContentGovernanceService $governance,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response
    {
        $status = (string) $request->query('status', '');
        $kind = (string) $request->query('kind', '');
        $search = trim((string) $request->query('q', ''));

        $query = Article::query()
            ->with(['categories:id,name', 'author:id,name'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (in_array($status, [
            ContentGovernanceService::STATUS_DRAFT,
            ContentGovernanceService::STATUS_PUBLISHED,
            ContentGovernanceService::STATUS_ARCHIVED,
        ], true)) {
            $query->where('status', $status);
        }

        if (in_array($kind, ['artikel', 'edukasi', 'sirah'], true)) {
            $query->where('content_kind', $kind);
        }

        if ($search !== '') {
            $escaped = $this->governance->escapeLikePattern($search);
            $query->where('title', 'like', "%{$escaped}%");
        }

        $articles = $query->paginate(15)->withQueryString()->through(fn (Article $a): array => [
            'id' => $a->id,
            'title' => $a->title,
            'slug' => $a->slug,
            'content_kind' => $a->content_kind,
            'has_youtube' => $a->hasYouTube(),
            'is_video_only' => $a->isVideoOnly(),
            'status' => $a->status,
            'is_featured' => $a->is_featured,
            'published_at' => $a->published_at?->toIso8601String(),
            'updated_at' => $a->updated_at?->toIso8601String(),
            'author_name' => $a->author?->name,
            'categories' => $a->categories->pluck('name')->values()->all(),
        ]);

        return Inertia::render('Admin/Kebaikan/Articles/Index', [
            'articles' => $articles,
            'filters' => [
                'status' => $status,
                'kind' => $kind,
                'q' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Kebaikan/Articles/Form', [
            'article' => null,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'tags' => Tag::query()->orderBy('name')->get(['id', 'name']),
            'sources' => SourceReference::query()->orderBy('title')->get(['id', 'title', 'verification_status']),
        ]);
    }

    public function store(ArticleAdminRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $yt = YouTubeUrlHelper::normalize($data['youtube_url'] ?? null);
        $cleanBody = $this->governance->sanitizeRichText($data['body'] ?? '');
        $uploadedPath = $request->hasFile('featured_image')
            ? $this->storeImage($request->file('featured_image'))
            : null;

        $publishedAt = $data['status'] === ContentGovernanceService::STATUS_PUBLISHED
            ? ($data['published_at'] ?? now())
            : ($data['published_at'] ?? null);

        try {
            $article = DB::transaction(function () use ($data, $yt, $cleanBody, $uploadedPath, $publishedAt, $request): Article {
                $article = Article::query()->create([
                    'author_id' => $request->user()?->id,
                    'content_kind' => $data['content_kind'],
                    'title' => $data['title'],
                    'slug' => $this->governance->generateUniqueSlug(Article::class, $data['title']),
                    'excerpt' => $data['excerpt'],
                    'body' => $cleanBody !== '' ? $cleanBody : null,
                    'reading_minutes' => $data['reading_minutes'] ?? null,
                    'featured_image_path' => $uploadedPath,
                    'featured_image_alt' => $data['featured_image_alt'] ?? null,
                    'youtube_url' => $yt['youtube_url'] ?? null,
                    'youtube_video_id' => $yt['youtube_video_id'] ?? null,
                    'is_featured' => (bool) ($data['is_featured'] ?? false),
                    'status' => $data['status'],
                    'review_note' => $data['review_note'] ?? null,
                    'reviewed_by' => $data['status'] === ContentGovernanceService::STATUS_PUBLISHED ? $request->user()?->id : null,
                    'reviewed_at' => $data['status'] === ContentGovernanceService::STATUS_PUBLISHED ? now() : null,
                    'published_at' => $publishedAt,
                ]);

                $article->categories()->sync($data['category_ids'] ?? []);
                $article->tags()->sync($data['tag_ids'] ?? []);
                $article->sources()->sync($data['source_ids'] ?? []);

                $this->auditLogger->record(
                    actor: $request->user(),
                    action: 'article.created',
                    entityType: ContentGovernanceService::TYPE_ARTICLE,
                    entityId: $article->id,
                    before: null,
                    after: $this->snapshot($article),
                    request: $request,
                );

                return $article;
            });
        } catch (Throwable $e) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }
            throw $e;
        }

        return redirect()
            ->route('admin.kebaikan.articles.index')
            ->with('success', "Konten \"{$article->title}\" berhasil disimpan.");
    }

    public function edit(Article $article): Response
    {
        $article->load(['categories:id', 'tags:id', 'sources:id']);

        return Inertia::render('Admin/Kebaikan/Articles/Form', [
            'article' => [
                'id' => $article->id,
                'content_kind' => $article->content_kind,
                'title' => $article->title,
                'slug' => $article->slug,
                'excerpt' => $article->excerpt,
                'body' => $article->body ?? '',
                'reading_minutes' => $article->reading_minutes,
                'featured_image_url' => $this->governance->publicMediaUrl($article->featured_image_path),
                'featured_image_alt' => $article->featured_image_alt,
                'youtube_url' => $article->youtube_url,
                'youtube_video_id' => $article->youtube_video_id,
                'is_featured' => $article->is_featured,
                'status' => $article->status,
                'published_at' => $article->published_at?->format('Y-m-d\TH:i'),
                'review_note' => $article->review_note,
                'category_ids' => $article->categories->pluck('id')->all(),
                'tag_ids' => $article->tags->pluck('id')->all(),
                'source_ids' => $article->sources->pluck('id')->all(),
            ],
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'tags' => Tag::query()->orderBy('name')->get(['id', 'name']),
            'sources' => SourceReference::query()->orderBy('title')->get(['id', 'title', 'verification_status']),
        ]);
    }

    public function update(ArticleAdminRequest $request, Article $article): RedirectResponse
    {
        $data = $request->validated();
        $yt = YouTubeUrlHelper::normalize($data['youtube_url'] ?? null);
        $cleanBody = $this->governance->sanitizeRichText($data['body'] ?? '');

        $oldImagePath = $article->featured_image_path;
        $uploadedPath = $request->hasFile('featured_image')
            ? $this->storeImage($request->file('featured_image'))
            : null;

        $newImagePath = $oldImagePath;
        if ($request->boolean('remove_featured_image')) {
            $newImagePath = null;
        }
        if ($uploadedPath !== null) {
            $newImagePath = $uploadedPath;
        }

        $publishedAt = $data['status'] === ContentGovernanceService::STATUS_PUBLISHED
            ? ($data['published_at'] ?? $article->published_at ?? now())
            : ($data['published_at'] ?? $article->published_at);

        try {
            DB::transaction(function () use ($data, $yt, $cleanBody, $newImagePath, $publishedAt, $request, $article): void {
                $before = $this->snapshot($article);

                $article->update([
                    'content_kind' => $data['content_kind'],
                    'title' => $data['title'],
                    'excerpt' => $data['excerpt'],
                    'body' => $cleanBody !== '' ? $cleanBody : null,
                    'reading_minutes' => $data['reading_minutes'] ?? null,
                    'featured_image_path' => $newImagePath,
                    'featured_image_alt' => $data['featured_image_alt'] ?? null,
                    'youtube_url' => $yt['youtube_url'] ?? null,
                    'youtube_video_id' => $yt['youtube_video_id'] ?? null,
                    'is_featured' => (bool) ($data['is_featured'] ?? false),
                    'status' => $data['status'],
                    'review_note' => $data['review_note'] ?? null,
                    'reviewed_by' => $data['status'] === ContentGovernanceService::STATUS_PUBLISHED
                        ? ($article->reviewed_by ?? $request->user()?->id)
                        : $article->reviewed_by,
                    'reviewed_at' => $data['status'] === ContentGovernanceService::STATUS_PUBLISHED
                        ? ($article->reviewed_at ?? now())
                        : $article->reviewed_at,
                    'published_at' => $publishedAt,
                ]);

                $article->categories()->sync($data['category_ids'] ?? []);
                $article->tags()->sync($data['tag_ids'] ?? []);
                $article->sources()->sync($data['source_ids'] ?? []);

                $this->auditLogger->record(
                    actor: $request->user(),
                    action: 'article.updated',
                    entityType: ContentGovernanceService::TYPE_ARTICLE,
                    entityId: $article->id,
                    before: $before,
                    after: $this->snapshot($article->refresh()),
                    request: $request,
                );
            });
        } catch (Throwable $e) {
            if ($uploadedPath !== null) {
                Storage::disk('public')->delete($uploadedPath);
            }
            throw $e;
        }

        if ($newImagePath !== $oldImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('admin.kebaikan.articles.index')
            ->with('success', "Konten \"{$article->title}\" berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Article $article): RedirectResponse
    {
        $nextStatus = $article->status === ContentGovernanceService::STATUS_PUBLISHED
            ? ContentGovernanceService::STATUS_DRAFT
            : ContentGovernanceService::STATUS_PUBLISHED;

        DB::transaction(function () use ($request, $article, $nextStatus): void {
            $before = $this->snapshot($article);

            $article->update([
                'status' => $nextStatus,
                'published_at' => $nextStatus === ContentGovernanceService::STATUS_PUBLISHED
                    ? ($article->published_at ?? now())
                    : $article->published_at,
                'reviewed_by' => $nextStatus === ContentGovernanceService::STATUS_PUBLISHED
                    ? ($article->reviewed_by ?? $request->user()?->id)
                    : $article->reviewed_by,
                'reviewed_at' => $nextStatus === ContentGovernanceService::STATUS_PUBLISHED
                    ? ($article->reviewed_at ?? now())
                    : $article->reviewed_at,
            ]);

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'article.status_changed',
                entityType: ContentGovernanceService::TYPE_ARTICLE,
                entityId: $article->id,
                before: $before,
                after: $this->snapshot($article->refresh()),
                request: $request,
            );
        });

        return back()->with('success', $nextStatus === ContentGovernanceService::STATUS_PUBLISHED
            ? 'Konten diterbitkan.'
            : 'Konten disembunyikan dari halaman publik.');
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $imagePath = $article->featured_image_path;
        $title = $article->title;

        DB::transaction(function () use ($request, $article): void {
            $before = $this->snapshot($article);
            $id = $article->id;

            $article->categories()->detach();
            $article->tags()->detach();
            $article->sources()->detach();
            $article->delete();

            $this->auditLogger->record(
                actor: $request->user(),
                action: 'article.deleted',
                entityType: ContentGovernanceService::TYPE_ARTICLE,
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
            ->route('admin.kebaikan.articles.index')
            ->with('success', "Konten \"{$title}\" berhasil dihapus.");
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
    private function snapshot(Article $article): array
    {
        return [
            'title' => $article->title,
            'slug' => $article->slug,
            'content_kind' => $article->content_kind,
            'status' => $article->status,
            'has_youtube' => $article->hasYouTube(),
            'is_video_only' => $article->isVideoOnly(),
            'is_featured' => $article->is_featured,
            'published_at' => $article->published_at?->toIso8601String(),
        ];
    }
}
