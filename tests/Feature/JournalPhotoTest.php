<?php

use App\Enums\BookStatus;
use App\Enums\JournalEntryType;
use App\Enums\Role;
use App\Http\Antispam\GuestCaptureGuard;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| Fotos en el diario (#217): al liberar y al capturar, una por entrada, solo miembros
| verificados. Como la de la reseña (#226): reducida, WebP, sin EXIF, en el disco
| privado, y se ve solo mientras la entrada se ve.
*/

beforeEach(function () {
    Notification::fake();
    Storage::fake(JournalEntry::PHOTO_DISK);
    $this->member = User::factory()->create();
    $this->book = Book::factory()->create(['registered_by' => $this->member->id, 'current_holder_id' => $this->member->id]);
    $this->zbid = $this->book->code()->formatted();
});

function photo(): UploadedFile
{
    return UploadedFile::fake()->image('sitio.jpg', 1600, 1200);
}

function releaseWith(User $user, Book $book, ?UploadedFile $photo): TestResponse
{
    $zbid = $book->code()->formatted();

    return test()->actingAs($user)->from("/b/{$zbid}/release")->post("/b/{$zbid}/release", [
        'latitude' => 41.388, 'longitude' => 2.186, 'place_name' => 'Banco junto a la Cascada',
        'hint' => 'Debajo del banco verde.', 'photo' => $photo,
    ]);
}

/** Captura de otra persona (con cuenta o sin ella) */
function captureWith(?User $user, Book $book, array $data): TestResponse
{
    $zbid = $book->code()->formatted();
    $request = $user === null ? test() : test()->actingAs($user);

    return $request->from("/b/{$zbid}/catch")->post("/b/{$zbid}/catch", ['comment' => 'Estaba en la estación.', 'found' => 'none', 'outcome' => 'keep', ...$data]);
}

function releasedBook(): Book
{
    return Book::factory()->create(['status' => BookStatus::Released, 'current_holder_id' => null]);
}

function entryPhoto(JournalEntry $entry): array
{
    $info = getimagesizefromstring(Storage::disk(JournalEntry::PHOTO_DISK)->get($entry->photo));

    return [$info[0], $info[1], $info['mime']];
}

describe('liberar', function () {
    it('el formulario invita a enseñar dónde lo deja, con el aviso de no enseñar caras', function () {
        $this->actingAs($this->member)->get("/b/{$this->zbid}/release")
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="photo"', false)
            ->assertSeeText('Enseña dónde lo dejas')
            ->assertSeeText('Sin caras ni datos personales');
    });

    it('guarda la foto con la liberación, reducida y en WebP', function () {
        releaseWith($this->member, $this->book, photo())->assertSessionHasNoErrors();

        $entry = $this->book->journalEntries()->where('type', JournalEntryType::Released)->sole();
        expect($entry->photo)->toStartWith('journal/')->toEndWith('.webp')
            ->and(entryPhoto($entry))->toBe([1200, 900, 'image/webp']);
    });

    it('sin foto, se libera igual', function () {
        releaseWith($this->member, $this->book, null)->assertSessionHasNoErrors();

        expect($this->book->journalEntries()->where('type', JournalEntryType::Released)->sole()->photo)->toBeNull();
    });

    it('una foto que no se puede leer es un error del campo: ni se libera ni queda en el disco', function () {
        $png = UploadedFile::fake()->image('sitio.png', 80, 60);
        $broken = UploadedFile::fake()->createWithContent('sitio.png', substr((string) file_get_contents($png->getRealPath()), 0, 33).str_repeat('x', 200));

        releaseWith($this->member, $this->book, $broken)->assertSessionHasErrors('photo');

        expect($this->book->fresh()->status)->toBe(BookStatus::OnShelf);
        Storage::disk(JournalEntry::PHOTO_DISK)->assertDirectoryEmpty('/');
    });

    it('la foto sale junto a la pista en «Dónde está» y en el diario, también en la ficha pública', function () {
        releaseWith($this->member, $this->book, photo());
        $entry = $this->book->journalEntries()->where('type', JournalEntryType::Released)->sole();
        $url = route('entries.photo', $entry);

        $page = $this->get(route('books.public.show', $this->book->public_id))->assertOk();
        // Una miniatura en «Dónde está» y otra en el diario, cada una con su foto ampliada
        expect(substr_count($page->getContent(), 'data-photo-dialog'))->toBe(2)
            ->and($page->getContent())->toContain('src="'.$url.'"');
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
    });
});

describe('capturar', function () {
    it('con «Me lo quedo», la foto va con la captura', function () {
        $book = releasedBook();

        captureWith($this->member, $book, ['photo' => photo()])->assertSessionHasNoErrors();

        $caught = $book->journalEntries()->where('type', JournalEntryType::Caught)->sole();
        expect($caught->photo)->toStartWith('journal/');
    });

    it('con «Ya lo he dejado en otro sitio», la foto va con la liberación, la que dice dónde está', function () {
        $book = releasedBook();

        captureWith($this->member, $book, [
            'outcome' => 'left', 'left_latitude' => 41.98, 'left_longitude' => 2.82, 'left_place' => 'Biblioteca Carles Rahola',
            'photo' => photo(),
        ])->assertSessionHasNoErrors();

        expect($book->journalEntries()->where('type', JournalEntryType::Caught)->sole()->photo)->toBeNull()
            ->and($book->journalEntries()->where('type', JournalEntryType::Released)->latest('id')->first()->photo)->toStartWith('journal/');
    });

    it('el formulario de un miembro trae la foto y el aviso de privacidad para cuando no marca el sitio', function () {
        $book = releasedBook();

        $this->actingAs($this->member)->get('/b/'.$book->code()->formatted().'/catch')
            ->assertSee('name="photo"', false)
            ->assertSeeText('Enseña dónde lo encontraste')
            ->assertSeeText('la foto puede enseñarlo');
    });

    it('un invitado no ve el campo y, si manda una foto, no se guarda', function () {
        $book = releasedBook();

        $this->get('/b/'.$book->code()->formatted().'/catch')->assertDontSee('name="photo"', false);
        $this->travel(-10)->seconds();
        $started = GuestCaptureGuard::startedToken();
        $this->travelBack();
        captureWith(null, $book, ['photo' => photo(), GuestCaptureGuard::STARTED => $started])->assertSessionHasNoErrors();

        expect($book->journalEntries()->where('type', JournalEntryType::Caught)->value('photo'))->toBeNull();
        Storage::disk(JournalEntry::PHOTO_DISK)->assertDirectoryEmpty('/');
    });

    it('un miembro sin verificar tampoco sube fotos', function () {
        $book = releasedBook();
        $unverified = User::factory()->unverified()->create();

        $this->actingAs($unverified)->get('/b/'.$book->code()->formatted().'/catch')->assertDontSee('name="photo"', false);
        captureWith($unverified, $book, ['photo' => photo()]);

        Storage::disk(JournalEntry::PHOTO_DISK)->assertDirectoryEmpty('/');
    });
});

describe('quién la ve', function () {
    beforeEach(function () {
        releaseWith($this->member, $this->book, photo());
        $this->entry = $this->book->journalEntries()->where('type', JournalEntryType::Released)->sole();
    });

    it('oculta la entrada, la foto deja de verse (404), salvo para quien modera', function () {
        $this->entry->hide();

        $this->get(route('books.public.show', $this->book->public_id))->assertDontSee(route('entries.photo', $this->entry), false);
        $this->get(route('entries.photo', $this->entry))->assertNotFound();
        $this->actingAs(User::factory()->withRole(Role::Moderator)->create())
            ->get(route('entries.photo', $this->entry))->assertOk();
    });

    it('una entrada con solo foto, oculta, habla de la foto y no de un comentario', function () {
        $this->entry->update(['body' => null]);
        $this->entry->hide();

        $this->get(route('books.public.show', $this->book->public_id))
            ->assertSeeText('Foto oculta porque varias personas la reportaron')
            ->assertDontSeeText('Comentario oculto');
    });

    it('con el libro borrado, 404', function () {
        $this->book->delete();

        $this->get(route('entries.photo', $this->entry))->assertNotFound();
    });

    it('al borrar la entrada definitivamente, la foto se borra del disco', function () {
        $path = $this->entry->photo;

        $this->entry->forceDelete();

        Storage::disk(JournalEntry::PHOTO_DISK)->assertMissing($path);
    });

    it('una entrada con foto y sin texto también se puede reportar', function () {
        $this->entry->update(['body' => null]);

        $this->actingAs(User::factory()->create())
            ->post(route('reports.store', ['type' => 'entry', 'id' => $this->entry->id]), ['reason' => 'personal_data'])
            ->assertSessionHasNoErrors();

        expect($this->entry->reports()->count())->toBe(1);
    });

    it('en el panel, el moderador ve la foto de la entrada reportada', function () {
        $report = $this->entry->reports()->create(['user_id' => User::factory()->create()->id, 'reason' => 'spam']);

        $this->actingAs(User::factory()->withRole(Role::Moderator)->create())
            ->get("/admin/reports/{$report->id}")
            ->assertOk()
            ->assertSee(route('entries.photo', $this->entry), false);
    });
});

it('la foto de la reseña se abre ampliada, con un enlace para verla en una pestaña nueva', function () {
    Storage::fake(Review::PHOTO_DISK);
    $zbid = $this->zbid;
    $this->actingAs($this->member)->post("/b/{$zbid}/review", [
        'rating' => 5, 'body' => 'Lo encontré en un banco del parque y no pude parar de leerlo.', 'photo' => photo(),
    ]);
    $url = route('reviews.photo', Review::sole());

    $this->get(route('books.public.show', $this->book->public_id))
        ->assertSee('<dialog', false)
        ->assertSee('href="'.$url.'" target="_blank"', false);
});
