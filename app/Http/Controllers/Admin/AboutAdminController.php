<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\About\Services\AboutPageService;
use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AboutAdminController extends Controller
{
    public function __construct(
        private readonly AboutPageService $aboutService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/About/Index', [
            'content' => $this->aboutService->getRawContent(),
            'defaults' => $this->aboutService->defaults(),
            'generalEmail' => (string) (AppSetting::getValue('contact_email', '') ?? ''),
            'updatedAt' => $this->aboutService->getUpdatedAtIso(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $httpsUrlRule = function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || trim((string) $value) === '') {
                return;
            }
            if (! $this->aboutService->isValidHttpsUrl((string) $value)) {
                $fail('Tautan eksternal harus berupa URL valid yang diawali https:// tanpa kredensial.');
            }
        };

        $validated = $request->validate([
            'page_title' => ['required', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:220'],
            'description' => ['required', 'string', 'max:2000'],
            'vision' => ['nullable', 'string', 'max:1000'],
            'missions' => ['nullable', 'array', 'max:10'],
            'missions.*' => ['nullable', 'string', 'max:300'],
            'sources' => ['nullable', 'array', 'max:30'],
            'sources.*.category' => ['required', 'string', 'max:80'],
            'sources.*.name' => ['required', 'string', 'max:120'],
            'sources.*.url' => ['nullable', 'string', 'max:300', $httpsUrlRule],
            'sources.*.note' => ['nullable', 'string', 'max:400'],
            'privacy_title' => ['required', 'string', 'max:120'],
            'privacy_body' => ['required', 'string', 'max:2000'],
            'disclaimer_body' => ['nullable', 'string', 'max:2000'],
            'maintainer_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_links' => ['nullable', 'array', 'max:10'],
            'contact_links.*.label' => ['required', 'string', 'max:60'],
            'contact_links.*.url' => ['required', 'string', 'max:300', $httpsUrlRule],
            'meta_title' => ['nullable', 'string', 'max:120'],
            'meta_description' => ['nullable', 'string', 'max:250'],
        ], [
            'sources.*.category.required' => 'Kategori sumber wajib diisi.',
            'sources.*.name.required' => 'Nama sumber wajib diisi.',
            'contact_links.*.label.required' => 'Label tautan wajib diisi.',
            'contact_links.*.url.required' => 'URL tautan wajib diisi.',
        ]);

        $normalized = $this->aboutService->normalize($validated);
        $json = $this->aboutService->encodeForStorage($normalized);

        DB::transaction(function () use ($request, $normalized, $json): void {
            $existing = AppSetting::query()->where('key', AboutPageService::SETTING_KEY)->first();
            $before = $existing ? $this->aboutService->snapshot($this->aboutService->getRawContent()) : null;

            AppSetting::query()->updateOrCreate(
                ['key' => AboutPageService::SETTING_KEY],
                [
                    'group' => 'about',
                    'label' => 'Konten Halaman Tentang',
                    'type' => 'text',
                    'value' => $json,
                    'description' => 'Konfigurasi konten halaman publik /tentang (JSON).',
                    'updated_by' => $request->user()->id,
                ]
            );

            $this->auditLogger->record(
                $request->user(),
                'about_page.updated',
                'app_setting',
                AboutPageService::SETTING_KEY,
                $before,
                $this->aboutService->snapshot($normalized),
                $request,
            );
        });

        return back()->with('success', 'Konten halaman Tentang berhasil disimpan.');
    }
}