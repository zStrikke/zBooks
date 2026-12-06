{{--
    Iconos que se repiten en las vistas (#320): <x-app-icon name="lock" class="size-4" />.
    Decorativos por defecto (aria-hidden): el texto de al lado dice qué es. El contenido del
    componente se añade dentro del SVG (el ojo tacha la contraseña visible con un trazo).
--}}
@props(['name'])

@php
    $round = ['stroke-linecap' => 'round', 'stroke-linejoin' => 'round'];
    // Los trazos de cada icono y sus atributos propios, como eran en las vistas
    $icons = [
        // Candado: lo que es privado (ADR-0010). Con esquinas rectas
        'lock' => ['<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>', []],
        // Mano: «Me ha servido» y 👍 (#271)
        'thumbs-up' => ['<path d="M7 10v11H3V10z"/><path d="M7 10l4-8a3 3 0 0 1 3 3v4h6a2 2 0 0 1 2 2.3l-1.4 8A2 2 0 0 1 18.6 21H7"/>', $round],
        // Ojo: enseñar la contraseña
        'eye' => ['<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>', $round],
    ];
    throw_unless(isset($icons[$name]), InvalidArgumentException::class, "Icono desconocido: «{$name}». Los que hay: ".implode(', ', array_keys($icons)).'.');
    [$paths, $extra] = $icons[$name];
@endphp

<svg {{ $attributes->merge(['viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '2', ...$extra, 'aria-hidden' => 'true']) }}>{!! $paths !!}{{ $slot }}</svg>
