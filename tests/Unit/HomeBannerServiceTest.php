<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\HomeBanner\Services\HomeBannerService;
use App\Models\HomeBanner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HomeBannerServiceTest extends TestCase
{
    use RefreshDatabase;

    private HomeBannerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->service = app(HomeBannerService::class);
    }

    public function test_stores_valid_png_with_random_name_and_versioned_url(): void
    {
        $file = UploadedFile::fake()->createWithContent('banner-asli.png', $this->makePng(800, 450));

        $path = $this->service->storeUploadedImage($file, 'mobile');

        $this->assertMatchesRegularExpression('/^home-banners\/[a-f0-9-]+\.png$/', $path);
        Storage::disk('public')->assertExists($path);

        $url = $this->service->publicImageUrl($path, now());
        $this->assertNotNull($url);
        $this->assertStringStartsWith('/storage/' . $path . '?v=', $url);
    }

    public function test_rejects_svg_and_disguised_svg_uploads(): void
    {
        $svg = UploadedFile::fake()->createWithContent(
            'evil.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'
        );

        try {
            $this->service->storeUploadedImage($svg, 'mobile');
            $this->fail('SVG seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image_mobile', $e->errors());
        }

        $disguised = UploadedFile::fake()->createWithContent(
            'fake.png',
            '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450"></svg>'
        );

        try {
            $this->service->storeUploadedImage($disguised, 'mobile');
            $this->fail('SVG menyamar sebagai PNG seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image_mobile', $e->errors());
        }

        $tooSmall = UploadedFile::fake()->createWithContent('small.png', $this->makePng(100, 80));

        try {
            $this->service->storeUploadedImage($tooSmall, 'mobile');
            $this->fail('Gambar terlalu kecil seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image_mobile', $e->errors());
        }
    }

    public function test_cta_validation_allows_only_safe_internal_or_https_external(): void
    {
        $none = $this->service->normalizeCta('none', 'Abaikan', 'javascript:alert(1)');
        $this->assertSame('none', $none['cta_type']);
        $this->assertNull($none['cta_label']);
        $this->assertNull($none['cta_target']);

        $internal = $this->service->normalizeCta('internal', 'Baca Artikel', '/kebaikan?tab=artikel');
        $this->assertSame('/kebaikan?tab=artikel', $internal['cta_target']);

        $external = $this->service->normalizeCta('external', 'Kunjungi', 'https://example.org/info');
        $this->assertSame('https://example.org/info', $external['cta_target']);

        $badCtas = [
            ['external', 'http://example.org/insecure'],
            ['external', 'javascript:alert(1)'],
            ['external', 'data:text/html,<script>alert(1)</script>'],
            ['external', 'https://user:pass@example.org'],
            ['internal', '//evil.example.com'],
            ['internal', '/admin'],
            ['internal', '/admin/login'],
            ['internal', 'quran'],
        ];

        foreach ($badCtas as [$type, $target]) {
            try {
                $this->service->normalizeCta($type, 'Klik', $target);
                $this->fail("CTA seharusnya ditolak: {$type} -> {$target}");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('cta_target', $e->errors());
            }
        }
    }

    public function test_public_visibility_and_safe_cleanup_respect_references(): void
    {
        $admin = User::factory()->create();
        $sharedFile = UploadedFile::fake()->createWithContent('shared.png', $this->makePng(800, 450));
        $sharedPath = $this->service->storeUploadedImage($sharedFile, 'mobile');

        $activeA = HomeBanner::create([
            'title' => 'Banner Aktif Kedua',
            'image_mobile_path' => $sharedPath,
            'image_alt' => 'Banner kedua',
            'sort_order' => 20,
            'status' => 'published',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $activeB = HomeBanner::create([
            'title' => 'Banner Terjadwal Sudah Mulai',
            'image_mobile_path' => $sharedPath,
            'image_alt' => 'Banner pertama',
            'sort_order' => 10,
            'status' => 'scheduled',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        // Tidak boleh tampil
        HomeBanner::create(['title' => 'Draft', 'image_mobile_path' => $sharedPath, 'image_alt' => 'Draft', 'status' => 'draft']);
        HomeBanner::create(['title' => 'Arsip', 'image_mobile_path' => $sharedPath, 'image_alt' => 'Arsip', 'status' => 'archived']);
        HomeBanner::create(['title' => 'Belum Mulai', 'image_mobile_path' => $sharedPath, 'image_alt' => 'Future', 'status' => 'scheduled', 'starts_at' => now()->addHour()]);
        HomeBanner::create(['title' => 'Kadaluarsa', 'image_mobile_path' => $sharedPath, 'image_alt' => 'Expired', 'status' => 'published', 'ends_at' => now()->subMinute()]);

        $public = $this->service->publicBannersForHome();
        $this->assertFalse($public['failed']);
        $this->assertSame([$activeB->id, $activeA->id], array_column($public['banners'], 'id'));

        // File tidak boleh dihapus selama masih direferensikan
        $this->service->deleteUnreferencedPath($sharedPath);
        Storage::disk('public')->assertExists($sharedPath);

        // Hapus referensi semua banner, lalu cleanup baru menghapus file
        HomeBanner::query()->update(['image_mobile_path' => null]);
        $this->service->deleteUnreferencedPath($sharedPath);
        Storage::disk('public')->assertMissing($sharedPath);
    }

    private function makePng(int $width, int $height): string
    {
        $raw = str_repeat("\x00" . str_repeat("\x07\x5b\x48", $width), $height);
        $ihdr = pack('N2C5', $width, $height, 8, 2, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n"
            . $this->pngChunk('IHDR', $ihdr)
            . $this->pngChunk('IDAT', (string) gzcompress($raw, 1))
            . $this->pngChunk('IEND', '');
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
