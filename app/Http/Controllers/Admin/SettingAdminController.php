<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingAdminController extends Controller
{
    /**
     * Daftar pengaturan sistem yang diizinkan (allowlist).
     *
     * @var array<string, array{group: string, label: string, type: string, default: string, description: string}>
     */
    private const DEFINITIONS = [
        'site_name' => [
            'group' => 'general',
            'label' => 'Nama Aplikasi',
            'type' => 'string',
            'default' => 'NURTALA',
            'description' => 'Nama brand utama yang ditampilkan pada header dan metadata.',
        ],
        'site_tagline' => [
            'group' => 'general',
            'label' => 'Tagline',
            'type' => 'string',
            'default' => 'Cahaya Ilmu, Teman Ibadah.',
            'description' => 'Kalimat singkat pendamping brand (status PROPOSED sampai disetujui).',
        ],
        'contact_email' => [
            'group' => 'contact',
            'label' => 'Email Kontak',
            'type' => 'email',
            'default' => '',
            'description' => 'Alamat email resmi untuk masukan atau laporan koreksi konten.',
        ],
        'footer_note' => [
            'group' => 'general',
            'label' => 'Catatan Footer',
            'type' => 'text',
            'default' => 'NURTALA — Al-Qur\'an Digital & Berbagi Kebaikan.',
            'description' => 'Teks ringkas pada bagian bawah halaman publik.',
        ],
    ];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(): Response
    {
        $stored = AppSetting::query()
            ->whereIn('key', array_keys(self::DEFINITIONS))
            ->get()
            ->keyBy('key');

        $settings = [];
        foreach (self::DEFINITIONS as $key => $meta) {
            $row = $stored->get($key);
            $settings[] = [
                'key' => $key,
                'group' => $meta['group'],
                'label' => $meta['label'],
                'type' => $meta['type'],
                'value' => $row ? (string) ($row->value ?? '') : $meta['default'],
                'description' => $meta['description'],
                'updated_at' => $row?->updated_at?->toIso8601String(),
            ];
        }

        return Inertia::render('Admin/Settings/Index', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:80'],
            'site_tagline' => ['nullable', 'string', 'max:160'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'footer_note' => ['nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $before = [];
            $after = [];
            $changedKeys = [];

            foreach (self::DEFINITIONS as $key => $meta) {
                $value = trim((string) ($validated[$key] ?? ''));
                $existing = AppSetting::query()->where('key', $key)->first();
                $oldValue = $existing ? (string) ($existing->value ?? '') : null;

                if ($existing === null || $oldValue !== $value) {
                    $changedKeys[] = $key;
                    $before[$key] = $oldValue;
                    $after[$key] = $value;
                }

                AppSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'group' => $meta['group'],
                        'label' => $meta['label'],
                        'type' => $meta['type'],
                        'value' => $value,
                        'description' => $meta['description'],
                        'updated_by' => $request->user()->id,
                    ]
                );
            }

            $this->auditLogger->record(
                $request->user(),
                'settings.updated',
                'app_setting',
                'general',
                $before !== [] ? $before : null,
                ['changed_keys' => $changedKeys] + $after,
                $request,
            );
        });

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}
