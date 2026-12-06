{{--
    Menú de usuario (#95): saludo, cifras y estado de Mi zona. Lo usan el desplegable y el
    panel lateral de móvil. $menuStats y $menuZone llegan de HeaderComposer, calculados una
    vez para los dos (#317); $zoneToggleId, del @include.
--}}
@php
    $currentUser = auth()->user();
@endphp
<div class="flex flex-col gap-3 px-3 pb-3 pt-2.5">
    <p class="truncate text-lg font-semibold text-route">{{ __('Hi, :username', ['username' => $currentUser->username]) }}</p>
    <div class="flex items-baseline justify-between">
        <p><span class="font-bold text-ink">{{ $menuStats->released }}</span> <span class="text-ink-soft">{{ __('released') }}</span></p>
        <p><span class="font-bold text-ink">{{ $menuStats->caught }}</span> <span class="text-ink-soft">{{ __('caught') }}</span></p>
    </div>
    {{-- Interruptor de verdad (#99): apaga o enciende la zona; sin zona, lleva a elegirla.
         Un id por sitio, porque el desplegable y el panel de móvil están a la vez en la página --}}
    <x-zone-toggle :zone="$menuZone" :id="$zoneToggleId" class="-mx-3 rounded-md px-3 py-1.5" />
</div>
