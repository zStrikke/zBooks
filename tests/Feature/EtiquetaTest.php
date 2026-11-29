<?php

use App\Books\LabelQr;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;

/*
| Etiqueta para imprimir y URL corta del QR (#32, ADR-0016)
*/

beforeEach(function () {
    $this->user = User::factory()->create(['username' => 'lectora_secreta']);
    $this->book = Book::factory()
        ->for(Work::factory()->state(['title' => 'Rayuela', 'author' => 'Julio Cortázar']))
        ->create(['registered_by' => $this->user->id, 'current_holder_id' => $this->user->id, 'note' => 'Que llegue lejos.']);
    $this->zbid = $this->book->code()->formatted();
});

describe('hoja de etiquetas', function () {
    it('pide sesión y email verificado', function () {
        $this->get("/b/{$this->zbid}/label")->assertRedirect('/login');
        $this->actingAs(User::factory()->unverified()->create())->get("/b/{$this->zbid}/label")->assertRedirect(route('verification.notice'));
    })->group('critico');

    it('solo la imprime su poseedor: los demás reciben un 404', function () {
        $this->actingAs(User::factory()->create())->get("/b/{$this->zbid}/label")->assertNotFound();
    })->group('critico');

    it('lleva el ZBID, el QR, la URL corta, la nota, las pegatinas y cómo prepararlo', function () {
        $this->actingAs($this->user)->get("/b/{$this->zbid}/label")
            ->assertOk()
            ->assertSeeText(['Rayuela · Julio Cortázar', 'Este libro está de viaje', $this->zbid, '«Que llegue lejos.»', 'Pegatinas para la contraportada', 'Tiras para el lomo', 'Cómo prepararlo', 'Imprimir o guardar como PDF'])
            ->assertSee('aria-label="Código QR de '.$this->zbid.'"', false)
            ->assertSee('/c/'.$this->book->zbid)
            ->assertSee('<svg', false)
            ->assertSee('@page { size: A4', false);
    });

    it('la ficha del poseedor enlaza a la etiqueta y enseña el QR; la pública, no', function () {
        $this->actingAs($this->user)->get("/b/{$this->zbid}")
            ->assertSee(route('books.label', $this->zbid), false)
            ->assertSee('data-qr', false);

        auth()->logout();

        $this->get("/b/{$this->zbid}")
            ->assertDontSee(route('books.label', $this->zbid), false)
            ->assertDontSee('data-qr', false);
    })->group('critico');
});

describe('URL corta del QR', function () {
    it('es estable: /c/ y el ZBID sin guion', function () {
        expect(LabelQr::url($this->book))->toBe(url('/c/'.$this->book->zbid));
    });

    it('lleva a la ficha, escriba como se escriba el código', function (string $shape) {
        $this->get('/c/'.$shape)->assertRedirect(route('books.show', $this->zbid));
    })->with([
        'sin guion' => fn () => $this->book->zbid,
        'en minúsculas' => fn () => strtolower($this->book->zbid),
        'con guion' => fn () => $this->zbid,
    ]);

    it('un código que no existe da 404', function () {
        $this->get('/c/00000000')->assertNotFound();
    });

    it('tiene el mismo límite de intentos que el buscador', function () {
        foreach (range(1, Book::SEARCH_ATTEMPTS_PER_MINUTE) as $_) {
            $this->get('/c/00000000');
        }

        $this->get('/c/00000000')->assertTooManyRequests();
    })->group('critico');
});

it('el QR es un SVG sin prólogo XML, listo para incrustar', function () {
    $svg = LabelQr::svg('https://zbooks.test/c/7K3MQ9TD');

    expect($svg)->toStartWith('<svg')->toEndWith('</svg>')->not->toContain('<?xml');
});
