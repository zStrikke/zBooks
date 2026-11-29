{{--
    Reclamar una captura hecha sin cuenta (#132). Diseño: docs/diseno/v0.4.0 (reclamar).
    Llega desde el enlace del email. Sin sesión: entrar o crear una cuenta, y vuelve aquí.
--}}
@php
    $zbid = $book->code()->formatted();
    $stampClasses = '-rotate-2 whitespace-nowrap rounded border-2 border-stamp px-2 py-0.5 font-mono text-xs font-semibold text-stamp';
    $buttonClasses = 'inline-flex min-h-[3.25rem] items-center justify-center rounded-lg px-6 font-display text-[1.0625rem] font-bold';
@endphp

<x-layouts::app :title="__('This catch is yours')">
    <div class="mx-auto flex max-w-2xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-14">
        @if ($expired || $moved)
            <h1 class="text-[1.875rem] font-extrabold leading-tight lg:text-[2.625rem]">{{ $moved ? __('The book has already moved on') : __('This link has expired') }}</h1>
            <p class="text-ink-soft lg:text-lg">{{ $moved
                ? __('Someone has told its journey since your catch, so it can no longer be claimed. The catch stays in its journal as «a guest».')
                : __('Links to keep a catch last :days days. The catch stays in its journal as «a guest».', ['days' => App\Books\ClaimLinks::DAYS]) }}</p>
            <a href="{{ route('books.show', $zbid) }}" class="self-start font-display font-semibold text-stamp underline">{{ __('See its page') }}</a>
        @else
            <div>
                <h1 class="text-[1.875rem] font-extrabold leading-tight lg:text-[2.625rem]">{{ __('This catch is yours') }}</h1>
                <p class="mt-2 text-ink-soft lg:text-lg">{{ auth()->check() ? __('Keep it and the book will go to your shelf.') : __('Log in or create an account and the catch and the book will be yours.') }}</p>
            </div>

            <article class="flex flex-col gap-3 rounded-md border border-catalog-border bg-catalog px-5 py-4 shadow-[0_1px_0_#e9e2cc]">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="font-serif text-xl font-semibold">{{ $book->work->title }}</span>
                    <span class="font-mono font-semibold">{{ $zbid }}</span>
                </div>
                <div class="flex flex-wrap items-baseline gap-x-3.5 gap-y-1 border-t border-[#e3dcc6] pt-3">
                    <span class="{{ $stampClasses }}">{{ $entry->moment()->label() }}</span>
                    <span>{{ __('Caught') }} {{ __('by a guest') }}@if ($entry->place_name) <span class="text-ink-soft">· {{ $entry->place_name }}</span>@endif</span>
                    @if ($entry->body)
                        <em class="basis-full text-ink-soft">«{{ $entry->body }}»</em>
                    @endif
                </div>
            </article>

            @auth
                <form method="POST" action="{{ route('claims.claim', request()->route('token')) }}">
                    @csrf
                    <button type="submit" class="{{ $buttonClasses }} bg-stamp text-white hover:bg-stamp-dark">{{ __('Make the catch mine') }}</button>
                </form>
            @else
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <a href="{{ route('register', array_filter(['e' => request()->query('e')])) }}" class="{{ $buttonClasses }} bg-stamp text-white hover:bg-stamp-dark">{{ __('Create an account') }}</a>
                    <a href="{{ route('login') }}" class="{{ $buttonClasses }} border-2 border-ink hover:bg-white">{{ __('I already have an account') }}</a>
                </div>
                <p class="text-[0.95rem] text-ink-soft">{{ __('When you finish you will come back here. This link works once and expires on :date.', ['date' => $entry->claim_expires_at?->locale(app()->getLocale())->translatedFormat('j \d\e F')]) }}</p>
            @endauth
        @endif
    </div>
</x-layouts::app>
