<?php

use App\Enums\ZoneKind;
use App\Enums\ZoneSource;
use App\Models\User;
use App\Models\UserZone;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;

/*
| Mi zona (#18): zona habitual con punto redondeado y radio
*/

beforeEach(function () {
    $this->user = User::factory()->create(['username' => 'zStrikke']);
    // Plaça del Sol (Gràcia), el punto exacto que nunca debe guardarse
    $this->casa = ['latitude' => 41.40312, 'longitude' => 2.15667];
});

function saveZone(array $data): TestResponse
{
    return test()->actingAs(test()->user)
        ->from('/account')
        ->put('/account/zone', [...test()->casa, 'radius_m' => 2500, 'source' => 'map', ...$data]);
}

describe('guardar', function () {
    it('guarda el punto redondeado a ~250 m, nunca el exacto', function () {
        saveZone([])->assertRedirect(route('account').'#zone')->assertSessionHasNoErrors();

        $zone = $this->user->homeZone;
        expect($zone->kind)->toBe(ZoneKind::Home)
            ->and($zone->source)->toBe(ZoneSource::Map)
            ->and($zone->radius_m)->toBe(2500)
            ->and([$zone->location->getLatitude(), $zone->location->getLongitude()])->not->toBe([41.40312, 2.15667]);

        // Distancia real en PostGIS entre lo guardado y la casa: más de 0 y menos de media celda
        $meters = DB::scalar('SELECT ST_Distance(location, ST_MakePoint(?, ?)::geography) FROM user_zones', [2.15667, 41.40312]);
        expect($meters)->toBeGreaterThan(0)->toBeLessThan(180);
    })->group('critico');

    it('al mudarse, la zona nueva sustituye a la anterior', function () {
        saveZone([]);
        saveZone(['latitude' => 40.41678, 'longitude' => -3.70379, 'radius_m' => 12000, 'source' => 'geolocation']);

        expect(UserZone::count())->toBe(1)
            ->and($this->user->fresh()->homeZone->radius_m)->toBe(12000)
            ->and(round($this->user->fresh()->homeZone->location->getLatitude()))->toBe(40.0);
    });

    it('rechaza radios fuera de 0,5–25 km o fuera de los pasos de 500 m, coordenadas imposibles y orígenes desconocidos', function (array $data, string $field) {
        saveZone($data)->assertSessionHasErrorsIn('updateZone', $field);

        expect(UserZone::count())->toBe(0);
    })->with([
        'radio 0' => [['radius_m' => 0], 'radius_m'],
        'radio 25,5 km' => [['radius_m' => 25500], 'radius_m'],
        'radio 1,2 km' => [['radius_m' => 1200], 'radius_m'],
        'latitud 91' => [['latitude' => 91], 'latitude'],
        'longitud 181' => [['longitude' => 181], 'longitude'],
        'sin punto' => [['latitude' => null, 'longitude' => null], 'latitude'],
        'origen inventado' => [['source' => 'area'], 'source'],
    ]);

    it('quitar la zona la borra', function () {
        saveZone([]);

        $this->actingAs($this->user)->delete('/account/zone')->assertRedirect(route('account').'#zone');

        expect(UserZone::count())->toBe(0);
    });

    it('pide sesión y email verificado', function () {
        $this->put('/account/zone', [...$this->casa, 'radius_m' => 2500, 'source' => 'map'])->assertRedirect('/login');
        $this->actingAs(User::factory()->unverified()->create())
            ->put('/account/zone', [...$this->casa, 'radius_m' => 2500, 'source' => 'map'])
            ->assertRedirect(route('verification.notice'));
    })->group('critico');
});

