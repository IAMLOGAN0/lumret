<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class ProblemDetailsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('public')->group(function (): void {
            Route::post('/api/v1/_test/validate', static function (Request $request): array {
                $request->validate(['name' => ['required', 'string', 'max:5']]);

                return ['ok' => true];
            });
            Route::get('/api/v1/_test/explode', static function (): never {
                throw new RuntimeException('secret internal detail: db password hunter2');
            });
            Route::get('/api/v1/_test/forbidden', static fn () => abort(403));
        });
    }

    #[Test]
    public function unknown_api_route_returns_problem_404(): void
    {
        $response = $this->get('/api/v1/nope');

        $response->assertStatus(404)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'about:blank',
                'title' => 'Not Found',
                'status' => 404,
                'instance' => 'urn:lumret:request:'.$response->headers->get('X-Request-Id'),
                'request_id' => $response->headers->get('X-Request-Id'),
            ]);
    }

    #[Test]
    public function wrong_method_returns_problem_405_with_allow_header(): void
    {
        $response = $this->post('/health/live');

        $response->assertStatus(405)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('title', 'Method Not Allowed');
        $this->assertStringContainsString('GET', (string) $response->headers->get('Allow'));
    }

    #[Test]
    public function validation_errors_return_problem_422_with_field_errors(): void
    {
        $this->postJson('/api/v1/_test/validate', ['name' => 'far too long'])
            ->assertStatus(422)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'urn:lumret:problem:validation-failed')
            ->assertJsonPath('status', 422)
            ->assertJsonStructure(['errors' => ['name']]);
    }

    #[Test]
    public function http_exceptions_keep_their_status(): void
    {
        $this->get('/api/v1/_test/forbidden')
            ->assertStatus(403)
            ->assertJsonPath('title', 'Forbidden');
    }

    #[Test]
    public function unexpected_errors_do_not_leak_details_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        $this->app->forgetInstance(\App\Kernel\Errors\ProblemRenderer::class);

        $response = $this->get('/api/v1/_test/explode');

        $response->assertStatus(500)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('title', 'Internal Server Error')
            ->assertJsonMissingPath('detail')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception');
        $this->assertStringNotContainsString('hunter2', (string) $response->getContent());
    }

    #[Test]
    public function unexpected_errors_show_the_message_only_in_debug_mode(): void
    {
        config(['app.debug' => true]);
        $this->app->forgetInstance(\App\Kernel\Errors\ProblemRenderer::class);

        $this->get('/api/v1/_test/explode')
            ->assertStatus(500)
            ->assertJsonPath('detail', 'RuntimeException: secret internal detail: db password hunter2');
    }
}
