<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\View\ViewException;

/*
| Los iconos que se repiten van en <x-app-icon> (#320): decorativos por defecto y con sus
| trazos en un solo sitio.
*/

it('pinta el icono decorativo, con sus clases', function () {
    $html = Blade::render('<x-app-icon name="lock" class="size-4" />');

    expect($html)->toContain('aria-hidden="true"')->toContain('class="size-4"')->toContain('M8 11V8a4 4 0 0 1 8 0v3');
});

it('un icono que no existe falla con un mensaje claro', function () {
    Blade::render('<x-app-icon name="locks" />');
})->throws(ViewException::class, 'Icono desconocido: «locks»');

it('lo de dentro se añade al SVG: el ojo tacha la contraseña visible', function () {
    $html = Blade::render('<x-app-icon name="eye"><path d="M4 4l16 16"/></x-app-icon>');

    expect($html)->toContain('<circle cx="12" cy="12" r="3"/><path d="M4 4l16 16"/></svg>');
});

it('los trazos de cada icono solo están en el componente', function (string $path) {
    $files = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($file) => str_contains($file->getContents(), $path))
        ->map(fn ($file) => $file->getRelativePathname())
        ->values()
        ->all();

    expect($files)->toBe(['components/app-icon.blade.php']);
})->with(['candado' => 'M8 11V8a4 4 0 0 1 8 0v3', 'mano' => 'M7 10v11H3V10z', 'ojo' => 'M2 12s3.5-7 10-7']);
