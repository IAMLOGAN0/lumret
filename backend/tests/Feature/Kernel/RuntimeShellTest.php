<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use App\Kernel\Runtime\RuntimeAssets;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class RuntimeShellTest extends TestCase
{
    private string $manifest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manifest = tempnam(sys_get_temp_dir(), 'lumret-manifest-') ?: throw new RuntimeException('tempnam failed');
        file_put_contents($this->manifest, json_encode([
            'src/main.ts' => ['file' => 'assets/runtime-Abc123.js', 'isEntry' => true],
        ]));
        $this->useManifest($this->manifest);
    }

    protected function tearDown(): void
    {
        @unlink($this->manifest);
        parent::tearDown();
    }

    private function useManifest(string $path): void
    {
        config(['lumret.runtime.manifest' => $path]);
        $this->app->forgetInstance(RuntimeAssets::class);
    }

    #[Test]
    public function the_preview_page_renders_server_side_with_the_runtime_script_and_its_nonce(): void
    {
        $response = $this->get('/r/_shell');

        $response->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8');
        $html = (string) $response->getContent();
        $this->assertStringContainsString('<html lang="en" class="no-js">', $html);
        $this->assertStringContainsString('<h1>Public page preview</h1>', $html);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9+\\/=]{24})'/", $csp);
        $this->assertSame(1, preg_match("/'nonce-([^']+)'/", $csp, $m));
        $this->assertStringContainsString(
            '<script type="module" src="/runtime/assets/runtime-Abc123.js" nonce="'.($m[1] ?? '').'"></script>',
            $html,
        );
    }

    #[Test]
    public function public_pages_send_strict_security_headers(): void
    {
        $response = $this->get('/r/_shell');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        foreach (["default-src 'self'", "object-src 'none'", "base-uri 'none'", "frame-ancestors 'none'", "form-action 'self'"] as $directive) {
            $this->assertStringContainsString($directive, $csp);
        }
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
    }

    #[Test]
    public function every_response_gets_a_fresh_nonce(): void
    {
        $first = $this->get('/r/_shell')->headers->get('Content-Security-Policy');
        $second = $this->get('/r/_shell')->headers->get('Content-Security-Policy');

        $this->assertNotSame($first, $second);
    }

    #[Test]
    public function without_a_runtime_build_the_page_still_works_without_script(): void
    {
        $this->useManifest('/nonexistent/manifest.json');

        $response = $this->get('/r/_shell')->assertOk();

        $this->assertStringNotContainsString('<script', (string) $response->getContent());
        $this->assertStringContainsString('Public page preview', (string) $response->getContent());
    }

    #[Test]
    public function a_manifest_entry_outside_the_assets_folder_is_ignored(): void
    {
        file_put_contents($this->manifest, json_encode(['src/main.ts' => ['file' => '../../evil.js']]));
        $this->useManifest($this->manifest);

        $this->assertStringNotContainsString('<script', (string) $this->get('/r/_shell')->getContent());
    }

    #[Test]
    public function the_preview_does_not_exist_in_production(): void
    {
        $this->app->instance('env', 'production');

        $this->get('/r/_shell')->assertNotFound();
    }
}
