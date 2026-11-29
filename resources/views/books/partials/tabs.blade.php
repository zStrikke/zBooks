{{-- Pestañas de la ficha (#171): dos páginas enlazadas; el mapa del viaje solo se carga en la suya --}}
@php
    $tabClasses = 'inline-flex min-h-12 items-center border-b-[3px] px-5 font-display text-[1.0625rem] font-bold';
    $total = $journey->totalLabel();
@endphp
<nav aria-label="{{ __('Book sections') }}" class="-mt-2 flex border-b border-line">
    <a href="{{ route('books.show', $zbid) }}" @if ($tab === 'details') aria-current="page" @endif
       @class([$tabClasses, 'border-stamp text-ink' => $tab === 'details', 'border-transparent text-ink-soft hover:text-ink' => $tab !== 'details'])>{{ __('Details') }}</a>
    <a href="{{ route('books.journey', $zbid) }}" @if ($tab === 'journey') aria-current="page" @endif
       @class([$tabClasses, 'border-stamp text-ink' => $tab === 'journey', 'border-transparent text-ink-soft hover:text-ink' => $tab !== 'journey'])>{{ __('Journey') }}@if ($total)<span class="font-semibold">&nbsp;· {{ $total }}</span>@endif</a>
</nav>
