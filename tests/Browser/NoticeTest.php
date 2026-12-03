<?php

use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Models\User;
use Clickbar\Magellan\Data\Geometries\Point;
use Illuminate\Support\Facades\Vite;

/*
| Avisos tras una acción (#276) que dependen de lo que se ve, no solo del HTML
*/

pest()->group('navegador');

beforeEach(function () {
    Vite::useHotFile(storage_path('framework/testing/no-vite.hot'));
});

it('al quitar la zona se ve «Zona quitada» junto al formulario', function () {
    $ana = User::factory()->create();
    $ana->homeZone()->create(['kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.4036, 2.1744), 'radius_m' => 2500]);
    $this->actingAs($ana);

    visit('/account')
        ->press('Quitar zona')
        ->assertSee('Zona quitada')
        ->assertVisible('[data-notice]');
});
