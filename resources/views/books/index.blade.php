{{-- Mis libros (#109): los que tengo; en «De viaje» (#129), los que registré o liberé y ya no tengo; y los «Retirados» (#224). Diseño: docs/diseno/v0.3.0, v0.4.0 y v0.6.0 --}}
@php
    $isEmpty = $books->isEmpty() && $travelling->isEmpty() && $retired->isEmpty();
@endphp
<x-layouts::app :title="__('My books')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('My books') }}</h1>
                @unless ($isEmpty)
                    <p class="mt-1 text-ink-soft lg:text-lg">{{ trans_choice(':count copy on your shelf|:count copies on your shelf', $books->count()) }}@if ($travelling->isNotEmpty()) · {{ trans_choice(':count travelling|:count travelling', $travelling->count()) }}@endif@if ($retired->isNotEmpty()) · {{ trans_choice(':count retired|:count retired', $retired->count()) }}@endif</p>
                @endunless
            </div>
            @unless ($isEmpty)
                <a href="{{ route('books.create') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-stamp px-6 font-display font-bold text-white hover:bg-stamp-dark">{{ __('Register a book') }}</a>
            @endunless
        </div>

        @if ($isEmpty)
            <div class="mx-auto mt-12 flex max-w-[34rem] flex-col items-center gap-5 text-center">
                <svg class="h-auto w-56 lg:w-72" viewBox="0 0 220 170" aria-hidden="true">
                    <rect x="70" y="18" width="80" height="62" rx="4" fill="#fffdf7" stroke="#b29d63" stroke-width="2"/>
                    <path d="M70 32h80" stroke="#c2554b" stroke-width="2"/>
                    <path d="M80 46h50M80 56h60M80 66h36" stroke="#ddd5bf" stroke-width="2"/>
                    <rect x="20" y="60" width="180" height="96" rx="8" fill="#8a6a3e"/>
                    <rect x="20" y="60" width="180" height="14" rx="4" fill="#6e5330"/>
                    <rect x="80" y="96" width="60" height="26" rx="3" fill="#efe4c6" stroke="#5c4630" stroke-width="2"/>
                    <path d="M90 109h40" stroke="#b29d63" stroke-width="2" stroke-dasharray="3 3"/>
                    <path d="M96 132h28" stroke="#3d2e1d" stroke-width="5" stroke-linecap="round"/>
                </svg>
                <h2 class="text-[1.375rem] font-extrabold lg:text-[1.625rem]">{{ __('Your shelf is empty') }}</h2>
                <p class="text-ink-soft lg:text-lg">{{ __('Register your first book and we will give you its ZBID for the label.') }}</p>
                <a href="{{ route('books.create') }}" class="inline-flex min-h-[3.25rem] w-full items-center justify-center rounded-lg bg-stamp px-7 font-display text-[1.0625rem] font-bold text-white hover:bg-stamp-dark sm:w-auto">{{ __('Register my first book') }}</a>
            </div>
        @else
            @if ($books->contains(fn ($book) => $book->isCaughtBy(auth()->user())))
                {{-- Leyenda del sello (#294): en móvil el sello va sin texto en las filas --}}
                <p class="mt-5 flex flex-wrap items-center gap-x-2.5 gap-y-1.5 rounded-lg bg-cardstock p-3.5 text-ink lg:bg-transparent lg:p-0 lg:text-ink-soft">
                    <x-caught-stamp />
                    <span class="basis-full lg:basis-auto">{{ __('They stay here while you have them. The ones you registered, always, wherever they are.') }}</span>
                </p>
            @endif
            @if ($books->isNotEmpty())
                <h2 class="mt-7 flex items-baseline gap-2 text-xl font-extrabold lg:text-[1.375rem]">{{ __('On your shelf') }} <span class="font-mono text-sm font-medium text-ink-soft">{{ $books->count() }}</span></h2>
                <ul class="mt-3 flex flex-col gap-2.5 lg:gap-3">
                    @foreach ($books as $book)
                        @include('books.partials.row', ['book' => $book])
                    @endforeach
                </ul>
            @endif
            @if ($travelling->isNotEmpty())
                <h2 class="mt-8 flex items-baseline gap-2 text-xl font-extrabold lg:text-[1.375rem]">{{ __('Travelling') }} <span class="font-mono text-sm font-medium text-ink-soft">{{ $travelling->count() }}</span></h2>
                <ul class="mt-3 flex flex-col gap-2.5 lg:gap-3">
                    @foreach ($travelling as $book)
                        @include('books.partials.row', ['book' => $book, 'inTransit' => true])
                    @endforeach
                </ul>
            @endif
            @if ($travelling->isEmpty())
                @if ($books->isNotEmpty())
                    <p class="mt-5 max-w-[40rem] text-ink-soft">{{ __('When you release one, it will leave your shelf and start its journey.') }}</p>
                @endif
            @else
                <p class="mt-5 max-w-[40rem] text-ink-soft">{{ __('Here you keep following the books you registered or released.') }}</p>
                <p class="mt-1.5 text-sm text-ink-soft">* {{ __('Last recorded location.') }}</p>
            @endif
            @if ($retired->isNotEmpty())
                {{-- Retirados (#224): desde su ficha se pueden volver a liberar --}}
                <h2 class="mt-8 flex items-baseline gap-2 text-xl font-extrabold lg:text-[1.375rem]">{{ __('Retired books') }} <span class="font-mono text-sm font-medium text-ink-soft">{{ $retired->count() }}</span></h2>
                <p class="mt-1 text-ink-soft">{{ __('To put one back into circulation, open it and release it.') }}</p>
                <ul class="mt-3 flex flex-col gap-2.5 lg:gap-3">
                    @foreach ($retired as $book)
                        @include('books.partials.row', ['book' => $book])
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</x-layouts::app>
