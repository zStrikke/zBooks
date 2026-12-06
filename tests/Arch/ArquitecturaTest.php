<?php

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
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

arch('los modelos extienden de Eloquent (sus traits y contratos, aparte)')
    ->expect('App\Models')
    ->toExtend(Model::class)
    ->ignoring(['App\Models\Concerns', 'App\Models\Contracts']);

arch()->preset()->php();
arch()->preset()->security();

arch('los formularios propios se validan con Form Requests, no en las Actions (#180)')
    ->expect('App\Actions')
    ->not->toUse(Validator::class)
    ->ignoring('App\Actions\Fortify');

arch('los Form Requests extienden de FormRequest (sus traits, aparte)')
    ->expect('App\Http\Requests')
    ->toExtend(FormRequest::class)
    ->ignoring('App\Http\Requests\Concerns');

// Capas (#195): directriz en CLAUDE.md; solo se comprueba la frontera de app/Books (#199)

arch('app/Books es vocabulario del dominio: no llama a las Actions (#195)')
    ->expect('App\Books')
    ->not->toUse('App\Actions');

arch('los eventos de dominio se lanzan tras el commit, nunca dentro de la transacción (#266, ADR-0023)')
    ->expect('App\Events')
    ->toImplement(ShouldDispatchAfterCommit::class);

arch('solo el service provider conoce a Nominatim: los demás piden el contrato Geocoder (#328, ADR-0025)')
    ->expect('App\Geo\Nominatim')
    ->toOnlyBeUsedIn(['App\Providers\AdapterServiceProvider']);

arch('solo el service provider conoce a Open Library y Google Books: los demás piden BookLookup (#328, ADR-0025)')
    ->expect(['App\Books\OpenLibrary', 'App\Books\GoogleBooks'])
    ->toOnlyBeUsedIn(['App\Providers\AdapterServiceProvider']);
