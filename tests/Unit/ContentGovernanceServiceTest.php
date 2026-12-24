<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Admin\AuditLogger;
use App\Domain\Dakwah\Services\ContentGovernanceService;
use Tests\TestCase;

class ContentGovernanceServiceTest extends TestCase
{
    private ContentGovernanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ContentGovernanceService(new AuditLogger());
    }

    public function test_sanitize_rich_text_strips_scripts_events_and_unsafe_links(): void
    {
        $dirty = '<p onclick="alert(1)" style="color:red">Halo</p>'
            . '<script>alert("xss")</script>'
            . '<iframe src="https://evil.test"></iframe>'
            . '<svg onload="alert(1)"></svg>'
            . '<img src="x" onerror="alert(1)">'
            . '<a href="javascript:alert(1)">Klik Jahat</a>'
            . '<a href="//evil.test/steal">Protokol Relatif</a>';

        $clean = $this->service->sanitizeRichText($dirty);

        $this->assertStringContainsString('<p>Halo</p>', $clean);
        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('alert("xss")', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('<svg', $clean);
        $this->assertStringNotContainsString('<img', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('style=', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('//evil.test', $clean);
        $this->assertStringContainsString('<a>Klik Jahat</a>', $clean);
    }

    public function test_sanitize_rich_text_preserves_safe_links_and_arabic_utf8(): void
    {
        $html = '<p>Kutipan: بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>'
            . '<p><a href="https://equran.id">EQuran</a> dan <a href="/quran/surah/yasin">Yasin</a></p>';

        $clean = $this->service->sanitizeRichText($html);

        $this->assertStringContainsString('بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ', $clean);
        $this->assertStringContainsString('rel="noopener noreferrer"', $clean);
        $this->assertStringContainsString('target="_blank"', $clean);
        $this->assertStringContainsString('href="/quran/surah/yasin"', $clean);
    }

    public function test_external_url_and_media_path_validation(): void
    {
        $this->assertTrue($this->service->isSafeExternalUrl('https://equran.id/apidev/v2'));
        $this->assertFalse($this->service->isSafeExternalUrl('http://equran.id'));
        $this->assertFalse($this->service->isSafeExternalUrl('javascript:alert(1)'));
        $this->assertFalse($this->service->isSafeExternalUrl('https://user:pass@example.com'));

        $this->assertSame('dakwah/masjid.webp', $this->service->assertSafePublicMediaPath('dakwah/masjid.webp'));
        $this->assertNull($this->service->assertSafePublicMediaPath('dakwah/icon.svg'));
        $this->assertNull($this->service->assertSafePublicMediaPath('../secret.png'));
        $this->assertNull($this->service->assertSafePublicMediaPath('https://cdn.example.com/a.jpg'));
    }
}
