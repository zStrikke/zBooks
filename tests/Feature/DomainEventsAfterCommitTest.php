<?php

use App\Events\BookRegistered;
use App\Models\Book;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/*
| Los eventos de dominio esperan al commit (#266, ADR-0023). Sin Event::fake(),
| que los apunta al momento: aquí llegan de verdad a un listener.
*/

it('un evento lanzado en una transacción que se deshace no llega a nadie', function () {
    $received = 0;
    Event::listen(BookRegistered::class, function () use (&$received): void {
        $received++;
    });
    $book = Book::factory()->create();

    try {
        DB::transaction(function () use ($book, &$received): void {
            BookRegistered::dispatch($book);
            expect($received)->toBe(0);
            throw new RuntimeException('Algo falla después');
        });
    } catch (RuntimeException) {
    }
    expect($received)->toBe(0);

    DB::transaction(fn () => BookRegistered::dispatch($book));
    expect($received)->toBe(1);
});
