{{-- Mis libros (#109): los ejemplares que tengo, del más reciente al más antiguo. Diseño: docs/diseno/v0.3.0 --}}
<x-layouts::app :title="__('My books')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('My books') }}</h1>
                @if ($books->isNotEmpty())
                    <p class="mt-1 text-tinta-suave lg:text-lg">{{ trans_choice(':count copy on your shelf|:count copies on your shelf', $books->count()) }}</p>
                @endif
            </div>
            @if ($books->isNotEmpty())
                <a href="{{ route('books.create') }}" class="inline-flex min-h-12 items-center justify-center rounded-lg bg-sello px-6 font-display font-bold text-white hover:bg-sello-oscuro">{{ __('Register a book') }}</a>
            @endif
        </div>

        @if ($books->isEmpty())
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
                <p class="text-tinta-suave lg:text-lg">{{ __('Register your first book and we will give you its ZBID for the label.') }}</p>
                <a href="{{ route('books.create') }}" class="inline-flex min-h-[3.25rem] w-full items-center justify-center rounded-lg bg-sello px-7 font-display text-[1.0625rem] font-bold text-white hover:bg-sello-oscuro sm:w-auto">{{ __('Register my first book') }}</a>
            </div>
        @else
            <ul class="mt-6 flex flex-col gap-2.5 lg:mt-7 lg:gap-3">
                @foreach ($books as $book)
                    <li class="rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]">
                        <a href="{{ route('books.show', $book->code()->formatted()) }}" class="flex items-center gap-3.5 px-3.5 py-3 hover:bg-white/60 lg:gap-5 lg:px-5 lg:py-3.5">
                            @if ($book->work->cover_url)
                                <img src="{{ $book->work->cover_url }}" alt="" referrerpolicy="no-referrer" loading="lazy" class="h-[52px] w-9 shrink-0 rounded-sm object-cover lg:h-[60px] lg:w-[42px]">
                            @else
                                <span aria-hidden="true" class="h-[52px] w-9 shrink-0 rounded-sm bg-tela shadow-[inset_0_0_0_3px_#1f3a33,inset_0_0_0_4px_#c9a64a] lg:h-[60px] lg:w-[42px]"></span>
                            @endif
                            <span class="flex min-w-0 flex-1 flex-col gap-1.5 lg:flex-row lg:items-center lg:gap-5">
                                <span class="min-w-0 lg:flex-1">
                                    <span class="block font-serif text-lg font-semibold leading-tight lg:text-xl">{{ $book->work->title }}</span>
                                    <span class="block text-sm text-tinta-suave lg:text-[0.95rem]">{{ $book->work->author }}@if ($book->work->languageName()) · {{ $book->work->languageName() }}@endif</span>
                                </span>
                                <span class="flex flex-wrap items-center gap-2.5 lg:gap-5">
                                    <span class="inline-flex items-center gap-2 rounded-md border-l-2 border-dashed border-cartulina-borde bg-cartulina px-2.5 py-1 lg:px-3 lg:py-1.5">
                                        <span class="hidden font-mono text-[0.6875rem] text-cartulina-tinta lg:inline">ZBID</span>
                                        <span class="font-mono text-sm font-semibold tracking-wider lg:text-base">{{ $book->code()->formatted() }}</span>
                                    </span>
                                    <span class="-rotate-3 whitespace-nowrap rounded border-2 border-sello px-1.5 py-px font-mono text-[0.6875rem] font-semibold text-sello lg:px-2 lg:py-0.5 lg:text-xs">{{ $book->status->label() }}</span>
                                </span>
                            </span>
                            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-5 max-w-[40rem] text-tinta-suave">{{ __('When you release one, it will leave your shelf and start its journey.') }}</p>
        @endif
    </div>
</x-layouts::app>
