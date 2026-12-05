{{--
    Un libro en Mis libros (#109). En «De viaje» (#129) enseña lo último que le pasó y dónde,
    con asterisco: es la última ubicación registrada. Nunca quién lo tiene.
    Si lo capturaste sin haberlo registrado (#294), el sello y dónde lo capturaste (la fecha, en escritorio).
--}}
@php
    $inTransit ??= false;
    $latest = $inTransit ? $book->latestEntry : null;
    $isNew = $latest?->place_name
        ? __(':what in :place', ['what' => $latest->type->label(), 'place' => $latest->place_name]).'*'
        : $book->status->publicLabel();
    $caught = ! $inTransit && $book->isCaughtBy(auth()->user());
    $caughtAt = $caught ? $book->latestCatch : null;
@endphp
<li class="rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]">
    <a href="{{ route('books.show', $book->code()->formatted()) }}" class="flex items-center gap-3.5 px-3.5 py-3 hover:bg-white/60 lg:gap-5 lg:px-5 lg:py-3.5">
        @if ($book->work->cover_url)
            <img src="{{ $book->work->cover_url }}" alt="" referrerpolicy="no-referrer" loading="lazy" class="h-[52px] w-9 shrink-0 rounded-sm object-cover lg:h-[60px] lg:w-[42px]">
        @else
            <span aria-hidden="true" class="h-[52px] w-9 shrink-0 rounded-sm bg-cloth shadow-[inset_0_0_0_3px_#1f3a33,inset_0_0_0_4px_#c9a64a] lg:h-[60px] lg:w-[42px]"></span>
        @endif
        <span class="flex min-w-0 flex-1 flex-col gap-1.5 lg:flex-row lg:items-center lg:gap-5">
            <span class="min-w-0 lg:flex-1">
                <span class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="font-serif text-lg font-semibold leading-tight lg:text-xl">{{ $book->work->title }}</span>
                    @if ($caught)
                        <x-caught-stamp compact />
                    @endif
                </span>
                @if ($inTransit)
            <span class="block text-sm lg:text-[0.95rem]">{{ $isNew }}</span>
        @elseif ($caughtAt?->place_name)
            <span class="block text-sm text-ink-soft lg:text-[0.95rem]">{{ $book->work->author }} · {{ __('in :place', ['place' => $caughtAt->place_name]) }}<span class="hidden lg:inline">, {{ $caughtAt->created_at->setTimezone(config('app.display_timezone'))->translatedFormat('j M Y') }}</span></span>
        @else
            <span class="block text-sm text-ink-soft lg:text-[0.95rem]">{{ $book->work->author }}@if ($book->work->languageName()) · {{ $book->work->languageName() }}@endif</span>
        @endif
            </span>
            <span class="flex flex-wrap items-center gap-2.5 lg:gap-5">
                <span class="inline-flex items-center gap-2 rounded-md border-l-2 border-dashed border-cardstock-border bg-cardstock px-2.5 py-1 lg:px-3 lg:py-1.5">
                    <span class="hidden font-mono text-[0.6875rem] text-cardstock-ink lg:inline">ZBID</span>
                    <span class="font-mono text-sm font-semibold tracking-wider lg:text-base">{{ $book->code()->formatted() }}</span>
                </span>
                <span @class(['-rotate-3 whitespace-nowrap rounded border-2 px-1.5 py-px font-mono text-[0.6875rem] font-semibold lg:px-2 lg:py-0.5 lg:text-xs', 'border-route text-route' => $inTransit, 'border-stamp text-stamp' => ! $inTransit])>{{ $inTransit ? __('Travelling') : $book->status->label() }}</span>
            </span>
        </span>
        <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
    </a>
</li>
