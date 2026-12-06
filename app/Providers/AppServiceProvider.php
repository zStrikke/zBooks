<?php

namespace App\Providers;

use App\Auth\VerificationEmailThrottle;
use App\Books\Zbid;
use App\Http\RateLimits;
use App\Models\Book;
use App\Models\JournalEntry;
use App\Models\Report;
use App\Models\Review;
use App\View\Composers\HeaderComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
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

        // La cabecera con sesión: las cifras del menú y Mi zona, una vez por página (#317)
        View::composer('partials.header', HeaderComposer::class);

        // Good for learning: shouldBeStrict() activa tres avisos de Eloquent (#310):
        // - preventLazyLoading: cargar una relación sin with() en un bucle (el N+1) lanza una
        //   excepción, en vez de lanzar una consulta por fila sin que nadie se entere;
        // - preventAccessingMissingAttributes: leer un atributo que no existe, o que no se ha
        //   seleccionado, falla en vez de devolver null;
        // - preventSilentlyDiscardingAttributes: asignar en masa un campo no permitido falla en
        //   vez de ignorarlo en silencio.
        // Fuera de producción: allí un aviso así sería un error 500 para el usuario.
        Model::shouldBeStrict(! app()->isProduction());
        $this->logDiscardedAttributesInProduction();
        $this->logLazyLoadingInWorkers();

        // Lo que se reporta (#223), con nombres cortos en `reports.reportable_type`, no con la clase
        Relation::morphMap(['review' => Review::class, 'journal_entry' => JournalEntry::class, 'book' => Book::class]);

        // {zbid} en la ruta (#195): el ejemplar del código escrito como sea (ADR-0015), con
        // su obra, o 404. Un borrado también da 404. La forma con guion la pone CanonicalZbid.
        // El patrón vale para todas las rutas con {zbid} (#311): de 8 a 12 caracteres, con
        // guiones o espacios si la persona los escribe.
        Route::pattern('zbid', '[0-9A-Za-z -]{8,12}');
        Route::bind('zbid', fn (string $value): Book => Book::with('work')
            ->where('zbid', Zbid::fromInput($value)?->value)
            ->firstOrFail());
    }

    /**
     * Why this way: en producción, asignar en masa un campo fuera de $fillable (#320) se
     * perdería en silencio, y el libro quedaría a medias (el estado sin cambiar). No se lanza
     * (sería un 500 para el usuario), pero se apunta como error para verlo.
     */
    private function logDiscardedAttributesInProduction(): void
    {
        if ($this->app->isProduction()) {
            Model::preventSilentlyDiscardingAttributes();
            Model::handleDiscardedAttributeViolationUsing(fn (Model $model, array $keys) => Log::error(
                'Asignación en masa descartada en '.$model::class.': ['.implode(', ', $keys).']. Usa forceFill() si es a propósito (#320).'
            ));
        }
    }

    /**
     * Why this way: en el worker de la cola (o en un comando), una carga perezosa haría fallar
     * el trabajo sin que se vea en ninguna página, y el email no llegaría a Mailpit. Allí se
     * apunta en el log; en la web y en los tests sigue lanzando la excepción.
     */
    private function logLazyLoadingInWorkers(): void
    {
        if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            Model::handleLazyLoadingViolationUsing(fn (Model $model, string $relation) => Log::warning(
                'Carga perezosa de ['.$relation.'] en '.$model::class.': añade with() o loadMissing() (#310).'
            ));
        }
    }

    /** Límites con nombre: cada uno con su propio contador, por usuario si ha iniciado sesión, si no por IP */
    private function rateLimiters(): void
    {
        $byUserOrIp = fn (int $perMinute) => fn (Request $request) => Limit::perMinute($perMinute)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip());

        RateLimiter::for('api', $byUserOrIp(60));
        // La web, por grupos (#311): cada uno con su contador (ver RateLimits)
        RateLimiter::for(RateLimits::ZBID_PAGES, $byUserOrIp(Book::SEARCH_ATTEMPTS_PER_MINUTE));
        RateLimiter::for(RateLimits::PHOTOS, $byUserOrIp(120));
        RateLimiter::for(RateLimits::PLACES, $byUserOrIp(30));
        RateLimiter::for(RateLimits::BOOKS, $byUserOrIp(30));
        RateLimiter::for(RateLimits::REVIEWS, $byUserOrIp(10));
        RateLimiter::for(RateLimits::CAPTURES, $byUserOrIp(10));
        RateLimiter::for(RateLimits::NOTICES, $byUserOrIp(10));
        // Ficha pública (#230): el límite del buscador, para que curiosear desde «Libros cerca»
        // no gaste los intentos de buscar un ZBID o registrar
        RateLimiter::for(Book::PUBLIC_PAGE_LIMITER, $byUserOrIp(Book::SEARCH_ATTEMPTS_PER_MINUTE));
        // Reportar y retirar (#223)
        RateLimiter::for(Report::LIMITER, $byUserOrIp(20));
        // Verificación del email (#10, #69): reenviar, 1 por minuto; abrir el enlace, 6 por minuto
        RateLimiter::for(VerificationEmailThrottle::LIMITER, VerificationEmailThrottle::forRequest(...));
    }
}
