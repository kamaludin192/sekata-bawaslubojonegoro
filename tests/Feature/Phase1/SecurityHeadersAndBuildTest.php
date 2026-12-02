<?php

namespace Tests\Feature\Phase1;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SecurityHeadersAndBuildTest extends TestCase
{
    private const FORBIDDEN_CDNS = [
        'cdn.tailwindcss.com',
        'fonts.googleapis.com',
        'fonts.gstatic.com',
        'fonts.bunny.net',
        'unpkg.com',
        'cdn.jsdelivr.net',
        'cdnjs.cloudflare.com',
        'cdn.sheetjs.com',
    ];

    public function test_global_security_headers_and_strict_csp_are_applied(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("font-src 'self' data:", $csp);
        $this->assertStringContainsString("object-src 'self' blob:", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);

        foreach (self::FORBIDDEN_CDNS as $cdnHost) {
            $this->assertStringNotContainsString($cdnHost, $csp);
            $this->assertStringNotContainsString($cdnHost, (string) $response->getContent());
        }
    }

    public function test_session_and_cache_security_configuration_match_spec(): void
    {
        $this->assertSame(60, config('session.lifetime'));
        $this->assertTrue((bool) config('session.encrypt'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));

        // phpunit.xml sets CACHE_STORE=array & SESSION_DRIVER=array for isolated test runs;
        // verify config fallbacks and .env.example enforce file cache, database session, and production HTTPS cookie defaults.
        $cacheConfig = file_get_contents(config_path('cache.php')) ?: '';
        $this->assertStringContainsString("env('CACHE_STORE', 'file')", $cacheConfig);

        $sessionConfig = file_get_contents(config_path('session.php')) ?: '';
        $this->assertStringContainsString("env('SESSION_DRIVER', 'database')", $sessionConfig);
        $this->assertStringContainsString("env('SESSION_LIFETIME', 60)", $sessionConfig);
        $this->assertStringContainsString("env('SESSION_ENCRYPT', true)", $sessionConfig);
        $this->assertStringContainsString("env('APP_ENV', 'production') === 'production'", $sessionConfig);

        $envExample = file_get_contents(base_path('.env.example')) ?: '';
        $this->assertStringContainsString('CACHE_STORE=file', $envExample);
        $this->assertStringContainsString('SESSION_DRIVER=database', $envExample);
        $this->assertStringContainsString('SESSION_LIFETIME=60', $envExample);
        $this->assertStringContainsString('SESSION_ENCRYPT=true', $envExample);
    }

    public function test_vite_build_bundles_local_ibm_plex_fonts_with_zero_external_cdns(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath, 'Run npm run build before running Phase 1 build verification.');

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('resources/js/app.ts', $manifest);
        $this->assertArrayHasKey('resources/css/app.css', $manifest);
        $this->assertArrayHasKey('resources/js/Pages/Auth/Login.vue', $manifest);
        $this->assertArrayHasKey('resources/js/Pages/Auth/ChangePassword.vue', $manifest);
        $this->assertArrayHasKey('resources/js/Pages/Auth/TwoFactorSetup.vue', $manifest);
        $this->assertArrayHasKey('resources/js/Pages/Auth/TwoFactorChallenge.vue', $manifest);

        $builtFiles = File::allFiles(public_path('build/assets'));
        $fontNames = array_map(fn ($file) => $file->getFilename(), $builtFiles);

        $hasSansWoff2 = collect($fontNames)->contains(fn ($name) => str_contains($name, 'ibm-plex-sans') && str_ends_with($name, '.woff2'));
        $hasMonoWoff2 = collect($fontNames)->contains(fn ($name) => str_contains($name, 'ibm-plex-mono') && str_ends_with($name, '.woff2'));

        $this->assertTrue($hasSansWoff2, 'Expected bundled IBM Plex Sans .woff2 asset in public/build/assets.');
        $this->assertTrue($hasMonoWoff2, 'Expected bundled IBM Plex Mono .woff2 asset in public/build/assets.');

        foreach ($builtFiles as $file) {
            if (! in_array($file->getExtension(), ['css', 'js'], true)) {
                continue;
            }

            $contents = file_get_contents($file->getPathname()) ?: '';
            foreach (self::FORBIDDEN_CDNS as $cdnHost) {
                $this->assertStringNotContainsString(
                    $cdnHost,
                    $contents,
                    "Unexpected external CDN [{$cdnHost}] found in {$file->getFilename()}."
                );
            }
        }
    }
}
