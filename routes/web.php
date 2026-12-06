<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\EmailVerificationNoticeController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CatchNoticeController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\DetailsReportController;
use App\Http\Controllers\IsbnLookupController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\NearbyController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicBookController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ZbidSearchController;
use App\Http\Controllers\ZoneController;
use App\Http\Middleware\CanonicalZbid;
use App\Http\RateLimits;
use App\Models\Book;
use App\Models\Report;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Búsqueda por ZBID (#107, #109): lee el código como lo escriba la persona (ADR-0015)
// y, si existe, lleva a su ficha. Con límite de intentos: los ZBID no se pueden ir probando.
Route::get('/zbid', ZbidSearchController::class)
    ->middleware('throttle:'.RateLimits::ZBID_PAGES)
    ->name('zbid.search');

// Textos legales (RGPD y LSSI, issue #48)
Route::get('/legal-notice', [LegalController::class, 'notice'])->name('legal.notice');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('legal.privacy');

// Cuentas (#10, #11). Fortify pone los POST (registro, login, logout, contraseña)
// y el enlace de verificación; las pantallas son nuestras (ADR-0012).
Route::get('/email/verify', EmailVerificationNoticeController::class)->middleware('auth')->name('verification.notice');

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::view('/login', 'auth.login')->name('login');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::view('/reset-password/{token}', 'auth.reset-password')->name('password.reset');
});

// Perfil (#16). No es público (#93): con sesión, y solo el propio miembro o sus amigos.
// El patrón es el de App\Rules\Username.
Route::get('/u/{username}', [ProfileController::class, 'show'])
    ->middleware(['auth', 'verified'])
    ->where('username', '[A-Za-z0-9_]{1,20}')
    ->name('profile.show');

// Mi cuenta (#17). La contraseña va al PUT /user/password de Fortify.
Route::middleware(['auth', 'verified'])->prefix('account')->name('account')->group(function () {
    Route::get('/', [AccountController::class, 'show']);
    Route::patch('/profile', [AccountController::class, 'updateProfile'])->name('.profile.update');
    Route::delete('/avatar', [AccountController::class, 'destroyAvatar'])->name('.avatar.destroy');
    // La ficha de socio para imprimir (#293): siempre la tuya, por eso no lleva username
    Route::get('/card', [AccountController::class, 'card'])->name('.card');

    // Avisos por email cuando capturan tus libros (#133)
    Route::patch('/notices', [CatchNoticeController::class, 'update'])->name('.notices.update');

    // Mi zona (#18)
    Route::put('/zone', [ZoneController::class, 'update'])->name('.zone.update');
    Route::delete('/zone', [ZoneController::class, 'destroy'])->name('.zone.destroy');
    Route::patch('/zone/active', [ZoneController::class, 'toggle'])->name('.zone.toggle');
    Route::get('/zone/search', [ZoneController::class, 'search'])->middleware('throttle:'.RateLimits::PLACES)->name('.zone.search');
});

// Libros (#108, #109), liberar (#129), retirar (#224) y reseñar (#221)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/nearby', NearbyController::class)->name('books.nearby');
    Route::get('/books', [BookController::class, 'index'])->name('books.index');
    Route::get('/books/new', [BookController::class, 'create'])->name('books.create');
    Route::get('/books/isbn', IsbnLookupController::class)->middleware('throttle:'.RateLimits::BOOKS)->name('books.isbn');
    Route::post('/books', [BookController::class, 'store'])->middleware('throttle:'.RateLimits::BOOKS)->name('books.store');
    Route::get('/b/{zbid}/label', [BookController::class, 'label'])->name('books.label');
    Route::get('/b/{zbid}/edit', [BookController::class, 'edit'])->name('books.edit');
    Route::get('/b/{zbid}/release', [BookController::class, 'releaseForm'])
        ->name('books.release');
    Route::post('/b/{zbid}/release', [BookController::class, 'release'])
        ->middleware('throttle:'.RateLimits::BOOKS)
        ->name('books.release.store');
    Route::get('/b/{zbid}/retire', [BookController::class, 'retireForm'])
        ->name('books.retire');
    Route::post('/b/{zbid}/retire', [BookController::class, 'retire'])
        ->middleware('throttle:'.RateLimits::BOOKS)
        ->name('books.retire.store');
    Route::patch('/b/{zbid}', [BookController::class, 'update'])->middleware('throttle:'.RateLimits::BOOKS)->name('books.update');

    // Reportar una reseña, un comentario del diario o la nota de un libro, y retirarlo (#223).
    // Por el contenido, nunca por el ZBID: también se reporta desde la ficha pública (ADR-0022)
    Route::prefix('/reports/{type}/{id}')
        ->where(['type' => 'review|entry|note', 'id' => '[0-9]{1,18}|[0-9a-hjkmnp-tv-z]{26}'])
        ->middleware('throttle:'.Report::LIMITER)
        ->name('reports.')
        ->group(function () {
            Route::post('/', [ReportController::class, 'store'])->name('store');
            Route::delete('/', [ReportController::class, 'destroy'])->name('destroy');
        });

    // Reportar un error en los datos de un libro (#291): por su public_id, nunca por el ZBID
    Route::post('/reports/details/{publicId}', [DetailsReportController::class, 'store'])
        ->where('publicId', '[0-9a-hjkmnp-tv-z]{26}')
        ->middleware('throttle:'.Report::LIMITER)
        ->name('reports.details.store');

    // Reseñar (#221): la mía de este ejemplar, sin id (una por persona y ejemplar)
    Route::prefix('/b/{zbid}/review')->name('books.review')->group(function () {
        Route::post('/', [ReviewController::class, 'store'])->middleware('throttle:'.RateLimits::REVIEWS)->name('.store');
        Route::get('/edit', [ReviewController::class, 'edit'])->name('.edit');
        Route::patch('/', [ReviewController::class, 'update'])->middleware('throttle:'.RateLimits::REVIEWS)->name('.update');
        Route::delete('/', [ReviewController::class, 'destroy'])->middleware('throttle:'.RateLimits::REVIEWS)->name('.destroy');
    });
});

