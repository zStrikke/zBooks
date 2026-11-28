<?php

use App\Books\Isbn;

/*
| ISBN (#108): se guarda como ISBN-13 sin guiones, venga como venga
*/

it('acepta un ISBN-13 con o sin guiones y espacios', function (string $escrito) {
    expect(Isbn::normalize($escrito))->toBe('9780306406157');
})->with([
    'sin guiones' => '9780306406157',
    'con guiones' => '978-0-306-40615-7',
    'con espacios' => ' 978 0 306 40615 7 ',
]);

it('convierte un ISBN-10 a ISBN-13, también con X de control', function (string $isbn10, string $isbn13) {
    expect(Isbn::normalize($isbn10))->toBe($isbn13);
})->with([
    'normal' => ['0-306-40615-2', '9780306406157'],
    'con X' => ['84-376-0494-X', '9788437604947'],
    'con x minúscula' => ['843760494x', '9788437604947'],
]);

it('rechaza lo que no es un ISBN válido', function (string $escrito) {
    expect(Isbn::normalize($escrito))->toBeNull();
})->with([
    'dígito de control mal (13)' => '9780306406158',
    'dígito de control mal (10)' => '0306406153',
    'longitud rara' => '97803064061',
    'prefijo que no es de libro' => '1230306406157',
    'letras' => 'abcdefghij',
    'vacío' => '',
]);
