<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class SecurityAndHeadersTest extends TestCase
{
    public function test_web_pages_include_security_and_csp_headers(): void
    {
        foreach (['/', '/order', '/dashboard', '/qr'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

            $csp = (string) $response->headers->get('Content-Security-Policy');
            self::assertStringContainsString("default-src 'self'", $csp, "Missing CSP default-src on {$uri}");
            self::assertStringContainsString("frame-ancestors 'none'", $csp, "Missing frame-ancestors on {$uri}");
            self::assertStringContainsString("object-src 'none'", $csp, "Missing object-src on {$uri}");
        }
    }

    public function test_api_responses_set_security_headers_and_prevent_proxy_caching(): void
    {
        $health = $this->getJson('/api/health');
        $health->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
        self::assertFalse($health->headers->has('Content-Security-Policy'));

        $unauth = $this->getJson('/api/user');
        $unauth->assertUnauthorized()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $cacheControl = strtolower((string) $unauth->headers->get('Cache-Control'));
        self::assertStringContainsString('no-store', $cacheControl);
    }

    public function test_public_guest_order_lookup_is_rate_limited(): void
    {
        $route = app('router')->getRoutes()->match(
            \Illuminate\Http\Request::create('/api/web/orders/KA-TEST-1', 'GET')
        );
        self::assertContains('throttle:60,1', $route->gatherMiddleware());
    }
}
