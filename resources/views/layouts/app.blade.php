<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description ?? __('Leave a book in a public place and follow its journey around the world.') }}">

    <title>{{ isset($title) ? $title . ' | ' . config('app.name') : config('app.name') . ': ' . __('books that travel') }}</title>

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Se cargan siempre: Alpine (incluido en Livewire) se usa también en páginas sin componentes --}}
    @livewireStyles
</head>
<body class="flex min-h-screen flex-col">
    <a href="#content"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-ink focus:px-4 focus:py-2 focus:text-paper">
        {{ __('Skip to content') }}
    </a>

    @include('partials.header')

    {{-- Logros (#268): sale al cargar la página siguiente a conseguirlo --}}
    <x-achievement-banner />

    {{-- La banda (#259, #276): las frases que manda Fortify y los avisos que ninguna página ha
         enseñado en su sitio. Un código (`password-updated`) o una clave sin traducir nunca salen en crudo. --}}
    @foreach (App\View\Components\Notice::banner() as $banner)
        <div role="status" data-banner class="border-b border-route/30 bg-route/10">
            <p class="mx-auto max-w-6xl px-4 py-3 font-display font-semibold text-route sm:px-6">{{ $banner }}</p>
        </div>
    @endforeach

    @auth
        @unless (auth()->user()->hasVerifiedEmail() || request()->routeIs('verification.notice'))
            <div class="border-b border-label/60 bg-label/25">
                <p class="mx-auto max-w-6xl px-4 py-3 text-[0.95rem] sm:px-6">
                    {{ __('Verify your email to register, release or catch books.') }}
                    <a href="{{ route('verification.notice') }}" class="font-display font-bold text-stamp hover:text-stamp-dark">{{ __('Resend the email') }}</a>
                </p>
            </div>
        @endunless
    @endauth

    <main id="content" class="flex-1">
        {{ $slot }}
    </main>

    @include('partials.footer')

    @livewireScripts
</body>
</html>
