<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy-Report-Only', $this->buildReportOnlyCsp());

        // Response admin & autentikasi tidak boleh masuk cache publik/SW maupun mesin pencari
        if ($request->is('admin') || $request->is('admin/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        // HSTS hanya aktif pada production HTTPS
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function buildReportOnlyCsp(): string
    {
        $isViteHot = app()->environment('local') && is_file(public_path('hot'));

        $scriptSources = ["'self'"];
        $styleSources = ["'self'", "'unsafe-inline'"];
        $connectSources = ["'self'"];

        if ($isViteHot) {
            $viteHttp = ['http://127.0.0.1:5173', 'http://localhost:5173'];
            $viteWs = ['ws://127.0.0.1:5173', 'ws://localhost:5173'];
            $scriptSources = [...$scriptSources, ...$viteHttp];
            $styleSources = [...$styleSources, ...$viteHttp];
            $connectSources = [...$connectSources, ...$viteHttp, ...$viteWs];
        }

        $mediaSources = ["'self'"];
        $configuredAudioHosts = config('equran.allowed_audio_hosts', ['cdn.equran.id']);
        if (is_array($configuredAudioHosts)) {
            foreach ($configuredAudioHosts as $host) {
                if (is_string($host) && preg_match('/^[a-z0-9.-]+$/i', trim($host)) === 1) {
                    $mediaSources[] = 'https://' . strtolower(trim($host));
                }
            }
        }
        $mediaSources = array_values(array_unique($mediaSources));

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            'script-src ' . implode(' ', $scriptSources),
            'style-src ' . implode(' ', $styleSources),
            "img-src 'self' data: blob: https://i.ytimg.com",
            "font-src 'self' data:",
            'media-src ' . implode(' ', $mediaSources),
            'connect-src ' . implode(' ', $connectSources),
            "frame-src 'none'",
            "worker-src 'self'",
            "manifest-src 'self'",
        ];

        return implode('; ', $directives);
    }
}
