{{--
    Dónde está (#129, ADR-0018): la última entrada del diario con sitio. Con punto, una
    chincheta; con solo la ciudad (#130), un círculo. Siempre con el asterisco: alguien
    puede haberlo movido sin contarlo. Nunca dice quién lo dejó.
--}}
@php
    use App\Enums\JournalEntryType;
    use App\Enums\LocationKind;

    $esCiudad = $entrada->location_kind === LocationKind::City;
    $liberado = $entrada->type === JournalEntryType::Released;
@endphp
<section aria-labelledby="donde-esta" class="overflow-hidden rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc] lg:flex">
    <div x-data="fichaMapa(@js([
            'lat' => $entrada->location?->getLatitude(),
            'lon' => $entrada->location?->getLongitude(),
            'ciudad' => $esCiudad,
            'radioCiudad' => App\Books\CityArea::RADIUS_M,
            'centro' => [$entrada->location?->getLatitude(), $entrada->location?->getLongitude()],
            'zoom' => $esCiudad ? 12 : 16,
            'teselas' => config('zbooks.map.tiles'),
            'atribucion' => config('zbooks.map.attribution'),
         ]))" class="lg:min-w-0 lg:flex-1">
        <div x-ref="mapa" class="h-52 lg:h-full lg:min-h-64" role="img"
             aria-label="{{ $esCiudad ? __('Map: the book is somewhere in :place', ['place' => $entrada->place_name]) : __('Map: the book is at :place', ['place' => $entrada->place_name]) }}"></div>
    </div>
    <div class="flex flex-col gap-1.5 px-4 py-3.5 lg:w-72 lg:shrink-0 lg:px-5 lg:py-5">
        <h2 id="donde-esta" class="text-lg font-extrabold lg:text-xl">{{ __('Where it is') }}*</h2>
        <p class="font-serif text-[1.0625rem] font-semibold">{{ $esCiudad ? __('Somewhere in :place', ['place' => $entrada->place_name]) : $entrada->place_name }}</p>
        <p class="text-[0.95rem] text-tinta-suave">
            {{ $liberado ? __('Released') : __('Caught') }} · {{ $entrada->moment()->label() }}@if ($esCiudad) · {{ __('we only know the city') }}@endif
        </p>
        @if ($liberado && $entrada->body)
            <p class="mt-1.5 font-serif italic leading-normal">{{ __('Hint') }}: «{{ $entrada->body }}»</p>
        @endif
        <p class="mt-auto border-t border-[#e3dcc6] pt-2.5 text-[0.8125rem] leading-normal text-tinta-suave">* {{ __('It is the last recorded location: someone may have moved it without telling.') }}</p>
    </div>
</section>
