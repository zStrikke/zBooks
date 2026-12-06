<?php

use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\Review;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/*
| Lo que no se asigna en masa (#320): quién tiene el libro y en qué punto del ciclo está,
| el enlace para reclamar una captura y la moderación. Las Actions los cambian con
| forceFill(), a propósito; un formulario no puede colarlos.
*/

it('no deja asignar en masa los campos que cambian solo las Actions', function (string $model, array $attributes) {
    expect(fn () => (new $model)->fill($attributes))->toThrow(MassAssignmentException::class);
})->with([
    'estado del libro' => [Book::class, ['status' => 'lost']],
    'quién tiene el libro' => [Book::class, ['current_holder_id' => 1]],
    'nota oculta' => [Book::class, ['note_hidden_at' => now()]],
    'enlace para reclamar' => [JournalEntry::class, ['claim_token_hash' => 'x']],
    'caducidad del enlace' => [JournalEntry::class, ['claim_expires_at' => now()]],
    'reseña restaurada' => [Review::class, ['restored_at' => now()]],
]);

it('en producción no lanza, pero apunta la asignación descartada en el log', function () {
    Log::spy();
    app()->detectEnvironment(fn () => 'production');

    try {
        (new AppServiceProvider(app()))->boot();
        (new Book)->fill(['status' => 'lost', 'note' => 'Hola']);
    } finally {
        // Lo estático de Eloquent, como lo deja el arranque de los tests
        Model::handleDiscardedAttributeViolationUsing(null);
        app()->detectEnvironment(fn () => 'testing');
        Model::shouldBeStrict();
    }

    Log::shouldHaveReceived('error')->withArgs(fn (string $message) => str_contains($message, '[status]'))->once();
});
