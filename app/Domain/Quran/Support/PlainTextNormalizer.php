<?php

declare(strict_types=1);

namespace App\Domain\Quran\Support;

final class PlainTextNormalizer
{
    /**
     * Hanya untuk metadata deskripsi surat dari provider (terverifikasi memuat <i> & <br>).
     * DILARANG digunakan pada teks Arab Al-Qur'an, transliterasi, terjemahan, atau tafsir.
     */
    public static function htmlToPlainText(string $value): string
    {
        $cleaned = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value) ?? '';
        $cleaned = preg_replace('#<br\s*/?>#i', "\n", $cleaned) ?? '';
        $cleaned = strip_tags($cleaned);
        $cleaned = html_entity_decode($cleaned, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleaned = str_replace(["\r\n", "\r"], "\n", $cleaned);
        $cleaned = preg_replace("/[ \t]+\n/", "\n", $cleaned) ?? $cleaned;
        $cleaned = preg_replace("/\n{3,}/", "\n\n", $cleaned) ?? $cleaned;

        return trim($cleaned);
    }
}