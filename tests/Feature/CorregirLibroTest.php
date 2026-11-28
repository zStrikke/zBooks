<?php

use App\Enums\BookCondition;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;

/*
| Corregir los datos de un libro (#110, ADR-0017): solo el poseedor, el ZBID no
| cambia y, si tiene ISBN, el título, el autor y el idioma son los de la obra
*/

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->book = Book::factory()
        ->for(Work::factory()->state(['title' => 'La sombra del vento', 'author' => 'Carlos Ruiz', 'language' => 'es']))
        ->create(['registered_by' => $this->user->id, 'current_holder_id' => $this->user->id, 'condition' => BookCondition::Good, 'note' => 'Nota vieja']);
    $this->zbid = $this->book->code()->formatted();
});

function datosCorregidos(array $cambios = []): array
{
    return ['title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón', 'language' => 'es', 'condition' => 'used', 'note' => 'Nota nueva', ...$cambios];
}

describe('acceso', function () {
    it('pide sesión', function () {
        $this->get("/b/{$this->zbid}/edit")->assertRedirect('/login');
        $this->patch("/b/{$this->zbid}", datosCorregidos())->assertRedirect('/login');
    })->group('critico');

    it('solo el poseedor: los demás reciben un 404 y no cambia nada', function () {
        $otro = User::factory()->create();

        $this->actingAs($otro)->get("/b/{$this->zbid}/edit")->assertNotFound();
        $this->actingAs($otro)->patch("/b/{$this->zbid}", datosCorregidos())->assertNotFound();

        expect($this->book->fresh()->work->title)->toBe('La sombra del vento');
    })->group('critico');

    it('el formulario sale relleno con lo que hay ahora', function () {
        $this->actingAs($this->user)->get("/b/{$this->zbid}/edit")
            ->assertOk()
            ->assertSeeText(['Corregir datos', $this->zbid, 'No cambia'])
            ->assertSee('value="La sombra del vento"', false)
            ->assertSee('Nota vieja');
    });

    it('la ficha del poseedor enlaza a corregir', function () {
        $this->actingAs($this->user)->get("/b/{$this->zbid}")->assertSee(route('books.edit', $this->zbid), false);
    });
});

describe('corregir', function () {
    it('guarda los cambios y vuelve a la ficha con un aviso', function () {
        $this->actingAs($this->user)
            ->patch("/b/{$this->zbid}", datosCorregidos())
            ->assertRedirect("/b/{$this->zbid}");

        $book = $this->book->fresh();
        expect($book->work->title)->toBe('La sombra del viento')
            ->and($book->work->author)->toBe('Carlos Ruiz Zafón')
            ->and($book->condition)->toBe(BookCondition::Used)
            ->and($book->note)->toBe('Nota nueva');

        $this->actingAs($this->user)->followingRedirects()->patch("/b/{$this->zbid}", datosCorregidos())
            ->assertSeeText('Datos corregidos.')
            ->assertDontSee('book-updated');
    });

    it('el ZBID no cambia aunque se intente', function () {
        $this->actingAs($this->user)->patch("/b/{$this->zbid}", datosCorregidos(['zbid' => 'ZZZZZZZZ']));

        expect($this->book->fresh()->zbid)->toBe($this->book->zbid);
    })->group('critico');

    it('sin ISBN, corrige su obra, que es solo suya', function () {
        $this->actingAs($this->user)->patch("/b/{$this->zbid}", datosCorregidos());

        expect(Work::count())->toBe(1)->and($this->book->fresh()->work_id)->toBe($this->book->work_id);
    });

    it('con ISBN, el título, el autor y el idioma no se tocan, aunque se envíen; el estado y la nota, sí', function () {
        $this->book->work->update(['isbn' => '9780306406157']);
        $otro = Book::factory()->create(['work_id' => $this->book->work_id]);

        $this->actingAs($this->user)->patch("/b/{$this->zbid}", datosCorregidos(['language' => 'en']))->assertSessionHasNoErrors();

        $mio = $this->book->fresh();
        expect($mio->work_id)->toBe($otro->work_id)
            ->and($mio->work->only(['title', 'author', 'language', 'isbn']))->toBe(['title' => 'La sombra del vento', 'author' => 'Carlos Ruiz', 'language' => 'es', 'isbn' => '9780306406157'])
            ->and($mio->condition)->toBe(BookCondition::Used)
            ->and($mio->note)->toBe('Nota nueva')
            ->and(Work::count())->toBe(1);
    })->group('critico');

    it('con ISBN, el formulario enseña los datos de la obra sin campos para cambiarlos', function () {
        $this->book->work->update(['isbn' => '9780306406157']);

        $this->actingAs($this->user)->get("/b/{$this->zbid}/edit")
            ->assertSeeText(['Estos datos vienen con el ISBN', 'La sombra del vento', '9780306406157'])
            ->assertDontSee('name="title"', false)
            ->assertDontSee('name="author"', false)
            ->assertSee('name="note"', false);
    });

    it('valida como al registrar', function (array $cambios, string $campo) {
        $this->actingAs($this->user)
            ->from("/b/{$this->zbid}/edit")
            ->patch("/b/{$this->zbid}", datosCorregidos($cambios))
            ->assertRedirect("/b/{$this->zbid}/edit")
            ->assertSessionHasErrors($campo);

        expect($this->book->fresh()->work->title)->toBe('La sombra del vento');
    })->with([
        'sin título' => [['title' => ''], 'title'],
        'nota de más de 280' => [['note' => str_repeat('a', 281)], 'note'],
        'estado inventado' => [['condition' => 'roto'], 'condition'],
    ]);
});