describe('interruptor', function () {
    it('apagarla la desactiva sin borrarla, y encenderla la reactiva tal como estaba', function () {
        saveZone([]);
        $before = $this->user->homeZone;

        $this->actingAs($this->user)->from('/')->patch('/account/zone/active', ['active' => 0])->assertRedirect('/');
        $turnedOff = $this->user->fresh()->homeZone;
        expect($turnedOff->is_active)->toBeFalse()
            ->and($turnedOff->radius_m)->toBe($before->radius_m)
            ->and($turnedOff->location->getLatitude())->toBe($before->location->getLatitude());

        $this->actingAs($this->user)->from('/account')->patch('/account/zone/active', ['active' => 1])->assertRedirect('/account');
        expect($this->user->fresh()->homeZone->is_active)->toBeTrue();
    });

    it('sin zona no hace nada y lleva a elegirla', function () {
        $this->actingAs($this->user)->from('/')->patch('/account/zone/active', ['active' => 1])
            ->assertRedirect(route('account').'#zone');

        expect(UserZone::count())->toBe(0);
    });

    it('guardar una zona la vuelve a encender', function () {
        saveZone([]);
        $this->user->homeZone->update(['is_active' => false]);

        saveZone(['radius_m' => 5000]);

        expect($this->user->fresh()->homeZone->is_active)->toBeTrue();
    });

    it('solo toca la zona del propio miembro y pide sesión', function () {
        saveZone([]);
        $other = User::factory()->create();

        $this->actingAs($other)->patch('/account/zone/active', ['active' => 0]);
        expect($this->user->fresh()->homeZone->is_active)->toBeTrue();

        auth()->logout();
        $this->patch('/account/zone/active', ['active' => 0])->assertRedirect('/login');
    });
});

describe('base de datos', function () {
    it('no admite dos zonas habituales para el mismo miembro', function () {
        $row = fn () => DB::table('user_zones')->insert([
            'user_id' => $this->user->id, 'kind' => 'home', 'mode' => 'radius', 'source' => 'map',
            'location' => DB::raw('ST_MakePoint(2.15, 41.4)::geography'), 'radius_m' => 2500,
        ]);
        $row();

        expect($row)->toThrow(QueryException::class);
    })->group('critico');

    it('no admite un radio fuera de 0,5–25 km o de los pasos de 500 m, ni una zona de radio sin punto', function (array $columns) {
        expect(fn () => DB::table('user_zones')->insert([
            'user_id' => $this->user->id, 'kind' => 'home', 'mode' => 'radius', 'source' => 'map',
            'location' => DB::raw('ST_MakePoint(2.15, 41.4)::geography'), 'radius_m' => 2500, ...$columns,
        ]))->toThrow(QueryException::class);
    })->with([
        'radio 30 km' => [['radius_m' => 30000]],
        'radio 1,2 km' => [['radius_m' => 1200]],
        'sin punto' => [['location' => null]],
    ]);
});

describe('privacidad', function () {
    it('la zona no aparece en el perfil, ni siquiera para el propio miembro', function () {
        saveZone([]);
        $zone = $this->user->homeZone;

        $this->actingAs($this->user)->get('/u/zStrikke')
            ->assertOk()
            ->assertDontSee((string) $zone->location->getLatitude())
            ->assertDontSee((string) $zone->location->getLongitude())
            ->assertDontSee('41.40312');
    })->group('critico');

    it('Mi cuenta solo enseña el punto redondeado', function () {
        saveZone([]);

        $this->actingAs($this->user)->get('/account')
            ->assertOk()
            ->assertSee((string) $this->user->homeZone->location->getLatitude())
            ->assertDontSee('41.40312');
    })->group('critico');
});

