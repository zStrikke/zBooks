<?php

use App\Http\Requests\Books\CaptureBookRequest;
use App\Http\Requests\Books\ReleaseBookRequest;
use App\Http\Requests\Books\StoreBookRequest;
use App\Http\Requests\Books\UpdateBookRequest;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;

/*
| Form Requests de los libros (#180): la forma de los datos se valida antes de
| llegar a la Action. Las reglas de dominio (quién lo tiene, bloqueos) siguen en
| la Action y se prueban en los tests de cada formulario.
*/

describe('registrar', function () {
    $valid = ['isbn' => '978-84-376-0494-7', 'title' => 'Rayuela', 'author' => 'Julio Cortázar', 'language' => 'es', 'condition' => 'good', 'note' => 'Subrayado a lápiz.'];

    it('acepta un libro completo y uno con solo título y autor', function () use ($valid) {
        $rules = (new StoreBookRequest)->rules();

        expect(failedFields($rules, $valid))->toBe([])
            ->and(failedFields($rules, ['title' => 'Rayuela', 'author' => 'Julio Cortázar']))->toBe([]);
    });

    it('rechaza lo que no tiene forma de libro', function (array $data, string $field) use ($valid) {
        expect(failedFields((new StoreBookRequest)->rules(), [...$valid, ...$data]))->toBe([$field]);
    })->with([
        'sin título' => [['title' => ''], 'title'],
        'sin autor' => [['author' => ''], 'author'],
        'título larguísimo' => [['title' => str_repeat('a', 256)], 'title'],
        'ISBN con mal dígito de control' => [['isbn' => '978-84-376-0494-8'], 'isbn'],
        'idioma inventado' => [['language' => 'klingon'], 'language'],
        'estado inventado' => [['condition' => 'roto'], 'condition'],
        'nota larguísima' => [['note' => str_repeat('a', Book::NOTE_MAX + 1)], 'note'],
    ]);
});

describe('corregir', function () {
    it('sin ISBN se corrigen también los datos de la obra', function () {
        $rules = UpdateBookRequest::rulesFor(canEditWork: true);

        expect(array_keys($rules))->toEqualCanonicalizing(['title', 'author', 'language', 'condition', 'note'])
            ->and(failedFields($rules, ['title' => '', 'author' => 'Cortázar']))->toBe(['title']);
    });

    it('con ISBN solo el estado y la nota: lo demás ni se valida', function () {
        $rules = UpdateBookRequest::rulesFor(canEditWork: false);

        expect(array_keys($rules))->toEqualCanonicalizing(['condition', 'note'])
            ->and(failedFields($rules, ['title' => str_repeat('a', 300), 'note' => 'Bien']))->toBe([]);
    });

    it('el ISBN no se corrige nunca', function () {
        expect(UpdateBookRequest::rulesFor(canEditWork: true))->not->toHaveKey('isbn');
    });
});

describe('liberar', function () {
    $valid = ['latitude' => '41.387917', 'longitude' => '2.185167', 'place_name' => 'Banco junto a la Cascada', 'hint' => 'Debajo del banco verde.'];

    it('acepta un punto con su sitio, y la pista es opcional', function () use ($valid) {
        $rules = (new ReleaseBookRequest)->rules();

        expect(failedFields($rules, $valid))->toBe([])
            ->and(failedFields($rules, [...$valid, 'hint' => null]))->toBe([]);
    });

    it('rechaza puntos imposibles, sitios vacíos o largos y enlaces', function (array $data, string $field) use ($valid) {
        expect(failedFields((new ReleaseBookRequest)->rules(), [...$valid, ...$data]))->toBe([$field]);
    })->with([
        'latitud fuera del mapa' => [['latitude' => '91'], 'latitude'],
        'longitud que no es un número' => [['longitude' => 'este'], 'longitude'],
        'sin nombre del sitio' => [['place_name' => ''], 'place_name'],
        'sitio larguísimo' => [['place_name' => str_repeat('a', 121)], 'place_name'],
        'un enlace en la pista' => [['hint' => 'mira https://spam.example'], 'hint'],
    ]);
});

describe('capturar', function () {
    $keep = ['comment' => 'Estaba en Sants.', 'found' => 'none', 'outcome' => 'keep'];

    it('sin decir dónde, no pide sitio ni punto', function () use ($keep) {
        expect(failedFields(CaptureBookRequest::rulesFor(guest: false), $keep))->toBe([]);
    });

    it('con ciudad o punto pide el sitio y sus coordenadas', function (string $found) use ($keep) {
        expect(failedFields(CaptureBookRequest::rulesFor(guest: false), [...$keep, 'found' => $found]))
            ->toEqualCanonicalizing(['found_latitude', 'found_longitude', 'found_place']);
    })->with(['city', 'point']);

    it('si ya lo ha dejado, pide dónde lo ha dejado', function () use ($keep) {
        expect(failedFields(CaptureBookRequest::rulesFor(guest: false), [...$keep, 'outcome' => 'left']))
            ->toEqualCanonicalizing(['left_latitude', 'left_longitude', 'left_place']);
    });

    it('rechaza opciones inventadas y enlaces en el comentario', function (array $data, string $field) use ($keep) {
        // Con un «dónde» inventado también se piden las coordenadas: lo que importa es que falle él
        expect(failedFields(CaptureBookRequest::rulesFor(guest: false), [...$keep, ...$data]))->toContain($field);
    })->with([
        'dónde inventado' => [['found' => 'luna'], 'found'],
        'qué hace inventado' => [['outcome' => 'tirarlo'], 'outcome'],
        'comentario larguísimo' => [['comment' => str_repeat('a', 281)], 'comment'],
        'un enlace en el comentario' => [['comment' => 'www.spam.example'], 'comment'],
    ]);

    it('el email para reclamarla solo se valida a un invitado que se lo queda', function () use ($keep) {
        $bad = [...$keep, 'email' => 'no-es-un-email'];

        expect(failedFields(CaptureBookRequest::rulesFor(guest: true), $bad))->toBe(['email'])
            ->and(failedFields(CaptureBookRequest::rulesFor(guest: true), [...$bad, 'outcome' => 'left', 'left_latitude' => '41.4', 'left_longitude' => '2.1', 'left_place' => 'Bar']))->toBe([])
            ->and(failedFields(CaptureBookRequest::rulesFor(guest: false), $bad))->toBe([]);
    });
});

describe('antes de validar, el libro', function () {
    beforeEach(function () {
        $this->owner = User::factory()->create();
        $this->other = User::factory()->create();
        $this->book = Book::factory()->for(Work::factory())->create(['registered_by' => $this->owner->id, 'current_holder_id' => $this->owner->id]);
        $this->zbid = $this->book->code()->formatted();
    });

    it('si no existe, da 404 aunque los datos no valgan', function (string $method, string $route) {
        $this->actingAs($this->owner)->{$method}(route($route, '0000-0000'), [])->assertNotFound();
    })->with([
        'corregir' => ['patch', 'books.update'],
        'liberar' => ['post', 'books.release.store'],
        'capturar' => ['post', 'books.catch.store'],
    ]);

    it('si no es suyo, corregir o liberar da 404 y no enseña errores de validación', function (string $method, string $route) {
        $this->actingAs($this->other)->{$method}(route($route, $this->zbid), [])
            ->assertNotFound()
            ->assertSessionHasNoErrors();
    })->with([
        'corregir' => ['patch', 'books.update'],
        'liberar' => ['post', 'books.release.store'],
    ]);
});
