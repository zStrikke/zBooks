<?php

use App\Enums\BookCondition;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;

/*
| Editar un libro (#110, #291, ADR-0024): los datos, solo quien lo registró y en los
| 5 minutos siguientes (con ISBN, solo la nota); el estado, quien lo tiene, siempre.
| El ZBID no cambia nunca.
*/

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->book = Book::factory()
        ->for(Work::factory()->state(['title' => 'La sombra del vento', 'author' => 'Carlos Ruiz', 'language' => 'es']))
        ->create(['registered_by' => $this->user->id, 'current_holder_id' => $this->user->id, 'condition' => BookCondition::Good, 'note' => 'Nota vieja']);
    $this->zbid = $this->book->code()->formatted();
});

function correctedData(array $changes = []): array
{
    return ['title' => 'La sombra del viento', 'author' => 'Carlos Ruiz Zafón', 'language' => 'es', 'condition' => 'used', 'note' => 'Nota nueva', ...$changes];
}

describe('acceso', function () {
    it('pide sesión', function () {
        $this->get("/b/{$this->zbid}/edit")->assertRedirect('/login');
        $this->patch("/b/{$this->zbid}", correctedData())->assertRedirect('/login');
    })->group('critico');

    it('quien no lo registró ni lo tiene recibe un 404 y no cambia nada', function () {
        $other = User::factory()->create();

        $this->actingAs($other)->get("/b/{$this->zbid}/edit")->assertNotFound();
        $this->actingAs($other)->patch("/b/{$this->zbid}", correctedData())->assertNotFound();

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

    it('en la ficha, el botón dice cuál de las dos pantallas toca', function () {
        $this->actingAs($this->user)->get("/b/{$this->zbid}")->assertSeeText('Corregir datos');

        $this->travel(6)->minutes();

        $this->actingAs($this->user)->get("/b/{$this->zbid}")
            ->assertSeeText('Cambiar el estado')
            ->assertDontSeeText('Corregir datos');
    });
});

describe('corregir', function () {
    it('guarda los cambios y vuelve a la ficha con un aviso', function () {
        $this->actingAs($this->user)
            ->patch("/b/{$this->zbid}", correctedData())
            ->assertRedirect("/b/{$this->zbid}");

        $book = $this->book->fresh();
        expect($book->work->title)->toBe('La sombra del viento')
            ->and($book->work->author)->toBe('Carlos Ruiz Zafón')
            ->and($book->condition)->toBe(BookCondition::Used)
            ->and($book->note)->toBe('Nota nueva');

        $this->actingAs($this->user)->followingRedirects()->patch("/b/{$this->zbid}", correctedData())
            ->assertSeeText('Datos corregidos.')
            ->assertDontSee('data-banner', false);
    });

    it('el ZBID no cambia aunque se intente', function () {
        $this->actingAs($this->user)->patch("/b/{$this->zbid}", correctedData(['zbid' => 'ZZZZZZZZ']));

        expect($this->book->fresh()->zbid)->toBe($this->book->zbid);
    })->group('critico');

    it('sin ISBN, corrige su obra, que es solo suya', function () {
        $this->actingAs($this->user)->patch("/b/{$this->zbid}", correctedData());

        expect(Work::count())->toBe(1)->and($this->book->fresh()->work_id)->toBe($this->book->work_id);
    });

    it('con ISBN, el título, el autor y el idioma no se tocan, aunque se envíen; el estado y la nota, sí', function () {
        $this->book->work->update(['isbn' => '9780306406157']);
        $other = Book::factory()->create(['work_id' => $this->book->work_id]);

        $this->actingAs($this->user)->patch("/b/{$this->zbid}", correctedData(['language' => 'en']))->assertSessionHasNoErrors();

        $mine = $this->book->fresh();
        expect($mine->work_id)->toBe($other->work_id)
            ->and($mine->work->only(['title', 'author', 'language', 'isbn']))->toBe(['title' => 'La sombra del vento', 'author' => 'Carlos Ruiz', 'language' => 'es', 'isbn' => '9780306406157'])
            ->and($mine->condition)->toBe(BookCondition::Used)
            ->and($mine->note)->toBe('Nota nueva')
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

    it('valida como al registrar', function (array $changes, string $field) {
        $this->actingAs($this->user)
            ->from("/b/{$this->zbid}/edit")
            ->patch("/b/{$this->zbid}", correctedData($changes))
            ->assertRedirect("/b/{$this->zbid}/edit")
            ->assertSessionHasErrors($field);

        expect($this->book->fresh()->work->title)->toBe('La sombra del vento');
    })->with([
        'sin título' => [['title' => ''], 'title'],
        'nota de más de 280' => [['note' => str_repeat('a', 281)], 'note'],
        'estado inventado' => [['condition' => 'roto'], 'condition'],
    ]);
});

describe('quién corrige qué y cuándo (#291)', function () {
    it('quien lo registró, sin ISBN, ve cuántos minutos le quedan', function () {
        $this->travel(90)->seconds();

        $this->actingAs($this->user)->get("/b/{$this->zbid}/edit")
            ->assertSeeText(['Te quedan 4 minutos', 'Pasados 5 minutos, ya no se podrán cambiar.']);
    });

    it('pasados los 5 minutos, quien lo registró ya no corrige los datos, solo el estado', function () {
        $this->travel(6)->minutes();

        $this->actingAs($this->user)->patch("/b/{$this->zbid}", ['condition' => 'used'])->assertSessionHasNoErrors();

        $book = $this->book->fresh();
        expect($book->work->title)->toBe('La sombra del vento')
            ->and($book->note)->toBe('Nota vieja')
            ->and($book->condition)->toBe(BookCondition::Used);
    })->group('critico');

    it('pasados los 5 minutos, el formulario de corregir avisa en vez de guardar a medias', function () {
        $this->travel(6)->minutes();

        $this->actingAs($this->user)->from("/b/{$this->zbid}/edit")
            ->patch("/b/{$this->zbid}", correctedData())
            ->assertRedirect("/b/{$this->zbid}/edit")
            ->assertSessionHasErrors('window');

        expect($this->book->fresh()->only(['note', 'condition']))->toBe(['note' => 'Nota vieja', 'condition' => BookCondition::Good]);
    });

    it('pasados los 5 minutos, la pantalla es «Cambiar el estado»: los datos, sin campos', function () {
        $this->travel(6)->minutes();

        $this->actingAs($this->user)->get("/b/{$this->zbid}/edit")
            ->assertSeeText(['Cambiar el estado', 'La sombra del vento', 'Nota vieja', 'Estos datos ya no se cambian aquí.'])
            ->assertDontSeeText('Te quedan')
            ->assertDontSee('name="title"', false)
            ->assertDontSee('name="note"', false)
            ->assertSee('name="condition"', false);
    });

    it('con ISBN, quien lo registró corrige la nota en los 5 minutos, pero no después', function () {
        $this->book->work->update(['isbn' => '9780306406157']);

        $this->actingAs($this->user)->patch("/b/{$this->zbid}", correctedData(['note' => 'Primera']));
        $this->travel(6)->minutes();
        $this->actingAs($this->user)->patch("/b/{$this->zbid}", ['condition' => 'worn']);

        expect($this->book->fresh()->only(['note', 'condition']))->toBe(['note' => 'Primera', 'condition' => BookCondition::Worn]);
    });

    it('otro poseedor nunca corrige los datos ni la nota, aunque los envíe; el estado, sí', function () {
        $holder = User::factory()->create();
        $this->book->forceFill(['current_holder_id' => $holder->id])->save();

        $this->actingAs($holder)->patch("/b/{$this->zbid}", ['condition' => 'used', 'title' => 'Otro'])->assertSessionHasNoErrors();
        $this->actingAs($holder)->patch("/b/{$this->zbid}", correctedData())->assertSessionHasErrors('window');

        $book = $this->book->fresh();
        expect($book->work->title)->toBe('La sombra del vento')
            ->and($book->note)->toBe('Nota vieja')
            ->and($book->condition)->toBe(BookCondition::Used);
    })->group('critico');

    it('quien lo registró y ya no lo tiene corrige los datos en los 5 minutos, pero no el estado', function () {
        $this->book->forceFill(['current_holder_id' => User::factory()->create()->id])->save();

        $this->actingAs($this->user)->get("/b/{$this->zbid}/edit")->assertOk()->assertDontSee('name="condition"', false);
        $this->actingAs($this->user)->patch("/b/{$this->zbid}", correctedData())->assertSessionHasNoErrors();

        $book = $this->book->fresh();
        expect($book->work->title)->toBe('La sombra del viento')
            ->and($book->condition)->toBe(BookCondition::Good);

        $this->travel(6)->minutes();
        $this->actingAs($this->user)->get("/b/{$this->zbid}/edit")->assertNotFound();
    });

    it('quien lo registró y ya no lo tiene ve el botón en la ficha, solo en los 5 minutos', function () {
        $this->book->forceFill(['current_holder_id' => User::factory()->create()->id])->save();

        $this->actingAs($this->user)->get("/b/{$this->zbid}")->assertSee(route('books.edit', $this->zbid), false);

        $this->travel(6)->minutes();
        $this->actingAs($this->user)->get("/b/{$this->zbid}")->assertDontSee(route('books.edit', $this->zbid), false);
    });

    it('si se le acaban los minutos con el formulario abierto y ya no lo tiene, el aviso le llega en la ficha', function () {
        $this->book->forceFill(['current_holder_id' => User::factory()->create()->id])->save();
        $this->travel(6)->minutes();

        $this->actingAs($this->user)->from("/b/{$this->zbid}/edit")->followingRedirects()
            ->patch("/b/{$this->zbid}", correctedData())
            ->assertOk()
            ->assertSeeText('Ya han pasado los 5 minutos para corregir sus datos.');

        expect($this->book->fresh()->work->title)->toBe('La sombra del vento');
    });

    it('al guardar solo el estado, el aviso dice «Estado guardado.»', function () {
        $this->travel(6)->minutes();

        $this->actingAs($this->user)->followingRedirects()->patch("/b/{$this->zbid}", ['condition' => 'used'])
            ->assertSeeText('Estado guardado.')
            ->assertDontSeeText('Datos corregidos.');
    });

    it('un libro sin poseedor (lo capturó un invitado): nadie cambia el estado', function () {
        $this->book->forceFill(['current_holder_id' => null])->save();
        $this->travel(6)->minutes();

        $this->actingAs($this->user)->patch("/b/{$this->zbid}", ['condition' => 'used'])->assertNotFound();

        expect($this->book->fresh()->condition)->toBe(BookCondition::Good);
    });
});
