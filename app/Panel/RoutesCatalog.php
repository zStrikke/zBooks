<?php

namespace App\Panel;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;

/**
 * Rutas del panel (#115): método, URL, nombre, quién la atiende, middleware y
 * si piden sesión o email verificado.
 */
class RoutesCatalog
{
    /**
     * @return list<array{methods: list<string>, uri: string, name: string|null, action: string, middleware: list<string>, auth: bool, verified: bool, source: string}>
     */
    public static function all(): array
    {
        $routes = array_map(self::describe(...), Router::getRoutes()->getRoutes());
        usort($routes, fn (array $a, array $b): int => [$a['source'], $a['uri']] <=> [$b['source'], $b['uri']]);

        return $routes;
    }

    /**
     * @return array{methods: list<string>, uri: string, name: string|null, action: string, middleware: list<string>, auth: bool, verified: bool, source: string}
     */
    private static function describe(Route $route): array
    {
        $middleware = array_values(array_map(fn ($m): string => is_string($m) ? $m : class_basename($m), $route->gatherMiddleware()));
        $action = $route->getActionName();

        return [
            'methods' => array_values(array_diff($route->methods(), ['HEAD'])),
            'uri' => '/'.ltrim($route->uri(), '/'),
            'name' => $route->getName(),
            'action' => $action === 'Closure' ? 'función en routes/' : Str::after($action, 'App\\Http\\Controllers\\'),
            'middleware' => $middleware,
            'auth' => (bool) array_filter($middleware, fn (string $m): bool => str_starts_with($m, 'auth')),
            'verified' => in_array('verified', $middleware, true),
            'source' => str_starts_with($action, 'App\\') || $action === 'Closure' ? 'zBooks' : Str::before(Str::after($action, '\\'), '\\'),
        ];
    }
}
