<?php

use App\Books\ClaimLinks;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\ClaimController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

// Todas son críticas: nada de depuración ni funciones peligrosas en producción (#115)
pest()->group('critico');

/*
| Tests de arquitectura: reglas sobre el código, no sobre su comportamiento.
| Fallan si alguien deja un dd() olvidado o usa env() fuera de config/.
*/

arch('no quedan funciones de depuración')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'die'])
    ->not->toBeUsed();

arch('env() no se usa en el código de la app (solo en config/)')
    ->expect('env')
    ->not->toBeUsedIn(['App', 'Database']);

arch('los modelos extienden de Eloquent')
    ->expect('App\Models')
    ->toExtend(Model::class);

arch()->preset()->php();
arch()->preset()->security();

arch('los formularios propios se validan con Form Requests, no en las Actions (#180)')
    ->expect('App\Actions')
    ->not->toUse(Validator::class)
    ->ignoring('App\Actions\Fortify');

arch('los Form Requests extienden de FormRequest')
    ->expect('App\Http\Requests')
    ->toExtend(FormRequest::class);

// Capas (#195, ADR-0020): la ruta llama a un controlador y este a una Action

it('las rutas no llevan closures con lógica: van a un controlador (#195)', function (string $file) {
    $source = (string) file_get_contents(base_path("routes/{$file}.php"));

    expect(preg_match('/Route::(get|post|put|patch|delete|any|match)\([^;]*\b(function|fn)\s*\(/', $source))
        ->toBe(0, "routes/{$file}.php tiene una ruta con closure");
})->with(['web', 'api']);

arch('app/Books es vocabulario del dominio: no llama a las Actions (#195)')
    ->expect('App\Books')
    ->not->toUse('App\Actions');

// Los controladores no mandan avisos ni abren transacciones: eso es de las Actions.
// Las excepciones son deuda de la #195 y se quitan en sus PRs (3 y 4 del plan).
arch('los controladores no mandan avisos ni correos (#195)')
    ->expect('App\Http\Controllers')
    ->not->toUse([Notification::class, Mail::class]);

arch('los controladores no usan ClaimLinks: el enlace de reclamación va en las Actions (#195)')
    ->expect('App\Http\Controllers')
    ->not->toUse(ClaimLinks::class)
    ->ignoring([BookController::class, ClaimController::class]);

arch('los controladores no abren transacciones ni usan DB (#195)')
    ->expect('App\Http\Controllers')
    ->not->toUse(DB::class)
    ->ignoring(HealthController::class);