describe('buscador de direcciones', function () {
    beforeEach(fn () => RateLimiter::clear('nominatim'));

    it('pregunta a Nominatim identificándose y devuelve nombre y coordenadas', function () {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([
            ['display_name' => 'Plaça del Sol, Gràcia, Barcelona', 'lat' => '41.4031', 'lon' => '2.1567'],
        ])]);

        $this->actingAs($this->user)->getJson('/account/zone/search?q=Plaça del Sol')
            ->assertOk()
            ->assertExactJson(['results' => [['name' => 'Plaça del Sol, Gràcia, Barcelona', 'label' => 'Plaça del Sol, Gràcia, Barcelona', 'latitude' => 41.4031, 'longitude' => 2.1567]]]);

        Http::assertSent(fn (Request $request) => str_starts_with($request->header('User-Agent')[0], 'zBooks (+https://')
            && $request['q'] === 'plaça del sol'
            && $request['format'] === 'jsonv2');
    });

    it('guarda las respuestas en caché: la misma búsqueda no vuelve a Nominatim', function () {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([])]);

        $this->actingAs($this->user)->getJson('/account/zone/search?q=Gràcia');
        RateLimiter::clear('nominatim');
        $this->actingAs($this->user)->getJson('/account/zone/search?q='.urlencode('  GRÀCIA '));

        Http::assertSentCount(1);
    });

    it('como mucho una petición por segundo a Nominatim entre todos', function () {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([])]);

        $this->actingAs($this->user)->getJson('/account/zone/search?q=Gràcia')->assertOk();
        $this->actingAs($this->user)->getJson('/account/zone/search?q=Sants')
            ->assertStatus(429)
            ->assertJson(['message' => 'Demasiadas búsquedas. Prueba de nuevo en un momento.']);
    })->group('critico');

    it('con menos de 3 letras no busca', function () {
        Http::fake();

        $this->actingAs($this->user)->getJson('/account/zone/search?q=ab')->assertExactJson(['results' => []]);
        Http::assertNothingSent();
    });

    it('si Nominatim falla, pide probar en un momento y no guarda el fallo en caché', function (int $status) {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::sequence()
            ->push('error', $status)
            ->push([['display_name' => 'Gràcia, Barcelona', 'lat' => '41.4031', 'lon' => '2.1567']])]);

        $this->actingAs($this->user)->getJson('/account/zone/search?q=Gràcia')
            ->assertStatus(429)
            ->assertJson(['message' => 'Demasiadas búsquedas. Prueba de nuevo en un momento.']);
        $this->travel(31)->seconds();
        RateLimiter::clear('nominatim');

        $this->actingAs($this->user)->getJson('/account/zone/search?q=Gràcia')
            ->assertOk()
            ->assertJsonPath('results.0.name', 'Gràcia, Barcelona');
    })->with([503, 429, 403]);

    it('tras un fallo, deja 30 segundos sin preguntar a Nominatim', function () {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('error', 503)]);

        $this->actingAs($this->user)->getJson('/account/zone/search?q=Gràcia')->assertStatus(429);
        RateLimiter::clear('nominatim');
        $this->actingAs($this->user)->getJson('/account/zone/search?q=Sants')->assertStatus(429);

        Http::assertSentCount(1);
    });

    it('un timeout o una respuesta que no es una lista de sitios piden probar en un momento, nunca un error 500', function (string $url, Closure $reply) {
        Http::fake(['nominatim.openstreetmap.org/*' => $reply]);

        $this->actingAs($this->user)->getJson($url)
            ->assertStatus(429)
            ->assertJson(['message' => 'Demasiadas búsquedas. Prueba de nuevo en un momento.']);
    })->with([
        'Mi zona' => '/account/zone/search?q=Gràcia',
        'sitio al liberar' => '/places/search?q=Gràcia',
        'ciudad al capturar' => '/places/cities?q=Girona',
    ])->with([
        'timeout' => fn () => fn () => throw new ConnectionException('timeout'),
        'objeto en vez de lista' => fn () => fn () => Http::response(['error' => 'Unable to geocode']),
        'sitio sin coordenadas' => fn () => fn () => Http::response([['display_name' => 'Gràcia']]),
    ]);

    it('pide sesión', function () {
        $this->getJson('/account/zone/search?q=Gràcia')->assertUnauthorized();
    });
});
