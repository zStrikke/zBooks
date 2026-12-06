<?php

use Illuminate\Support\Facades\DB;

/*
| Índices en las claves foráneas que más se consultan (#308). PostgreSQL no indexa las
| FK por su cuenta: si alguien quita uno, este test lo dice antes de que se note en
| producción.
*/

it('existen los índices de las claves foráneas más consultadas', function (string $table, string $columns) {
    $definitions = DB::table('pg_indexes')->where('tablename', $table)->pluck('indexdef');

    expect($definitions->contains(fn (string $def) => str_ends_with($def, "USING btree ({$columns})")))->toBeTrue();
})->with([
    'tope diario' => ['books', 'registered_by, created_at'],
    'ejemplares de una obra' => ['books', 'work_id'],
    'insignias' => ['journal_entries', 'user_id, type'],
    'reseñas de un usuario' => ['reviews', 'user_id'],
]);
