{{--
    Pestaña «Viaje» de la ficha (#171). Diseño: docs/diseno/v0.5.0 (viaje y sus estados).
    Las paradas salen de TraceJourney (#170): en orden, con sitio, punto o solo ciudad, y
    fecha en franja. Nunca quién (ADR-0010): la columna «Quién» es la del diario (authorFor).
--}}
@php
    use App\Books\Journey;
    use App\Enums\LocationKind;

    $stops = $journey->stops;
    $located = array_values(array_filter($stops, fn ($s) => $s->hasPlace()));
    $last = end($stops) ?: null;
    $total = $journey->totalLabel();
    $authors = $entries->keyBy('id');
    $badge = function ($stop) use ($last): string {
        $base = 'inline-flex size-7 shrink-0 items-center justify-center rounded-full font-display text-sm font-bold';

        return $base.' '.match (true) {
            ! $stop->hasPlace() => 'border-2 border-dashed border-ink-soft bg-white text-ink-soft',
            $stop->kind === LocationKind::City => 'border-2 border-dashed border-stamp bg-[#ece9f8] text-stamp',
            default => 'bg-stamp text-white',
        }.($stop === $last && $stop->hasPlace() ? ' ring-[3px] ring-label' : '');
    };
    $segment = fn ($stop) => match (true) {
        ! $stop->hasPlace() => __('Does not add up'),
        $stop->segmentKm === null => __('Start'),
        default => Journey::kmLabel($stop->segmentKm, $stop->approximate),
    };
    $place = fn ($stop) => $stop->hasPlace() ? $stop->placeName : __('Without saying where');
@endphp

@if (! $journey->hasStarted())
    <section aria-labelledby="journey-title" class="overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]">
        <h2 id="journey-title" class="border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 text-lg font-extrabold lg:px-5 lg:text-xl">{{ __('Its journey') }}</h2>
        <div class="flex items-start gap-4 px-4 py-5 lg:px-5">
            <svg class="size-12 shrink-0 text-gilt" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="42" height="42" rx="4" stroke-dasharray="5 4"/><path d="M12 32l7-7 6 5 11-11" stroke-dasharray="3 3"/></svg>
            <div>
                <p class="font-display text-lg font-bold">{{ __('It has not left home yet') }}</p>
                <p class="mt-1">{{ __('When someone releases it somewhere, its journey will show up here.') }}</p>
            </div>
        </div>
    </section>
@else
    <section aria-labelledby="journey-title" class="overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]">
        <div class="flex items-start justify-between gap-4 border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 lg:px-5">
            <h2 id="journey-title" class="text-lg font-extrabold lg:text-xl">{{ __('Its journey') }}*</h2>
            <dl class="hidden gap-7 lg:flex">
                <div><dt class="font-display text-[0.8125rem] font-semibold text-ink-soft">{{ __('Distance') }}</dt><dd class="font-mono text-lg font-semibold">{{ $total ?? '—' }}</dd></div>
                <div><dt class="font-display text-[0.8125rem] font-semibold text-ink-soft">{{ __('Stops') }}</dt><dd class="font-mono text-lg font-semibold">{{ count($stops) }}</dd></div>
            </dl>
        </div>

        @if ($located)
            <div x-data="journeyMap(@js([
                    'stops' => array_map(fn ($s) => [
                        'number' => $s->number,
                        'lat' => $s->latitude,
                        'lon' => $s->longitude,
                        'kind' => $s->kind?->value,
                        'last' => $s === $last,
                    ], $stops),
                    'cityRadius' => App\Books\CityArea::RADIUS_M,
                    'center' => [$located[0]->latitude, $located[0]->longitude],
                    'zoom' => 12,
                    'tiles' => config('zbooks.map.tiles'),
                    'attribution' => config('zbooks.map.attribution'),
                 ]))">
                <div x-ref="map" class="h-72 lg:h-[26rem]" role="img"
                     aria-label="{{ __('Map of its journey: :count stops', ['count' => count($stops)]) }}"></div>
            </div>
        @endif

        <div class="flex flex-col gap-3 px-4 py-4 lg:px-5">
            <dl class="flex gap-10 lg:hidden">
                <div><dt class="font-display text-[0.8125rem] font-semibold text-ink-soft">{{ __('Distance') }}</dt><dd class="font-mono text-xl font-semibold">{{ $total ?? '—' }}</dd></div>
                <div><dt class="font-display text-[0.8125rem] font-semibold text-ink-soft">{{ __('Stops') }}</dt><dd class="font-mono text-xl font-semibold">{{ count($stops) }}</dd></div>
            </dl>

            @if ($journey->km === null)
                <p>{{ __('Its journey has just started. When someone finds it and leaves it somewhere else, you will see the line and the kilometres here.') }}</p>
            @else
                <ul class="flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-ink-soft" aria-label="{{ __('Map key') }}">
                    <li class="flex items-center gap-2"><span class="size-3 rounded-full bg-stamp" aria-hidden="true"></span>{{ __('Exact spot') }}</li>
                    <li class="flex items-center gap-2"><span class="size-3 rounded-full border-2 border-dashed border-stamp" aria-hidden="true"></span>{{ __('Only the city') }}</li>
                    <li class="flex items-center gap-2"><span class="h-[3px] w-5 rounded bg-route" aria-hidden="true"></span>{{ __('Straight line between places') }}</li>
                    <li class="flex items-center gap-2"><span class="w-5 border-t-[3px] border-dotted border-route/70" aria-hidden="true"></span>{{ __('No place (unknown)') }}</li>
                </ul>
            @endif

            @if ($journey->isWithReader())
                <p class="flex items-start gap-2.5">
                    <svg class="mt-1 size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h4v16H4zM10 4h4v16h-4zM16 5l4 1-3 14-4-1z"/></svg>
                    <span><strong class="font-display">{{ __('It is now in the hands of a reader.') }}</strong> {{ __('The journey goes as far as the last known stop; we do not show where it is now or who has it.') }}</span>
                </p>
            @endif

            @if ($journey->km !== null)
                <p class="border-t border-catalog-border pt-3 text-sm text-ink-soft">{{ __('Kilometres are in a straight line between places; with a city-only stop, approximate (≈). Stops without a place do not add up.') }}</p>
            @endif
        </div>
    </section>

    <section aria-labelledby="stops-title" class="overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]">
        <h2 id="stops-title" class="border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 text-lg font-extrabold lg:px-5 lg:text-xl">{{ __('Stops, in order') }}</h2>
        <ol>
            @foreach ($stops as $stop)
                <li class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 border-b border-[#e3dcc6] px-4 py-3 last:border-b-0 lg:grid-cols-[2rem_10.5rem_6.5rem_minmax(0,1fr)_5.5rem_6rem] lg:items-baseline lg:gap-4 lg:px-5">
                    <span class="{{ $badge($stop) }} row-span-4 lg:row-span-1" aria-label="{{ __('Stop :number', ['number' => $stop->number]) }}">{{ $stop->hasPlace() ? $stop->number : '?' }}</span>
                    <span class="justify-self-start -rotate-2 whitespace-nowrap rounded border-2 border-stamp px-2 py-0.5 font-mono text-xs font-semibold text-stamp">{{ $stop->moment->label() }}</span>
                    <span class="font-display font-bold lg:font-serif lg:font-normal">{{ $stop->type->label() }}</span>
                    <span @class(['text-ink-soft' => ! $stop->hasPlace()])>{{ $place($stop) }}@if ($stop->kind === LocationKind::City) <span class="text-ink-soft">({{ __('only the city') }})</span>@endif</span>
                    <span class="col-start-2 text-ink-soft lg:col-start-auto lg:text-ink">{{ $segment($stop) }}</span>
                    <span class="col-start-2 text-ink-soft lg:col-start-auto lg:text-ink">{{ $authors->get($stop->entryId)?->authorFor(auth()->user()) }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    <p class="text-sm text-ink-soft">* {{ __('It is the last recorded location: someone may have moved it without telling.') }}</p>
@endif
