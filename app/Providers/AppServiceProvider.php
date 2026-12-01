<?php

namespace App\Providers;

use App\Auth\VerificationEmailThrottle;
use App\Books\Zbid;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\Report;
use App\Models\Review;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Contraseñas (#10): mínimo 8 caracteres; en producción, además, que no
        // aparezcan en filtraciones conocidas (haveibeenpwned.com, sin enviar la contraseña).
        Password::defaults(fn () => app()->isProduction()
            ? Password::min(8)->uncompromised()
            : Password::min(8));

        $this->rateLimiters();

        // Lo que se reporta (#223), con nombres cortos en `reports.reportable_type`, no con la clase
        Relation::morphMap(['review' => Review::class, 'journal_entry' => JournalEntry::class, 'book' => Book::class]);

        // {zbid} en la ruta (#195): el ejemplar del código escrito como sea (ADR-0015), con
        // su obra, o 404. Un borrado también da 404. La forma con guion la pone CanonicalZbid.
        Route::bind('zbid', fn (string $value): Book => Book::with('work')
            ->where('zbid', Zbid::fromInput($value)?->value)
            ->firstOrFail());
    }

    /** Límites con nombre: cada uno con su propio contador, por usuario si ha iniciado sesión, si no por IP */
    private function rateLimiters(): void
    {
        $byUserOrIp = fn (int $perMinute) => fn (Request $request) => Limit::perMinute($perMinute)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip());

        RateLimiter::for('api', $byUserOrIp(60));
        // Ficha pública (#230): el límite del buscador, para que curiosear desde «Libros cerca»
        // no gaste los intentos de buscar un ZBID o registrar
        RateLimiter::for(Book::PUBLIC_PAGE_LIMITER, $byUserOrIp(Book::SEARCH_ATTEMPTS_PER_MINUTE));
        // Reportar y retirar (#223)
        RateLimiter::for(Report::LIMITER, $byUserOrIp(20));
        // Verificación del email (#10, #69): reenviar, 1 por minuto; abrir el enlace, 6 por minuto
        RateLimiter::for(VerificationEmailThrottle::LIMITER, VerificationEmailThrottle::forRequest(...));
    }
}
