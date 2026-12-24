<?php

declare(strict_types=1);

return [
    'provider_key' => 'equran.id',

    'base_urls' => [
        'quran_v2' => 'https://equran.id/api/v2',
        'doa' => 'https://equran.id/api/doa',
        'shalat_v2' => 'https://equran.id/api/v2/shalat',
        'imsakiyah_v2' => 'https://equran.id/api/v2/imsakiyah',
    ],

    // Hanya host terverifikasi dari contract test live (20 Des 2026)
    'allowed_api_hosts' => [
        'equran.id',
    ],

    'allowed_audio_hosts' => [
        'cdn.equran.id',
    ],

    'http' => [
        'user_agent' => env('EQURAN_USER_AGENT', 'NURTALA/1.0'),
        'connect_timeout' => (int) env('EQURAN_CONNECT_TIMEOUT', 5),
        'timeout' => (int) env('EQURAN_TIMEOUT', 15),
        'max_retries' => (int) env('EQURAN_MAX_RETRIES', 1),
        'retry_base_delay_ms' => (int) env('EQURAN_RETRY_BASE_DELAY_MS', 150),
        'max_requests_per_minute' => (int) env('EQURAN_MAX_RPM', 30),
    ],

    // Konservatif: cache server & offline storage tetap mati sampai P-001 (Terms) selesai diverifikasi.
    'cache' => [
        'enabled' => (bool) env('EQURAN_SERVER_CACHE_ENABLED', false),
        'policy_version' => 'conservative-2026-12-20',
        'max_ttl_seconds' => [
            'quran_v2' => 3600,
            'doa' => 3600,
            'shalat_v2' => 3600,
            'imsakiyah_v2' => 300, // Sesuai Cache-Control live max-age=300
        ],
        'offline_allowed' => false,
        'mysql_mirror_allowed' => false,
    ],

    'attribution' => [
        'name' => 'EQuran.id',
        'url' => 'https://equran.id',
        'terms_version_checked' => '1.0 (berlaku 15 Juni 2025; perlu cek ulang P-001)',
    ],

    // Feature flag tampilan server-side.
    // Ubah via .env jika hasil review Terms (P-001) membatasi jenis konten tertentu.
    'quran_features' => [
        'display_transliteration' => (bool) env('EQURAN_QURAN_TRANSLITERATION_ENABLED', true),
        'display_translation' => (bool) env('EQURAN_QURAN_TRANSLATION_ENABLED', true),
        'display_tafsir' => (bool) env('EQURAN_QURAN_TAFSIR_ENABLED', true),
        'audio_streaming' => (bool) env('EQURAN_QURAN_AUDIO_ENABLED', true),
    ],

    // Slug berasal langsung dari URL audioFull /surat live (20 Des 2026).
    // Label tampilan resmi menunggu konfirmasi manual di https://equran.id/apidev/v2.
    'reciters' => [
        '01' => ['slug' => 'Abdullah-Al-Juhany', 'label' => null, 'label_verified' => false],
        '02' => ['slug' => 'Abdul-Muhsin-Al-Qasim', 'label' => null, 'label_verified' => false],
        '03' => ['slug' => 'Abdurrahman-as-Sudais', 'label' => null, 'label_verified' => false],
        '04' => ['slug' => 'Ibrahim-Al-Dossari', 'label' => null, 'label_verified' => false],
        '05' => ['slug' => 'Misyari-Rasyid-Al-Afasi', 'label' => null, 'label_verified' => false],
        '06' => ['slug' => 'Yasser-Al-Dosari', 'label' => null, 'label_verified' => false],
    ],
];