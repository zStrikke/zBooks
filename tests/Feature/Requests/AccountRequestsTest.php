<?php

use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Requests\Account\UpdateZoneRequest;
use App\Models\UserZone;
use Illuminate\Http\UploadedFile;

/*
| Form Requests de Mi cuenta (#180): perfil y Mi zona. Cada uno deja sus errores
| en su propia bolsa, para que la página sepa en qué sección enseñarlos.
*/

describe('perfil', function () {
    it('acepta una bio y una foto', function () {
        $data = ['bio' => 'Leo en el tren.', 'avatar' => UploadedFile::fake()->image('yo.jpg', 400, 400)];

        expect(failedFields((new UpdateProfileRequest)->rules(), $data))->toBe([]);
    });

    it('rechaza una bio larguísima, un fichero que no es imagen y fotos enormes', function (array $data, string $field) {
        expect(failedFields((new UpdateProfileRequest)->rules(), $data))->toBe([$field]);
    })->with([
        'bio larguísima' => fn () => [['bio' => str_repeat('a', 501)], 'bio'],
        'un PDF' => fn () => [['avatar' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')], 'avatar'],
        'más de 2 MB' => fn () => [['avatar' => UploadedFile::fake()->image('yo.jpg')->size(2049)], 'avatar'],
        'más de 6000 px' => fn () => [['avatar' => UploadedFile::fake()->image('yo.jpg', 6001, 100)], 'avatar'],
    ]);

    it('deja sus errores en la bolsa del perfil', function () {
        expect((fn () => $this->errorBag)->call(new UpdateProfileRequest))->toBe('updateProfile');
    });
});

describe('Mi zona', function () {
    $valid = ['latitude' => '41.4036', 'longitude' => '2.1744', 'radius_m' => '2000', 'source' => 'map'];

    it('acepta un punto con su radio', function () use ($valid) {
        expect(failedFields((new UpdateZoneRequest)->rules(), $valid))->toBe([]);
    });

    it('rechaza radios fuera de rango o de paso, puntos imposibles y orígenes inventados', function (array $data, string $field) use ($valid) {
        expect(failedFields((new UpdateZoneRequest)->rules(), [...$valid, ...$data]))->toBe([$field]);
    })->with([
        'radio por debajo' => [['radius_m' => (string) (UserZone::MIN_RADIUS_M - UserZone::RADIUS_STEP_M)], 'radius_m'],
        'radio por encima' => [['radius_m' => (string) (UserZone::MAX_RADIUS_M + UserZone::RADIUS_STEP_M)], 'radius_m'],
        'radio fuera del paso' => [['radius_m' => '2100'], 'radius_m'],
        'latitud imposible' => [['latitude' => '-91'], 'latitude'],
        'origen inventado' => [['source' => 'adivinado'], 'source'],
    ]);

    it('deja sus errores en la bolsa de Mi zona', function () {
        expect((fn () => $this->errorBag)->call(new UpdateZoneRequest))->toBe('updateZone');
    });
});
