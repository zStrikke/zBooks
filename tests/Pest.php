<?php

use App\Actions\Books\CaptureBook;
use App\Actions\Books\MeasureImpact;
use App\Actions\Books\RegisterBook;
use App\Actions\Books\ReleaseBook;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\User;
use App\Users\LevelProgress;
use App\Users\ProfileStats;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuración de Pest
|--------------------------------------------------------------------------
|
| Los tests de Feature usan la base de datos real de tests (PostgreSQL +
| PostGIS, `zbooks_testing`), nunca SQLite: las consultas espaciales y la
| búsqueda full-text solo existen en PostgreSQL (ADR-0006).
|
| LazilyRefreshDatabase migra la base una vez y envuelve cada test en una
| transacción que se deshace al terminar. Si un test no toca la base, no
| hace nada.
|
*/

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->in('Feature', 'Browser');

/**
 * Los campos que no pasan unas reglas de validación (tests de los Form Requests, #180).
 *
 * @param  array<string, mixed>  $rules
 * @param  array<string, mixed>  $data
 * @return list<string>
 */
function failedFields(array $rules, array $data): array
{
    return array_keys(Validator::make($data, $rules)->errors()->messages());
}

/** El texto sale exactamente una vez en la página (avisos, #276) */
function seenOnce(TestResponse $response, string $text): TestResponse
{
    expect(substr_count($response->getContent(), $text))->toBe(1);

    return $response;
}

/*
| Ayudas de la gamificación (#269, #270, #82): libros que se registran, liberan y
| capturan con las Actions de verdad, y el perfil visto por otra persona
*/

function newBook(User $by): Book
{
    return app(RegisterBook::class)->register($by, ['title' => 'Rayuela', 'author' => 'Julio Cortázar']);
}

function releaseAt(Book $book, User $by, float $lat = 41.4036, float $lon = 2.1744, ?string $hint = null): void
{
    app(ReleaseBook::class)->release($by, $book->fresh(), ['latitude' => $lat, 'longitude' => $lon, 'place_name' => 'Un banco', 'hint' => $hint]);
}

function catchIt(Book $book, ?User $by, array $data = []): JournalEntry
{
    return app(CaptureBook::class)->capture($by, $book->fresh(), ['found' => 'none', 'outcome' => 'keep', ...$data]);
}

/** Lisboa: a algo más de 1.000 km en línea recta de Barcelona */
function inLisbon(): array
{
    return ['found' => 'point', 'found_latitude' => 38.7223, 'found_longitude' => -9.1393, 'found_place' => 'Alfama'];
}

/** El perfil tal como lo vería otra persona (un amigo, #37) */
function profileSeenByOther(User $user): string
{
    app()->setLocale('es');

    return view('profile.show', [
        'user' => $user,
        'stats' => ProfileStats::for($user),
        'impact' => app(MeasureImpact::class)->forUser($user),
        'own' => false,
        'badges' => $user->badges()->orderBy('earned_at')->get(),
        'progress' => LevelProgress::for($user),
    ])->render();
}

/**
 * Registrarse por la web como el navegador: desde /register, con un alta válida y la casilla
 * de privacidad marcada (#10, #281). La usan RegistroTest y GeneroTest.
 *
 * @param  array<string, mixed>  $overrides
 */
function registerUser(array $overrides = []): TestResponse
{
    return test()->from('/register')->post('/register', array_merge([
        'username' => 'zStrikke',
        'email' => 'zstrikke@example.com',
        'password' => 'una-clave-larga',
        'gender' => 'female',
        'privacy_policy' => '1',
    ], $overrides));
}
