{{--
    Cabecera: logotipo, navegación, buscador de ZBID y acceso.
    Escritorio (lg): todo en una fila; con sesión, campana y avatar con desplegable (#95).
    Móvil: con sesión, el avatar a la izquierda abre un panel lateral con el menú de usuario,
    la navegación y el buscador; sin sesión, la hamburguesa abre el mismo panel.
--}}
<header x-data="{ open: false }" x-effect="document.body.classList.toggle('overflow-hidden', open)"
        @keydown.escape.window="open = false" class="border-b border-line bg-paper">
    <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3 sm:px-6 lg:gap-6 lg:py-4">
        @auth
            {{-- Móvil: el avatar abre el panel lateral --}}
            <button type="button" @click="open = true" :aria-expanded="open" aria-controls="mobile-panel"
                    class="flex shrink-0 rounded-full focus:outline-2 focus:outline-offset-2 focus:outline-stamp lg:hidden">
                <span class="sr-only">{{ __('Open the menu of :username', ['username' => auth()->user()->username]) }}</span>
                <x-mini-avatar :user="auth()->user()" />
            </button>
        @endauth

        <a href="{{ route('home') }}" class="flex items-center gap-2 font-display text-2xl font-bold tracking-tight">
            <x-logo class="h-8 w-8" />
            <span>zBooks</span>
        </a>

        <nav aria-label="{{ __('Main') }}" class="hidden items-center gap-6 text-[0.95rem] font-medium lg:flex">
            <a href="{{ route('books.nearby') }}" @if (request()->routeIs('books.nearby')) aria-current="page" @endif
               @class(['hover:text-stamp', 'border-b-2 border-stamp text-ink' => request()->routeIs('books.nearby')])>{{ __('Books nearby') }}</a>
            <span class="cursor-not-allowed text-ink-soft/60" title="{{ config('zbooks.coming_soon.zones') ? __('Available in version :version', ['version' => config('zbooks.coming_soon.zones')]) : __('Coming soon') }}">{{ __('Zones') }}</span>
        </nav>

        <form action="{{ route('zbid.search') }}" method="GET" role="search" class="ml-auto hidden md:block">
            <label for="zbid-header" class="sr-only">{{ __('Book ZBID code') }}</label>
            <div class="flex items-center rounded-md border border-line bg-white focus-within:border-stamp">
                <input id="zbid-header" name="code" type="text" required autocomplete="off" spellcheck="false"
                       placeholder="{{ __('Book code') }}"
                       class="w-44 bg-transparent px-3 py-1.5 font-mono text-sm uppercase placeholder:font-display placeholder:normal-case placeholder:text-ink-soft focus:outline-none">
                <button type="submit" class="px-3 py-1.5 text-sm font-semibold text-stamp hover:text-stamp-dark">
                    {{ __('Search') }}
                </button>
            </div>
        </form>

        @auth
            <div class="ml-auto flex items-center gap-1 md:ml-0">
                @include('partials.notifications')
                <div class="hidden lg:block">
                    @include('partials.user-menu')
                </div>
            </div>
        @else
            <div class="hidden items-center gap-4 font-display text-[0.95rem] font-medium lg:flex">
                <a href="{{ route('login') }}" class="hover:text-stamp">{{ __('Sign in') }}</a>
                <a href="{{ route('register') }}" class="rounded-md bg-stamp px-4 py-2 text-white hover:bg-stamp-dark">{{ __('Create account') }}</a>
            </div>
            <button type="button" @click="open = true" :aria-expanded="open" aria-controls="mobile-panel"
                    class="ml-auto rounded-md p-2 md:ml-0 lg:hidden">
                <span class="sr-only">{{ __('Open the menu') }}</span>
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        @endauth
    </div>

    {{-- Panel lateral de móvil (#95): se cierra con Escape, la ✕ o tocando fuera --}}
    <div x-show="open" x-cloak class="fixed inset-0 z-[1200] lg:hidden">
        <div x-show="open" x-transition.opacity @click="open = false" class="absolute inset-0 bg-ink/40" aria-hidden="true"></div>

        <div id="mobile-panel" x-show="open" role="dialog" aria-modal="true" aria-label="{{ __('Menu') }}"
             x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
             x-trap.noscroll="open"
             class="absolute inset-y-0 left-0 flex w-[min(20rem,85vw)] flex-col overflow-y-auto bg-white font-display text-[0.95rem] shadow-xl">

            <button type="button" @click="open = false" class="absolute right-2 top-2 rounded-md p-2 text-ink-soft hover:text-ink">
                <span class="sr-only">{{ __('Close the menu') }}</span>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>

            @auth
                <div class="flex flex-col items-center gap-1 px-4 pt-6">
                    <x-mini-avatar :user="auth()->user()" class="size-16 text-xl" />
                </div>
                <div class="px-2 text-center [&_.justify-between]:text-left">
                    @include('partials.user.summary', ['zoneToggleId' => 'zone-toggle-panel'])
                </div>
                <hr class="mx-5 border-line">
                <div class="px-2">
                    @include('partials.user.links')
                </div>
                <hr class="mx-5 border-line">
            @endauth

            <nav aria-label="{{ __('Main (mobile)') }}" class="flex flex-col px-2 py-2">
                <a href="{{ route('books.nearby') }}" @if (request()->routeIs('books.nearby')) aria-current="page" @endif class="flex items-center rounded-md px-3 py-2.5 hover:bg-paper-deep">{{ __('Books nearby') }}</a>
                <span class="flex items-center rounded-md px-3 py-2.5 text-ink-soft/60">{{ __('Zones') }}<span class="ml-auto font-mono text-xs">{{ config('zbooks.coming_soon.zones') ? 'v'.config('zbooks.coming_soon.zones') : __('coming soon') }}</span></span>
            </nav>

            <form action="{{ route('zbid.search') }}" method="GET" role="search" class="px-5 pb-4 md:hidden">
                <label for="zbid-mobile" class="mb-1 block text-sm font-medium">{{ __('Book code') }}</label>
                <div class="flex rounded-md border border-line bg-white focus-within:border-stamp">
                    <input id="zbid-mobile" name="code" type="text" required autocomplete="off" spellcheck="false"
                           class="min-w-0 flex-1 bg-transparent px-3 py-2 font-mono uppercase focus:outline-none">
                    <button type="submit" class="px-4 font-semibold text-stamp">{{ __('Search') }}</button>
                </div>
            </form>

            <div class="mt-auto border-t border-line px-2 py-2">
                @auth
                    @include('partials.user.logout')
                @else
                    <div class="flex flex-col gap-2 p-3">
                        <a href="{{ route('login') }}" class="rounded-md border-2 border-ink px-4 py-2.5 text-center font-semibold">{{ __('Sign in') }}</a>
                        <a href="{{ route('register') }}" class="rounded-md bg-stamp px-4 py-2.5 text-center font-semibold text-white">{{ __('Create account') }}</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</header>
