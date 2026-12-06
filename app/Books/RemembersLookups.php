<?php

namespace App\Books;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * La caché de los clientes de BookLookup (#111, #328): lo que encuentran, y lo que no,
 * se guarda una semana; un fallo de red no, para volver a probar la próxima vez.
 */
trait RemembersLookups
{
    /**
     * @param  Closure(): (array{title: string, author: string, language: string|null, cover_url: string|null}|false|null)  $fetch
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}|false|null
     */
    private function remember(string $key, Closure $fetch): array|false|null
    {
        /** @var array{title: string, author: string, language: string|null, cover_url: string|null}|false|null $cached */
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached;
        }

        $result = $fetch();
        if ($result !== null) {
            Cache::put($key, $result, now()->addDays(7));
        }

        return $result;
    }
}
