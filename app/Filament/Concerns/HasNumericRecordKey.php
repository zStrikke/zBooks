<?php

namespace App\Filament\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Las fichas del panel van por id (/admin/users/42). PostgreSQL rechaza
 * comparar un bigint con texto (/admin/users/create daba un 500): si la clave
 * no es un id válido (un entero positivo que cabe en un bigint), no hay
 * registro y Filament responde 404.
 */
trait HasNumericRecordKey
{
    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        $isId = filter_var($key, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;

        return $isId ? parent::resolveRecordRouteBinding($key, $modifyQuery) : null;
    }
}
