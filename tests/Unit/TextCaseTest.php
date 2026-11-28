<?php

use App\Books\TextCase;

/*
| Mayúsculas de lo que llega de Open Library (#111): títulos como en español,
| autores con cada nombre en mayúscula, y lo que ya viene bien no se toca
*/

it('arregla los títulos que vienen todo en minúsculas o todo en mayúsculas', function (string $entrada, string $salida) {
    expect(TextCase::title($entrada))->toBe($salida);
})->with([
    'minúsculas' => ['la sombra del viento', 'La sombra del viento'],
    'mayúsculas' => ['CIEN AÑOS DE SOLEDAD', 'Cien años de soledad'],
    'con tilde al principio' => ['él y yo', 'Él y yo'],
    'ya bien' => ['El nombre de la rosa', 'El nombre de la rosa'],
    'con nombre propio' => ['Viaje a Ítaca', 'Viaje a Ítaca'],
    'solo números' => ['1984', '1984'],
]);

it('arregla los autores, con las partículas en minúscula', function (string $entrada, string $salida) {
    expect(TextCase::author($entrada))->toBe($salida);
})->with([
    'minúsculas' => ['gabriel garcía márquez', 'Gabriel García Márquez'],
    'mayúsculas' => ['CARLOS RUIZ ZAFÓN', 'Carlos Ruiz Zafón'],
    'con «de»' => ['miguel de cervantes', 'Miguel de Cervantes'],
    'con guion' => ['jean-paul sartre', 'Jean-Paul Sartre'],
    'ya bien' => ['Ursula K. Le Guin', 'Ursula K. Le Guin'],
]);
