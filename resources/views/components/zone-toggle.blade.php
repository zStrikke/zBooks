{{--
    Interruptor de Mi zona (#99): apaga o enciende la zona sin borrarla. Es un formulario,
    así que funciona sin JavaScript, y vuelve a la página en la que estabas.
    Sin zona guardada no se puede usar: lleva a Mi zona para elegirla.
    El switch va sin texto de estado (#292): su nombre es la etiqueta y aria-checked dice si está encendido.
    Why this way: sin texto, el botón sería solo el carril (32×16); min-h-6 min-w-11 le da un área de toque de 44×24 (WCAG 2.5.8).
--}}
@props(['zone', 'label' => __('My zone'), 'id' => 'zone-toggle'])

@php
    $isActive = (bool) $zone?->is_active;
@endphp

@if ($zone)
    <form method="POST" action="{{ route('account.zone.toggle') }}" {{ $attributes->class('flex items-center justify-between gap-3') }}>
        @csrf
        @method('PATCH')
        <input type="hidden" name="active" value="{{ $isActive ? 0 : 1 }}">
        <span id="{{ $id }}">{{ $label }}</span>
        <button type="submit" role="switch" aria-checked="{{ $isActive ? 'true' : 'false' }}"
                aria-labelledby="{{ $id }}"
                class="flex min-h-6 min-w-11 items-center justify-end rounded-full focus:outline-2 focus:outline-offset-2 focus:outline-stamp">
            <span aria-hidden="true" @class(['relative inline-flex h-4 w-8 items-center rounded-full transition-colors', 'bg-route/30' => $isActive, 'bg-line' => ! $isActive])>
                <span @class(['absolute size-5 rounded-full border-2 border-white shadow', 'right-[-2px] bg-route' => $isActive, 'left-[-2px] bg-ink-soft/50' => ! $isActive])></span>
            </span>
        </button>
    </form>
@else
    <a href="{{ route('account') }}#zone" {{ $attributes->class('flex items-center justify-between gap-3 hover:text-stamp') }}>
        <span>{{ $label }}</span>
        <span class="flex items-center gap-2 text-sm text-ink-soft">
            {{ __('choose it') }}
            <span aria-hidden="true" class="relative inline-flex h-4 w-8 items-center rounded-full bg-line opacity-60">
                <span class="absolute left-[-2px] size-5 rounded-full border-2 border-white bg-ink-soft/50 shadow"></span>
            </span>
        </span>
    </a>
@endif
