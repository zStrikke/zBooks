{{--
    Libros cerca (#172). Diseño: docs/diseno/v0.5.0 (libros cerca y sus estados).
    Con Mi zona encendida: los liberados cuya última ubicación cae en el radio, del más
    cerca al más lejos. Nunca quién los dejó (ADR-0010); la zona solo la ve su dueño.
--}}
@php
    use App\Books\Journey;

    $card = 'overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]';
    $cardTitle = 'border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 text-lg font-extrabold lg:px-5';
    $primary = 'inline-flex min-h-12 items-center justify-center rounded-lg bg-stamp px-5 font-display font-bold text-white hover:bg-stamp-dark';
    $secondary = 'inline-flex min-h-12 items-center justify-center rounded-lg border-2 border-stamp px-5 font-display font-bold text-stamp hover:bg-white';
    $radius = $zone ? Journey::kmLabel($zone->radius_m / 1000, false) : null;
    $pin = '<svg class="size-10 text-gilt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
@endphp

<x-layouts::app :title="__('Books nearby')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        @if (! $zone || ! $zone->is_active)
            <div class="mx-auto max-w-3xl">
                <h1 class="sr-only">{{ __('Books nearby') }}</h1>
                <section aria-labelledby="nearby-state" class="{{ $card }}">
                    <h2 class="{{ $cardTitle }}">{{ __('Books nearby') }}</h2>
                    <div class="flex flex-col items-start gap-3 px-4 py-5 lg:px-5">
                        {!! $pin !!}
                        @if (! $zone)
                            <p id="nearby-state" class="font-display text-xl font-extrabold">{{ __('Choose where you move around') }}</p>
                            <p>{{ __('Tell us your zone and we will show you the books released nearby. Nobody else sees your zone.') }}</p>
                            <a href="{{ route('account') }}#zone" class="{{ $primary }}">{{ __('Choose my zone') }}</a>
                        @else
                            <p id="nearby-state" class="font-display text-xl font-extrabold">{{ __('Your zone is off') }}</p>
                            <p>{{ __('You have it saved (:radius), but «Books nearby» only looks at your zone when it is on. Only you can see it.', ['radius' => $radius]) }}</p>
                            <form method="POST" action="{{ route('account.zone.toggle') }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="active" value="1">
                                <button type="submit" class="{{ $primary }}">{{ __('Turn on My zone') }}</button>
                            </form>
                        @endif
                    </div>
                </section>
            </div>
        @else
            <div class="mb-6 flex flex-wrap items-center gap-3 lg:gap-4">
                <h1 class="mr-2 text-[2rem] font-extrabold leading-tight lg:text-[2.5rem]">{{ __('Books nearby') }}*</h1>
                <span class="inline-flex items-center gap-2 rounded-full border border-line-strong bg-white px-4 py-1.5 font-display font-semibold">
                    <svg class="size-4 text-stamp" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                    {{ __('My zone') }} · {{ $radius }}
                </span>
                <a href="{{ route('account') }}#zone" class="{{ $secondary }} min-h-11">{{ __('Change zone') }}</a>
            </div>

            {{--
                Punto ↔ fila (#295): pulsar un punto marca su fila (en escritorio la trae a la vista; en
                móvil abre un globo con «Ver en la lista») y el ratón o el foco en una fila resaltan su punto.
                Diseño: docs/diseno/v0.7.x.
            --}}
            <div class="flex flex-col gap-6 lg:flex-row-reverse lg:items-start"
                 x-data="nearbyMap(@js([
                    'center' => [$zone->location->getLatitude(), $zone->location->getLongitude()],
                    'radius' => $zone->radius_m,
                    'books' => array_map(fn ($b, $i) => [
                        'number' => $i + 1, 'lat' => $b->latitude, 'lon' => $b->longitude,
                        'title' => $b->book->work->title,
                        'distance' => Journey::kmLabel($b->distanceKm, true),
                        'label' => __(':number. :title, :distance away', ['number' => $i + 1, 'title' => $b->book->work->title, 'distance' => Journey::kmLabel($b->distanceKm, false)]),
                    ], $books, array_keys($books)),
                    'seeInList' => __('See in the list'),
                    'zoom' => 13,
                    'tiles' => config('zbooks.map.tiles'),
                    'attribution' => config('zbooks.map.attribution'),
                 ]))">
                <div class="lg:sticky lg:top-6 lg:min-w-0 lg:flex-1">
                    <div x-ref="map" class="h-80 overflow-hidden rounded-md border border-catalog-border lg:h-[38rem]" role="group"
                         aria-label="{{ trans_choice('Map of your zone with :count book|Map of your zone with :count books', count($books), ['count' => count($books)]) }}"></div>
                    @if ($books)
                        <p class="mt-2.5 flex items-start gap-2 text-[0.95rem] text-ink-soft">
                            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                            <span class="hidden lg:inline">{{ __('Click a number to see its book in the list. You can also go through them with the Tab key.') }}</span>
                            <span class="lg:hidden">{{ __('Tap a number to see which book it is.') }}</span>
                        </p>
                    @endif
                </div>

                <div class="flex flex-col gap-6 lg:w-[29rem] lg:shrink-0">
                    @if ($books)
                        <section aria-labelledby="nearby-list" class="{{ $card }}">
                            <div class="border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 lg:px-5">
                                <h2 id="nearby-list" class="text-lg font-extrabold">{{ __('Books released in your zone') }}</h2>
                                <p class="text-[0.95rem] text-ink-soft">{{ trans_choice(':count book, nearest first|:count books, nearest first', count($books), ['count' => count($books)]) }}</p>
                            </div>
                            <ol data-nearby-list class="lg:max-h-[33rem] lg:overflow-y-auto">
                                @foreach ($books as $i => $nearby)
                                    @php($work = $nearby->book->work)
                                    @php($n = $i + 1)
                                    <li data-nearby-row="{{ $n }}" :data-selected="selected === {{ $n }}"
                                        @pointerenter="hover({{ $n }}, $event)" @pointerleave="hover(null, $event)" @focusin="focus({{ $n }})" @focusout="focus(null)"
                                        class="flex scroll-mt-4 gap-3 border-b border-[#e3dcc6] px-4 py-3.5 transition-colors last:border-b-0 lg:px-5"
                                        :class="{ 'bg-cardstock/60 shadow-[inset_5px_0_0_var(--color-gilt)]': selected === {{ $n }}, 'bg-cardstock/25': selected !== {{ $n }} && lit === {{ $n }} }">
                                        <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-stamp font-display text-sm font-bold text-white" aria-hidden="true"
                                              :class="(selected === {{ $n }} || lit === {{ $n }}) && 'ring-2 ring-gilt ring-offset-1'">{{ $n }}</span>
                                        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                                            <div class="flex items-baseline justify-between gap-3">
                                                <a href="{{ route('books.public.show', $nearby->book->public_id) }}" class="font-serif text-lg font-semibold leading-snug hover:text-stamp hover:underline">{{ $work->title }}</a>
                                                <span class="shrink-0 font-mono text-[0.95rem] font-semibold text-stamp">{{ Journey::kmLabel($nearby->distanceKm, true) }}</span>
                                            </div>
                                            <p class="font-serif italic text-ink-soft">{{ $work->author }}</p>
                                            <p>{{ $nearby->placeName }}</p>
                                            <span class="mt-1 self-start -rotate-2 whitespace-nowrap rounded border-2 border-stamp px-2 py-0.5 font-mono text-xs font-semibold text-stamp">{{ $nearby->moment->label() }}</span>
                                            <p x-show="selected === {{ $n }}" x-cloak class="mt-1.5 font-mono text-xs font-semibold text-cardstock-ink">{{ __('Marked on the map') }}</p>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </section>
                    @else
                        <section aria-labelledby="nearby-empty" class="{{ $card }}">
                            <div class="flex flex-col items-start gap-3 px-4 py-5 lg:px-5">
                                <h2 id="nearby-empty" class="font-display text-xl font-extrabold">{{ __('No book released around your zone') }}</h2>
                                <p>{{ __('Nobody has left one less than :radius away yet. You can be the first, or widen your zone.', ['radius' => $radius]) }}</p>
                                <div class="flex flex-wrap gap-3">
                                    <a href="{{ route('books.index') }}" class="{{ $primary }}">{{ __('Release a book') }}</a>
                                    <a href="{{ route('account') }}#zone" class="{{ $secondary }}">{{ __('Widen my zone') }}</a>
                                </div>
                            </div>
                        </section>
                    @endif
                </div>
            </div>

            <p class="mt-6 text-sm text-ink-soft">{{ __('Distances are approximate, from the centre of your zone.') }} * {{ __('Each location is the last one recorded: someone may have moved it without telling.') }}</p>
        @endif

        <p class="mt-5 flex items-start gap-2.5 text-[0.95rem] text-ink-soft">
            <svg class="mt-0.5 size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
            <span>{{ __('On zBooks nobody sees who left a book or where you live: only you see your zone.') }}</span>
        </p>
    </div>
</x-layouts::app>
