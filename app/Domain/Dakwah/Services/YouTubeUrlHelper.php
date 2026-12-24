<?php

declare(strict_types=1);

namespace App\Domain\Dakwah\Services;

final class YouTubeUrlHelper
{
    private const ALLOWED_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'www.youtube-nocookie.com',
    ];

    private const VIDEO_ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    public static function extractVideoId(?string $rawUrl): ?string
    {
        if ($rawUrl === null) {
            return null;
        }

        $trimmed = trim($rawUrl);
        if ($trimmed === '' || strlen($trimmed) > 500) {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F\s]/', $trimmed) === 1) {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme !== 'https' || ! in_array($host, self::ALLOWED_HOSTS, true)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        $candidate = null;

        if ($host === 'youtu.be') {
            if (preg_match('#^/([A-Za-z0-9_-]{11})$#', $path, $matches) === 1) {
                $candidate = $matches[1];
            }
        } elseif ($path === '/watch') {
            $query = [];
            parse_str((string) ($parts['query'] ?? ''), $query);
            if (isset($query['v']) && is_string($query['v'])) {
                $candidate = $query['v'];
            }
        } elseif (preg_match('#^/(?:shorts|live|embed)/([A-Za-z0-9_-]{11})/?$#', $path, $matches) === 1) {
            $candidate = $matches[1];
        }

        if ($candidate === null || preg_match(self::VIDEO_ID_PATTERN, $candidate) !== 1) {
            return null;
        }

        return $candidate;
    }

    /**
     * @return array{youtube_url: string, youtube_video_id: string}|null
     */
    public static function normalize(?string $rawUrl): ?array
    {
        $videoId = self::extractVideoId($rawUrl);
        if ($videoId === null) {
            return null;
        }

        return [
            'youtube_url' => 'https://www.youtube.com/watch?v=' . $videoId,
            'youtube_video_id' => $videoId,
        ];
    }

    public static function isValid(?string $rawUrl): bool
    {
        return self::extractVideoId($rawUrl) !== null;
    }
}