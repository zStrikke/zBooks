{{--
    Dónde está (#129, ADR-0018): la última entrada del diario con sitio. Con punto, una
    chincheta; con solo la ciudad (#130), un círculo. Siempre con el asterisco: alguien
    puede haberlo movido sin contarlo. Nunca dice quién lo dejó. Si lo liberaron con
    foto del sitio (#217), va junto a la pista.
--}}
@php
    use App\Enums\JournalEntryType;
    use App\Enums\LocationKind;

    $isCity = $entry->location_kind === LocationKind::City;
    $wasReleased = $entry->type === JournalEntryType::Released;
@endphp
<section aria-labelledby="whereabouts-title" class="overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc] lg:flex">
    <div x-data="whereaboutsMap(@js([
            'lat' => $entry->location?->getLatitude(),
            'lon' => $entry->location?->getLongitude(),
            'isCity' => $isCity,
            'cityRadius' => App\Books\CityArea::RADIUS_M,
            'center' => [$entry->location?->getLatitude(), $entry->location?->getLongitude()],
            'zoom' => $isCity ? 12 : 16,
            'tiles' => config('zbooks.map.tiles'),
            'attribution' => config('zbooks.map.attribution'),
         ]))" class="lg:min-w-0 lg:flex-1">
        <div x-ref="map" class="h-52 lg:h-full lg:min-h-64" role="img"
             aria-label="{{ $isCity ? __('Map: the book is somewhere in :place', ['place' => $entry->place_name]) : __('Map: the book is at :place', ['place' => $entry->place_name]) }}"></div>
    </div>
    <div class="flex flex-col gap-1.5 px-4 py-3.5 lg:w-72 lg:shrink-0 lg:px-5 lg:py-5">
        <h2 id="whereabouts-title" class="text-lg font-extrabold lg:text-xl">{{ __('Where it is') }}*</h2>
        <p class="font-serif text-[1.0625rem] font-semibold">{{ $isCity ? __('Somewhere in :place', ['place' => $entry->place_name]) : $entry->place_name }}</p>
        <p class="text-[0.95rem] text-ink-soft">
            {{ $wasReleased ? __('Released') : __('Caught') }} · {{ $entry->moment()->label() }}@if ($isCity) · {{ __('we only know the city') }}@endif
        </p>
        @if ($wasReleased && $entry->body && ! $entry->isHidden())
            <p class="mt-1.5 font-serif italic leading-normal">{{ __('Hint') }}: «{{ $entry->body }}»</p>
        @endif
        {{-- La foto del sitio (#217), junto a la pista: ayuda a encontrarlo --}}
        @if ($wasReleased && $entry->showsPhoto())
            <div class="mt-1.5"><x-photo :url="route('entries.photo', $entry)" :title="$entry->photoTitle()" :alt="$entry->photoTitle()" :caption="$entry->body" /></div>
        @endif
        @if ($journey->hasStarted())
            <a href="{{ $journeyUrl }}" class="mt-3 self-start font-display font-semibold text-stamp underline hover:text-stamp-dark">{{ trans_choice('See its journey: :km:count stop|See its journey: :km:count stops', count($journey->stops), ['km' => $journey->totalLabel() ? $journey->totalLabel().', ' : '', 'count' => count($journey->stops)]) }} <span aria-hidden="true">→</span></a>
        @endif
        <p class="mt-auto border-t border-[#e3dcc6] pt-2.5 text-[0.8125rem] leading-normal text-ink-soft">* {{ __('It is the last recorded location: someone may have moved it without telling.') }}</p>
    </div>
</section>
