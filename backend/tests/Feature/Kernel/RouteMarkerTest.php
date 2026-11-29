<?php

declare(strict_types=1);

namespace Tests\Feature\Kernel;

use App\Kernel\Http\Middleware\MarkPublic;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Deny by default: every registered route must be authenticated or explicitly marked public.
 */
final class RouteMarkerTest extends TestCase
{
    #[Test]
    public function every_route_is_authenticated_or_explicitly_public(): void
    {
        $router = $this->app->make(Router::class);
        $routes = $router->getRoutes()->getRoutes();
        $this->assertNotEmpty($routes);

        $unmarked = [];
        foreach ($routes as $route) {
            if (! $this->isMarked($route, $router)) {
                $unmarked[] = implode('|', $route->methods()).' '.$route->uri();
            }
        }

        $this->assertSame([], $unmarked, 'Routes without auth middleware or "public" marker');
    }

    #[Test]
    public function the_health_routes_are_explicitly_public(): void
    {
        $router = $this->app->make(Router::class);

        foreach (['health/live', 'health/ready'] as $uri) {
            $route = $router->getRoutes()->match(\Illuminate\Http\Request::create('/'.$uri));
            $this->assertContains(MarkPublic::ALIAS, $route->gatherMiddleware(), $uri);
        }
    }

    private function isMarked(Route $route, Router $router): bool
    {
        foreach ($route->gatherMiddleware() as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }
            if ($middleware === MarkPublic::ALIAS || $middleware === MarkPublic::class) {
                return true;
            }
            if ($middleware === 'auth' || str_starts_with($middleware, 'auth:')) {
                return true;
            }
        }

        return false;
    }
}
