<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Dakwah\Services\YouTubeUrlHelper;
use PHPUnit\Framework\TestCase;

class YouTubeUrlHelperTest extends TestCase
{
    public function test_accepts_and_normalizes_valid_youtube_urls(): void
    {
        $id = 'dQw4w9WgXcQ';
        $cases = [
            "https://www.youtube.com/watch?v={$id}",
            "https://youtube.com/watch?v={$id}&t=30s",
            "https://m.youtube.com/watch?v={$id}",
            "https://youtu.be/{$id}",
            "https://www.youtube.com/shorts/{$id}",
            "https://www.youtube.com/live/{$id}",
            "https://www.youtube-nocookie.com/embed/{$id}",
        ];

        foreach ($cases as $url) {
            $normalized = YouTubeUrlHelper::normalize($url);
            $this->assertSame([
                'youtube_url' => "https://www.youtube.com/watch?v={$id}",
                'youtube_video_id' => $id,
            ], $normalized, "URL seharusnya valid: {$url}");
        }
    }

    public function test_rejects_unsafe_or_invalid_urls(): void
    {
        $cases = [
            null,
            '',
            'http://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            'https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ',
            'https://youtube.com@evil.test/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com:8443/watch?v=dQw4w9WgXcQ',
            'https://www.youtube.com/watch?v=short',
            'https://www.youtube.com/watch?v[]=dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ/extra',
            'https://www.youtube.com/@namachannel',
        ];

        foreach ($cases as $url) {
            $this->assertNull(YouTubeUrlHelper::normalize($url), 'URL seharusnya ditolak: ' . var_export($url, true));
        }
    }
}