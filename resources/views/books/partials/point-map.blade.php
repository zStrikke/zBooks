{{--
    Elegir un punto exacto en el mapa (#129, #130): «Usar mi ubicación», buscador y
    chincheta que se arrastra. Envía {$prefix}latitude y {$prefix}longitude.
    Se usa al liberar y al capturar («un punto en el mapa», «ya lo he dejado»).
--}}
@php
    $prefix ??= '';
    $lat = old($prefix.'latitude');
    $lon = old($prefix.'longitude');
@endphp
<div x-data="releaseMap(@js([
        'lat' => is_numeric($lat) ? (float) $lat : null,
        'lon' => is_numeric($lon) ? (float) $lon : null,
        'center' => [41.3879, 2.1699],
        'zoom' => 13,
        'tiles' => config('zbooks.map.tiles'),
        'attribution' => config('zbooks.map.attribution'),
        'searchUrl' => route('places.search'),
        'texts' => [
            'noGeolocation' => __('Your browser cannot share your location. Search the place or tap the map.'),
            'geolocationDenied' => __('We could not get your location. Check the permission, or search the place or tap the map.'),
            'noResults' => __('No places found. Try with the street and the city.'),
            'searchError' => __('The search is not available right now. Tap the map instead.'),
        ],
     ]))" class="flex flex-col gap-3">
    <input type="hidden" name="{{ $prefix }}latitude" :value="lat" value="{{ $lat }}">
    <input type="hidden" name="{{ $prefix }}longitude" :value="lon" value="{{ $lon }}">
    <div class="flex flex-wrap items-start gap-3">
        <button type="button" @click="useMyLocation()" :disabled="locating" :aria-busy="locating"
                class="inline-flex h-12 items-center gap-2 rounded-lg border-2 border-ink px-4 font-display text-[0.95rem] font-bold hover:bg-white disabled:cursor-wait">
            <svg x-show="! locating" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
            <x-radar x-show="locating" x-cloak class="text-stamp" />
            <span x-text="locating ? @js(__('Locating you…')) : @js(__('Use my location'))">{{ __('Use my location') }}</span>
        </button>
        <div role="search" class="relative min-w-0 flex-1 basis-60">
            <label for="{{ $id }}-search" class="sr-only">{{ __('Search the place') }}</label>
            <div class="flex rounded-lg border-2 border-line-strong bg-white focus-within:border-ink">
                <input id="{{ $id }}-search" type="search" x-model="query" autocomplete="off" @keydown.enter.prevent
                       placeholder="{{ __('Search a library, park, station…') }}"
                       class="h-11 min-w-0 flex-1 bg-transparent px-3.5 font-display focus:outline-none">
                <span class="flex w-11 items-center justify-center text-stamp">
                    <x-radar x-show="searching" x-cloak />
                    <svg x-show="! searching" class="size-4.5 text-ink-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/></svg>
                </span>
            </div>
            <ul x-show="results.length" x-cloak class="absolute inset-x-0 top-full z-[1000] mt-1 overflow-hidden rounded-lg border border-line bg-white shadow-lg">
                <template x-for="place in results" :key="place.name">
                    <li>
                        <button type="button" @click="choose(place.latitude, place.longitude)" x-text="place.name"
                                class="block w-full px-3.5 py-2.5 text-left text-[0.95rem] leading-snug hover:bg-paper focus:bg-paper"></button>
                    </li>
                </template>
            </ul>
        </div>
    </div>
    <p x-show="notice" x-text="notice" x-cloak role="status" class="text-sm font-semibold text-error"></p>
    <div x-ref="map" class="{{ $height ?? 'h-60' }} overflow-hidden rounded-lg border-2 border-line-strong" aria-label="{{ $mapLabel }}"></div>
    <p class="text-sm text-ink-soft">{{ __('Tap the map or drag the pin to the exact spot.') }}</p>
    <noscript><p class="text-sm font-semibold text-error">{{ __('You need JavaScript to mark the spot on the map.') }}</p></noscript>
    @error($prefix.'latitude') <p class="text-sm font-semibold text-error">{{ __('Mark the spot on the map.') }}</p> @enderror
</div>
