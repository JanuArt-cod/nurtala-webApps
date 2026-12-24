<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#075B48">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="manifest" href="/manifest.webmanifest">
    @php
        $meta = (isset($page['props']['meta']) && is_array($page['props']['meta']))
            ? $page['props']['meta']
            : [];
        $component = (string) ($page['component'] ?? '');
        $ogTitle = isset($meta['title']) && is_string($meta['title']) && trim($meta['title']) !== ''
            ? trim($meta['title'])
            : 'NURTALA — Platform Digital Islami';
        $ogDescription = isset($meta['description']) && is_string($meta['description']) && trim($meta['description']) !== ''
            ? trim($meta['description'])
            : "Platform Digital Islami untuk Al-Qur'an Digital, pembelajaran, ibadah harian, dan berbagi kebaikan.";
        $rawCanonical = isset($meta['canonical']) && is_string($meta['canonical']) ? trim($meta['canonical']) : '';
        $ogUrl = (filter_var($rawCanonical, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $rawCanonical) === 1)
            ? $rawCanonical
            : url()->current();
        $ogType = $component === 'Public/Dakwah/ArticleShow' ? 'article' : 'website';
    @endphp
    @if(! request()->is('admin') && ! request()->is('admin/*'))
        <meta property="og:site_name" content="NURTALA">
        <meta property="og:locale" content="id_ID">
        <meta property="og:type" content="{{ $ogType }}">
        <meta property="og:title" content="{{ $ogTitle }}">
        <meta property="og:description" content="{{ $ogDescription }}">
        <meta property="og:url" content="{{ $ogUrl }}">
        <meta name="twitter:card" content="summary">
        <meta name="twitter:title" content="{{ $ogTitle }}">
        <meta name="twitter:description" content="{{ $ogDescription }}">
    @endif
    <title inertia>{{ $ogTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="antialiased bg-[#F8F8F3] text-[#25312B]">
    @inertia
</body>
</html>
