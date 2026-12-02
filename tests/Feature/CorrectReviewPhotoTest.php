<?php

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| Cambiar o quitar la foto al corregir la reseña (#249): en los mismos 5 minutos que
| el texto, con las reglas de publicarla (#226). La anterior se borra del disco al
| guardar; si no se guarda, la reseña se queda como estaba.
*/

beforeEach(function () {
    Storage::fake(Review::PHOTO_DISK);
    $this->reader = User::factory()->create();
    $this->book = Book::factory()->create(['registered_by' => $this->reader->id, 'current_holder_id' => $this->reader->id]);
    $this->zbid = $this->book->code()->formatted();
});

function publishReview(?UploadedFile $photo): Review
{
    $zbid = test()->zbid;
    test()->actingAs(test()->reader)->post("/b/{$zbid}/review", [
        'rating' => 5, 'body' => 'Lo encontré en un banco del parque y no pude parar de leerlo.', 'photo' => $photo,
    ])->assertSessionHasNoErrors();

    return Review::sole();
}

function correctReview(array $data): TestResponse
{
    $zbid = test()->zbid;

    return test()->actingAs(test()->reader)->from("/b/{$zbid}/review/edit")->patch("/b/{$zbid}/review", [
        'rating' => 4, 'body' => 'Corregida: lo encontré en un banco del parque, sin la tapa.', ...$data,
    ]);
}

function bookPhoto(string $name = 'libro.jpg'): UploadedFile
{
    return UploadedFile::fake()->image($name, 1600, 1200);
}

it('la página de corregir enseña la foto actual con cambiar y quitar', function () {
    $review = publishReview(bookPhoto());

    $this->actingAs($this->reader)->get("/b/{$this->zbid}/review/edit")
        ->assertOk()
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('src="'.e($review->photoUrl()).'"', false)
        ->assertSeeText('Cambiar foto')
        ->assertSeeText('Quitar foto')
        ->assertSeeText('Sin caras ni datos personales');
});

it('sin foto, la página de corregir invita a añadir una', function () {
    publishReview(null);

    $this->actingAs($this->reader)->get("/b/{$this->zbid}/review/edit")
        ->assertSee('name="photo"', false)
        ->assertSeeText('Añadir una foto')
        ->assertDontSee('data-photo-current', false);
});

it('cambiarla guarda la nueva, reducida y en WebP, y borra la anterior', function () {
    $old = publishReview(bookPhoto())->photo;

    correctReview(['photo' => bookPhoto('otra.png')])->assertSessionHasNoErrors();

    $new = Review::sole()->photo;
    expect($new)->not->toBe($old)->toStartWith('reviews/')->toEndWith('.webp')
        ->and(getimagesizefromstring(Storage::disk(Review::PHOTO_DISK)->get($new))[0])->toBe(1200);
    Storage::disk(Review::PHOTO_DISK)->assertMissing($old);
});

it('quitarla la borra de la reseña y del disco', function () {
    $old = publishReview(bookPhoto())->photo;

    correctReview(['remove_photo' => '1'])->assertSessionHasNoErrors();

    expect(Review::sole()->photo)->toBeNull();
    Storage::disk(Review::PHOTO_DISK)->assertMissing($old);
});

it('sin foto, se puede añadir una al corregir', function () {
    publishReview(null);

    correctReview(['photo' => bookPhoto()])->assertSessionHasNoErrors();

    expect(Review::sole()->photo)->toStartWith('reviews/');
});

it('sin tocar la foto, se queda la que había', function () {
    $old = publishReview(bookPhoto())->photo;

    correctReview([])->assertSessionHasNoErrors();

    expect(Review::sole()->photo)->toBe($old);
    Storage::disk(Review::PHOTO_DISK)->assertExists($old);
});

it('con las mismas reglas que al publicar: lo que no es una imagen no pasa y la anterior se queda', function () {
    $old = publishReview(bookPhoto())->photo;

    correctReview(['photo' => UploadedFile::fake()->create('libro.pdf', 100, 'application/pdf')])->assertSessionHasErrors('photo');

    expect(Review::sole()->photo)->toBe($old);
    Storage::disk(Review::PHOTO_DISK)->assertExists($old);
});

it('una foto que no se puede leer es un error del campo y no deja nada en el disco', function () {
    $old = publishReview(bookPhoto())->photo;
    $png = UploadedFile::fake()->image('rota.png', 80, 60);
    $broken = UploadedFile::fake()->createWithContent('rota.png', substr((string) file_get_contents($png->getRealPath()), 0, 33).str_repeat('x', 200));

    correctReview(['photo' => $broken])->assertSessionHasErrors('photo');

    expect(Review::sole()->photo)->toBe($old);
    expect(Storage::disk(Review::PHOTO_DISK)->allFiles())->toBe([$old]);
});

it('pasados los 5 minutos, ni se cambia ni se quita', function () {
    $old = publishReview(bookPhoto())->photo;
    $this->travelTo(now()->addMinutes(6));

    correctReview(['remove_photo' => '1'])->assertForbidden();
    correctReview(['photo' => bookPhoto()])->assertForbidden();

    expect(Review::sole()->photo)->toBe($old);
    expect(Storage::disk(Review::PHOTO_DISK)->allFiles())->toBe([$old]);
});

it('al cambiarla, su dirección cambia: el navegador no enseña la anterior de su caché', function () {
    $before = publishReview(bookPhoto())->photoUrl();

    correctReview(['photo' => bookPhoto('otra.png')]);

    $after = Review::sole()->photoUrl();
    expect($after)->not->toBe($before)->toStartWith(route('reviews.photo', Review::sole()));
    $this->get("/b/{$this->zbid}")->assertSee('src="'.e($after).'"', false);
    $this->get($after)->assertOk();
});
