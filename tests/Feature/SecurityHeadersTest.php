<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    public function test_public_home_sets_report_only_csp_matching_verified_origins(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only');

        $this->assertNotSame('', $csp);
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self';", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-src 'none'", $csp);
        $this->assertStringContainsString("img-src 'self' data: blob: https://i.ytimg.com", $csp);
        $this->assertStringContainsString("media-src 'self' https://cdn.equran.id", $csp);
        $this->assertStringContainsString("worker-src 'self'", $csp);
        $this->assertStringContainsString("manifest-src 'self'", $csp);
        $this->assertStringNotContainsString('5173', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_guest_admin_redirect_keeps_no_store_noindex_and_csp(): void
    {
        $response = $this->get('/admin');

        $response->assertRedirect('/admin/login');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString(
            "default-src 'self'",
            (string) $response->headers->get('Content-Security-Policy-Report-Only')
        );
    }
}
