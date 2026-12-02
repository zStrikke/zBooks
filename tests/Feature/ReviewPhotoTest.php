<?php

use App\Enums\Role;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
| Imagen en la reseña (#226): una, opcional, ligada a la cuenta. Se trata como el
| avatar (reducida, WebP, sin EXIF) y se ve solo mientras la reseña se ve.
*/

beforeEach(function () {
    Storage::fake(Review::PHOTO_DISK);
    $this->reader = User::factory()->create();
    $this->book = Book::factory()->create(['registered_by' => $this->reader->id, 'current_holder_id' => $this->reader->id]);
    $this->zbid = $this->book->code()->formatted();
});

function postReviewWithPhoto(User $user, Book $book, ?UploadedFile $photo): TestResponse
{
    $zbid = $book->code()->formatted();

    return test()->actingAs($user)->from("/b/{$zbid}")->post("/b/{$zbid}/review", [
        'rating' => 5,
        'body' => 'Lo encontré en un banco del parque y no pude parar de leerlo.',
        'photo' => $photo,
    ]);
}

function reviewWithPhoto(): Review
{
    postReviewWithPhoto(test()->reader, test()->book, UploadedFile::fake()->image('libro.jpg', 800, 600));

    return Review::sole();
}

it('el formulario avisa de no enseñar caras ni datos personales', function () {
    $this->actingAs($this->reader)->get("/b/{$this->zbid}")
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="photo"', false)
        ->assertSeeText('Sin caras ni datos personales');
});

it('sin foto, la reseña se publica igual', function () {
    postReviewWithPhoto($this->reader, $this->book, null)->assertSessionHasNoErrors();

    expect(Review::sole()->photo)->toBeNull();
});

it('un campo de fichero vacío, sin nombre, cuenta como sin foto', function () {
    $empty = new UploadedFile((string) tempnam(sys_get_temp_dir(), 'vacio'), '', null, null, true);

    postReviewWithPhoto($this->reader, $this->book, $empty)->assertSessionHasNoErrors();

    expect(Review::sole()->photo)->toBeNull();
});

it('reduce la foto, la guarda como WebP y conserva la proporción', function () {
    postReviewWithPhoto($this->reader, $this->book, UploadedFile::fake()->image('libro.jpg', 3000, 2000))
        ->assertSessionHasNoErrors();

    $path = Review::sole()->photo;
    expect($path)->toStartWith('reviews/')->toEndWith('.webp');

    $info = getimagesizefromstring(Storage::disk(Review::PHOTO_DISK)->get($path));
    expect([$info[0], $info[1], $info['mime']])->toBe([1200, 800, 'image/webp']);
});

it('una foto pequeña no se amplía', function () {
    postReviewWithPhoto($this->reader, $this->book, UploadedFile::fake()->image('libro.png', 400, 300));

    $info = getimagesizefromstring(Storage::disk(Review::PHOTO_DISK)->get(Review::sole()->photo));
    expect([$info[0], $info[1]])->toBe([400, 300]);
});

it('rechaza lo que no es JPG, PNG o WebP y lo que pesa más de 5 MB', function (UploadedFile $file) {
    postReviewWithPhoto($this->reader, $this->book, $file)->assertSessionHasErrors('photo');

    expect(Review::count())->toBe(0);
    Storage::disk(Review::PHOTO_DISK)->assertDirectoryEmpty('/');
})->with([
    'gif' => fn () => UploadedFile::fake()->image('libro.gif', 100, 100),
    'pdf' => fn () => UploadedFile::fake()->create('libro.pdf', 100, 'application/pdf'),
    '6 MB' => fn () => UploadedFile::fake()->image('libro.jpg', 100, 100)->size(6000),
]);

it('una imagen que pasa la validación pero no se puede leer da un error en el campo, no un 500', function () {
    // Cabecera PNG válida (tipo y dimensiones) con los datos rotos
    $png = UploadedFile::fake()->image('libro.png', 80, 60);
    $broken = UploadedFile::fake()->createWithContent('libro.png', substr((string) file_get_contents($png->getRealPath()), 0, 33).str_repeat('x', 200));

    postReviewWithPhoto($this->reader, $this->book, $broken)->assertSessionHasErrors('photo');

    expect(Review::count())->toBe(0);
    Storage::disk(Review::PHOTO_DISK)->assertDirectoryEmpty('/');
});

it('si ya lo había reseñado, la foto no se queda en el disco', function () {
    reviewWithPhoto();

    postReviewWithPhoto($this->reader, $this->book, UploadedFile::fake()->image('otra.jpg', 300, 300))
        ->assertSessionHasErrors('review');

    expect(Storage::disk(Review::PHOTO_DISK)->allFiles())->toHaveCount(1);
});

it('la ficha enseña la foto y cualquiera puede verla, también sin cuenta', function () {
    $review = reviewWithPhoto();
    $url = route('reviews.photo', $review);

    $this->get(route('books.public.show', $this->book->public_id))->assertSee($url, false);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
});

it('la foto se oculta con la reseña: borrada u oculta, 404', function (Closure $hide) {
    $review = reviewWithPhoto();
    $hide($review);

    $this->get(route('books.public.show', $this->book->public_id))->assertDontSee(route('reviews.photo', $review), false);
    $this->get(route('reviews.photo', $review))->assertNotFound();
})->with([
    'borrada por su autor' => fn (Review $r) => $r->delete(),
    'oculta por reportes' => fn (Review $r) => $r->hide(),
]);

it('con el libro borrado, la foto tampoco se sirve', function () {
    $review = reviewWithPhoto();
    $this->book->delete();

    $this->get(route('reviews.photo', $review))->assertNotFound();
});

it('un moderador sigue viendo la foto de una reseña oculta para revisarla', function () {
    $review = reviewWithPhoto();
    $review->hide();

    $this->actingAs(User::factory()->withRole(Role::Moderator)->create())
        ->get(route('reviews.photo', $review))->assertOk();
});

it('una reseña sin foto no tiene imagen que servir', function () {
    postReviewWithPhoto($this->reader, $this->book, null);

    $this->get(route('reviews.photo', Review::sole()))->assertNotFound();
});

it('al borrar la reseña definitivamente, la foto se borra del disco', function () {
    $review = reviewWithPhoto();
    $review->delete();
    Storage::disk(Review::PHOTO_DISK)->assertExists($review->photo);

    $review->forceDelete();

    Storage::disk(Review::PHOTO_DISK)->assertMissing($review->photo);
});

it('corregir la reseña no toca la foto', function () {
    $review = reviewWithPhoto();

    $this->actingAs($this->reader)->patch("/b/{$this->zbid}/review", ['rating' => 3, 'body' => str_repeat('Corregida. ', 4)])
        ->assertSessionHasNoErrors();

    expect($review->fresh()->photo)->toBe($review->photo);
    Storage::disk(Review::PHOTO_DISK)->assertExists($review->photo);
});

it('en el panel, el moderador ve la foto de la reseña reportada', function () {
    $review = reviewWithPhoto();
    $report = $review->reports()->create(['user_id' => User::factory()->create()->id, 'reason' => 'spam']);

    $this->actingAs(User::factory()->withRole(Role::Moderator)->create())
        ->get("/admin/reports/{$report->id}")
        ->assertOk()
        ->assertSee(route('reviews.photo', $review), false);
});