// Capturar (#130), también sin cuenta (#131): el formulario y la confirmación son públicos
Route::get('/b/{zbid}/catch', [BookController::class, 'catchForm'])
    ->middleware('throttle:'.RateLimits::ZBID_PAGES)
    ->name('books.catch');
Route::post('/b/{zbid}/catch', [BookController::class, 'capture'])
    ->middleware('throttle:'.RateLimits::CAPTURES)
    ->name('books.catch.store');
Route::get('/b/{zbid}/caught', [BookController::class, 'caught'])
    ->name('books.caught');

// Dejar de recibir los avisos de capturas desde el email (#133): firmado, sin sesión
Route::get('/notices/catches/off/{user}', [CatchNoticeController::class, 'confirmOff'])
    ->middleware('signed')
    ->name('notifications.catches.off');
Route::post('/notices/catches/off/{user}', [CatchNoticeController::class, 'off'])
    ->middleware(['signed', 'throttle:'.RateLimits::NOTICES]);

// Reclamar una captura hecha sin cuenta (#132): el enlace del email. Reclamarla pide sesión
Route::get('/claims/{token}', [ClaimController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->middleware('throttle:'.RateLimits::ZBID_PAGES)
    ->name('claims.show');
Route::post('/claims/{token}', [ClaimController::class, 'claim'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->middleware(['auth', 'throttle:'.RateLimits::CAPTURES])
    ->name('claims.claim');

// Buscadores de sitios para capturar (#130, #131). Públicos: también capturan los invitados
Route::get('/places/cities', [PlaceController::class, 'cities'])->middleware('throttle:'.RateLimits::PLACES)->name('places.cities');
Route::get('/places/search', [PlaceController::class, 'search'])->middleware('throttle:'.RateLimits::PLACES)->name('places.search');

// URL corta del QR de la etiqueta (#32): lleva a la ficha
Route::get('/c/{zbid}', [BookController::class, 'short'])
    ->middleware('throttle:'.RateLimits::ZBID_PAGES)
    ->name('books.short');

// Pestaña «Viaje» de la ficha (#171): pública, como la ficha
Route::get('/b/{zbid}/journey', [BookController::class, 'journey'])
    ->middleware('throttle:'.RateLimits::ZBID_PAGES, CanonicalZbid::class)
    ->name('books.journey');

// Ficha pública por identificador público (#230, ADR-0022): la de «Libros cerca», sin el
// ZBID ni acciones. Mismo límite que el buscador, con su propio contador; un ULID no choca con /books/new ni /books/isbn.
Route::prefix('/books/{book:public_id}')
    ->where(['book' => '[0-9a-hjkmnp-tv-z]{26}'])
    ->middleware('throttle:'.Book::PUBLIC_PAGE_LIMITER)
    ->name('books.public.')
    ->group(function () {
        Route::get('/', [PublicBookController::class, 'show'])->name('show');
        Route::get('/journey', [PublicBookController::class, 'journey'])->name('journey');
    });

// Fotos de una reseña (#226) y del diario (#217): públicas mientras su contenido se ve (también en la ficha pública)
Route::middleware('throttle:'.RateLimits::PHOTOS)->group(function () {
    Route::get('/reviews/{review}/photo', [PhotoController::class, 'review'])->whereNumber('review')->name('reviews.photo');
    Route::get('/entries/{entry}/photo', [PhotoController::class, 'entry'])->whereNumber('entry')->name('entries.photo');
});

// Ficha del ejemplar por ZBID, la del QR y el buscador: con el código, el ZBID y las acciones
Route::get('/b/{zbid}', [BookController::class, 'show'])
    ->middleware('throttle:'.RateLimits::ZBID_PAGES, CanonicalZbid::class)
    ->name('books.show');
