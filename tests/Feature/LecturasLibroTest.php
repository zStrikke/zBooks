<?php

use App\Actions\Books\FindCaughtEntry;
use App\Actions\Books\ShowBook;
use App\Actions\Books\ShowShelf;
use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Models\Book;
use App\Models\User;
use App\Models\Work;

/*
| Las lecturas con lógica de la ficha y de Mis libros, en Actions (#195): lo que
| reutilizará la API (v0.12.0). Las páginas se prueban en MisLibrosTest,
| ViajeFichaTest y CapturarLibroTest; aquí, lo que devuelve cada Action.
*/

beforeEach(function () {
    $this->ana = User::factory()->create();
    $this->marcos = User::factory()->create();
});

function heldBy(User $user, array $attributes = []): Book
{
    $book = Book::factory()->for(Work::factory())
        ->create(['registered_by' => $user->id, 'current_holder_id' => $user->id, ...$attributes]);
    $book->journalEntries()->create(['user_id' => $user->id, 'type' => JournalEntryType::Registered]);

    return $book;
}

describe('ShowShelf', function () {
    it('separa los que tengo de los que registré y ya están de viaje', function () {
        $mine = heldBy($this->ana);
        $away = heldBy($this->ana, ['current_holder_id' => $this->marcos->id]);
        heldBy($this->marcos);

        $shelf = app(ShowShelf::class)->for($this->ana);

        expect($shelf['books']->pluck('id')->all())->toBe([$mine->id])
            ->and($shelf['travelling']->pluck('id')->all())->toBe([$away->id]);
    });
});

describe('ShowBook', function () {
    it('reúne el diario en orden, el recorrido y, sin liberar, ningún «dónde está»', function () {
        $book = heldBy($this->ana);
        $book->journalEntries()->create(['user_id' => $this->ana->id, 'type' => JournalEntryType::Released]);

        $page = app(ShowBook::class)->show($book);

        expect($page['entries']->pluck('type')->all())->toBe([JournalEntryType::Registered, JournalEntryType::Released])
            ->and($page['whereabouts'])->toBeNull()
            ->and($page['journey']->stops)->toBeArray();
    });
});

describe('FindCaughtEntry', function () {
    beforeEach(function () {
        $this->book = heldBy($this->ana, ['status' => BookStatus::Caught, 'current_holder_id' => null]);
        $this->mine = $this->book->journalEntries()->create(['user_id' => $this->marcos->id, 'type' => JournalEntryType::Caught]);
        $this->guest = $this->book->journalEntries()->create(['by_guest' => true, 'type' => JournalEntryType::Caught]);
    });

    it('encuentra la captura de quien la acaba de hacer', function () {
        $find = app(FindCaughtEntry::class);

        expect($find->find($this->book, $this->marcos, $this->mine->id)?->id)->toBe($this->mine->id)
            ->and($find->find($this->book, null, $this->guest->id)?->id)->toBe($this->guest->id);
    });

    it('no enseña la captura de otro ni una entrada que no es una captura', function () {
        $find = app(FindCaughtEntry::class);
        $registered = $this->book->journalEntries()->where('type', JournalEntryType::Registered)->value('id');

        expect($find->find($this->book, $this->ana, $this->mine->id))->toBeNull()
            ->and($find->find($this->book, null, $this->mine->id))->toBeNull()
            ->and($find->find($this->book, $this->ana, $registered))->toBeNull()
            ->and($find->find($this->book, null, null))->toBeNull();
    })->group('critico');
});
