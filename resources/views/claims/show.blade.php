{{--
    Reclamar una captura hecha sin cuenta (#132). Diseño: docs/diseno/v0.4.0 (reclamar).
    Llega desde el enlace del email. Sin sesión: entrar o crear una cuenta, y vuelve aquí.
--}}
@php
    $zbid = $book->code()->formatted();
    $sello = '-rotate-2 whitespace-nowrap rounded border-2 border-sello px-2 py-0.5 font-mono text-xs font-semibold text-sello';
    $boton = 'inline-flex min-h-[3.25rem] items-center justify-center rounded-lg px-6 font-display text-[1.0625rem] font-bold';
@endphp

<x-layouts::app :title="__('This catch is yours')">
    <div class="mx-auto flex max-w-2xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-14">
        @if ($expired)
            <h1 class="text-[1.875rem] font-extrabold leading-tight lg:text-[2.625rem]">{{ __('This link has expired') }}</h1>
            <p class="text-tinta-suave lg:text-lg">{{ __('Links to keep a catch last :days days. The catch stays in its journal as «a guest».', ['days' => App\Books\ClaimLinks::DAYS]) }}</p>
            <a href="{{ route('books.show', $zbid) }}" class="self-start font-display font-semibold text-sello underline">{{ __('See its page') }}</a>
        @else
            <div>
                <h1 class="text-[1.875rem] font-extrabold leading-tight lg:text-[2.625rem]">{{ __('This catch is yours') }}</h1>
                <p class="mt-2 text-tinta-suave lg:text-lg">{{ auth()->check() ? __('Keep it and it will be under your name.') : __('Log in or create an account and it will be under your name.') }}</p>
            </div>

            <article class="flex flex-col gap-3 rounded-md border border-ficha-borde bg-ficha px-5 py-4 shadow-[0_1px_0_#e9e2cc]">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="font-serif text-xl font-semibold">{{ $book->work->title }}</span>
                    <span class="font-mono font-semibold">{{ $zbid }}</span>
                </div>
                <div class="flex flex-wrap items-baseline gap-x-3.5 gap-y-1 border-t border-[#e3dcc6] pt-3">
                    <span class="{{ $sello }}">{{ $entry->moment()->label() }}</span>
                    <span>{{ __('Caught') }} {{ __('by a guest') }}@if ($entry->place_name) <span class="text-tinta-suave">· {{ $entry->place_name }}</span>@endif</span>
                    @if ($entry->body)
                        <em class="basis-full text-tinta-suave">«{{ $entry->body }}»</em>
                    @endif
                </div>
            </article>

            @auth
                <form method="POST" action="{{ route('claims.claim', request()->route('token')) }}">
                    @csrf
                    <button type="submit" class="{{ $boton }} bg-sello text-white hover:bg-sello-oscuro">{{ __('Make the catch mine') }}</button>
                </form>
            @else
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <a href="{{ route('register') }}" class="{{ $boton }} bg-sello text-white hover:bg-sello-oscuro">{{ __('Create an account') }}</a>
                    <a href="{{ route('login') }}" class="{{ $boton }} border-2 border-tinta hover:bg-white">{{ __('I already have an account') }}</a>
                </div>
                <p class="text-[0.95rem] text-tinta-suave">{{ __('When you finish you will come back here. This link works once and expires on :date.', ['date' => $entry->claim_expires_at?->locale(app()->getLocale())->translatedFormat('j \d\e F')]) }}</p>
            @endauth

            <p class="flex gap-2.5 rounded-lg bg-papel-hondo px-4 py-3 text-[0.95rem] leading-normal">
                <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="#1e7a6e" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.01"/></svg>
                <span>{{ __('If the book has already moved on, the catch will be yours anyway, but the book will not come back to your shelf.') }}</span>
            </p>
        @endif
    </div>
</x-layouts::app>
