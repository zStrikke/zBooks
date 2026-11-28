{{--
    Liberar un libro (#129). Diseño: docs/diseno/v0.4.0 (liberar).
    El punto es exacto: es donde estará el libro y lo verá cualquiera. Por eso el aviso de
    solo sitios públicos va antes del nombre del sitio. Marcar el punto necesita JavaScript.
--}}
@php
    use App\Actions\Books\ReleaseBook;

    $obra = $book->work;
    $zbid = $book->code()->formatted();
    $campo = 'h-12 w-full rounded-lg border-2 border-linea-fuerte bg-white px-3.5 font-display text-[1.0625rem] focus:border-sello focus:outline-none';
    $lat = old('latitude');
    $lon = old('longitude');
@endphp

<x-layouts::app :title="__('Release the book')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <a href="{{ route('books.show', $zbid) }}" class="font-display text-[0.95rem] font-semibold text-sello underline">← {{ $obra->title }}</a>

        <div class="mt-3.5 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Release the book') }}</h1>
                <p class="mt-1.5 text-tinta-suave lg:text-lg">{{ __('Mark where you leave it so the next reader can find it.') }}</p>
            </div>
            <x-zbid-ticket :zbid="$zbid" :label="$obra->title" :stub="__('copy')" size="mediano" class="lg:min-w-72" />
        </div>

        <form method="POST" action="{{ route('books.release.store', $zbid) }}"
              x-data="liberarMapa(@js([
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
              ]))"
              class="mt-7 flex flex-col gap-8 lg:flex-row lg:items-start" novalidate>
            @csrf
            <input type="hidden" name="latitude" :value="lat" value="{{ $lat }}">
            <input type="hidden" name="longitude" :value="lon" value="{{ $lon }}">

            {{-- Mapa: en móvil, arriba --}}
            <div class="flex min-w-0 flex-1 flex-col gap-3">
                <span class="font-display text-[0.95rem] font-bold">{{ __('Where do you leave it?') }}</span>
                <div class="flex flex-wrap items-start gap-3">
                    <button type="button" @click="miUbicacion()" :disabled="localizando" :aria-busy="localizando"
                            class="inline-flex h-12 items-center gap-2 rounded-lg border-2 border-tinta px-4 font-display text-[0.95rem] font-bold hover:bg-white disabled:cursor-wait">
                        <svg x-show="! localizando" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                        <x-radar x-show="localizando" x-cloak class="text-sello" />
                        <span x-text="localizando ? @js(__('Locating you…')) : @js(__('Use my location'))">{{ __('Use my location') }}</span>
                    </button>
                    <div role="search" class="relative min-w-0 flex-1 basis-60">
                        <label for="liberar-buscar" class="sr-only">{{ __('Search the place') }}</label>
                        <div class="flex rounded-lg border-2 border-linea-fuerte bg-white focus-within:border-tinta">
                            <input id="liberar-buscar" type="search" x-model="consulta" autocomplete="off" @keydown.enter.prevent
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
                <div x-ref="mapa" class="h-60 overflow-hidden rounded-lg border-2 border-linea-fuerte lg:h-[28rem]" aria-label="{{ __('Map: tap where you leave the book') }}"></div>
                <p class="text-sm text-tinta-suave">{{ __('Tap the map or drag the pin to the exact spot.') }}</p>
                <noscript><p class="text-sm font-semibold text-error">{{ __('You need JavaScript to mark the spot on the map.') }}</p></noscript>
                @error('latitude') <p class="text-sm font-semibold text-error">{{ __('Mark on the map where you leave it.') }}</p> @enderror
            </div>

            <div class="rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc] lg:w-[25rem] lg:shrink-0">
                <div class="border-b-2 border-ficha-raya px-5 pb-2.5 pt-4 lg:px-6">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Release card') }}</span>
                </div>
                <div class="flex flex-col gap-5 px-5 py-5 lg:px-6">
                    <p role="note" class="flex gap-2.5 rounded-lg border border-[#e3c98a] bg-[#fbf0d9] px-3.5 py-3 text-[0.95rem] leading-normal">
                        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="#8a5a00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/></svg>
                        <span><strong>{{ __('Public places only:') }}</strong> {{ __('libraries, parks, stations, cafés… Never a home: everyone will see this spot.') }}</span>
                    </p>

                    <div class="flex flex-col gap-1.5">
                        <label for="place_name" class="font-display text-[0.95rem] font-bold">{{ __('Name of the place') }}</label>
                        <input id="place_name" name="place_name" value="{{ old('place_name') }}" maxlength="{{ ReleaseBook::PLACE_MAX }}" required
                               aria-describedby="place-ayuda @error('place_name') place-error @enderror" @error('place_name') aria-invalid="true" @enderror class="{{ $campo }}">
                        <p id="place-ayuda" class="text-sm text-tinta-suave">{{ __('How someone walking by would call it.') }}</p>
                        @error('place_name') <p id="place-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5" x-data="{ n: {{ mb_strlen((string) old('hint', '')) }} }">
                        <label for="hint" class="font-display text-[0.95rem] font-bold">{{ __('Hint to find it') }} <span class="font-normal text-tinta-suave">({{ __('optional') }})</span></label>
                        <textarea id="hint" name="hint" rows="3" maxlength="{{ ReleaseBook::HINT_MAX }}" @input="n = $el.value.length"
                                  aria-describedby="hint-cuenta @error('hint') hint-error @enderror" @error('hint') aria-invalid="true" @enderror
                                  class="{{ $campo }} h-auto py-2.5 leading-normal">{{ old('hint') }}</textarea>
                        <p id="hint-cuenta" class="text-right text-sm text-tinta-suave"><span x-text="n">{{ mb_strlen((string) old('hint', '')) }}</span> / {{ ReleaseBook::HINT_MAX }}</p>
                        @error('hint') <p id="hint-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" :disabled="! tienePunto" class="min-h-[3.25rem] rounded-lg bg-sello px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-sello-oscuro disabled:cursor-not-allowed disabled:opacity-60">{{ __('Release the book') }}</button>
                    <p x-show="! tienePunto" x-cloak class="-mt-2 text-sm text-tinta-suave">{{ __('First mark the spot on the map.') }}</p>
                    <p class="text-sm text-tinta-suave">{{ __('It will leave your shelf and you will follow it in «Travelling», in My books.') }}</p>
                </div>
            </div>
        </form>
    </div>
</x-layouts::app>
