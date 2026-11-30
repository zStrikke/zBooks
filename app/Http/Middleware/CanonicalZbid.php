<?php

namespace App\Http\Middleware;

use App\Models\Book;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La ficha y su viaje tienen una sola URL (ADR-0015): si el ZBID llega escrito de
 * otra forma (minúsculas, sin guion…), redirige (301) a la forma con guion. Va
 * después del route binding, que ya ha encontrado el ejemplar o ha dado 404.
 */
class CanonicalZbid
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $book = $route?->parameter('zbid');

        if ($route !== null && $book instanceof Book && $route->originalParameter('zbid') !== $book->code()->formatted()) {
            return redirect()->route((string) $route->getName(), $book->code()->formatted(), 301);
        }

        return $next($request);
    }
}
