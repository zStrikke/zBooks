{{--
    Elegir un punto exacto en el mapa (#129, #130): «Usar mi ubicación», buscador y
    chincheta que se arrastra. Envía {$prefijo}latitude y {$prefijo}longitude.
    Se usa al liberar y al capturar («un punto en el mapa», «ya lo he dejado»).
--}}
@php
    $prefijo ??= '';
    $lat = old($prefijo.'latitude');
    $lon = old($prefijo.'longitude');
@endphp
<div x-data="liberarMapa(@js([
        'lat' => is_numeric($lat) ? (float) $lat : null,
        'lon' => is_numeric($lon) ? (float) $lon : null,
        'centro' => [41.3879, 2.1699],
        'zoom' => 13,
        'teselas' => config('zbooks.map.tiles'),
        'atribucion' => config('zbooks.map.attribution'),
        'urlBusqueda' => route('account.zone.search'),
        'textos' => [
            'sinGeolocalizacion' => __('Your browser cannot share your location. Search the place or tap the map.'),
            'geolocalizacionDenegada' => __('We could not get your location. Check the permission, or search the place or tap the map.'),
            'sinResultados' => __('No places found. Try with the street and the city.'),
            'errorBusqueda' => __('The search is not available right now. Tap the map instead.'),
        ],
     ]))" class="flex flex-col gap-3">
    <input type="hidden" name="{{ $prefijo }}latitude" :value="lat" value="{{ $lat }}">
    <input type="hidden" name="{{ $prefijo }}longitude" :value="lon" value="{{ $lon }}">
    <div class="flex flex-wrap items-start gap-3">
        <button type="button" @click="miUbicacion()" :disabled="localizando" :aria-busy="localizando"
                class="inline-flex h-12 items-center gap-2 rounded-lg border-2 border-tinta px-4 font-display text-[0.95rem] font-bold hover:bg-white disabled:cursor-wait">
            <svg x-show="! localizando" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
            <x-radar x-show="localizando" x-cloak class="text-sello" />
            <span x-text="localizando ? @js(__('Locating you…')) : @js(__('Use my location'))">{{ __('Use my location') }}</span>
        </button>
        <div role="search" class="relative min-w-0 flex-1 basis-60">
            <label for="{{ $id }}-buscar" class="sr-only">{{ __('Search the place') }}</label>
            <div class="flex rounded-lg border-2 border-linea-fuerte bg-white focus-within:border-tinta">
                <input id="{{ $id }}-buscar" type="search" x-model="consulta" autocomplete="off" @keydown.enter.prevent
                       placeholder="{{ __('Search a library, park, station…') }}"
                       class="h-11 min-w-0 flex-1 bg-transparent px-3.5 font-display focus:outline-none">
                <span class="flex w-11 items-center justify-center text-sello">
                    <x-radar x-show="buscando" x-cloak />
                    <svg x-show="! buscando" class="size-4.5 text-tinta-suave" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/></svg>
                </span>
            </div>
            <ul x-show="resultados.length" x-cloak class="absolute inset-x-0 top-full z-[1000] mt-1 overflow-hidden rounded-lg border border-linea bg-white shadow-lg">
                <template x-for="lugar in resultados" :key="lugar.name">
                    <li>
                        <button type="button" @click="elegir(lugar.latitude, lugar.longitude)" x-text="lugar.name"
                                class="block w-full px-3.5 py-2.5 text-left text-[0.95rem] leading-snug hover:bg-papel focus:bg-papel"></button>
                    </li>
                </template>
            </ul>
        </div>
    </div>
    <p x-show="aviso" x-text="aviso" x-cloak role="status" class="text-sm font-semibold text-error"></p>
    <div x-ref="mapa" class="{{ $alto ?? 'h-60' }} overflow-hidden rounded-lg border-2 border-linea-fuerte" aria-label="{{ $etiquetaMapa }}"></div>
    <p class="text-sm text-tinta-suave">{{ __('Tap the map or drag the pin to the exact spot.') }}</p>
    <noscript><p class="text-sm font-semibold text-error">{{ __('You need JavaScript to mark the spot on the map.') }}</p></noscript>
    @error($prefijo.'latitude') <p class="text-sm font-semibold text-error">{{ __('Mark the spot on the map.') }}</p> @enderror
</div>
