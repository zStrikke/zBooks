{{-- Menú de usuario (#95): Mi perfil, Mi cuenta y lo que aún no existe, desactivado con su versión.
     «Mis capturas» se quitó en la #137: lo capturado está en Mis libros (en tu estantería o de viaje) --}}
@php
    $currentUser = auth()->user();
    $comingSoon = [
        [__('Friends'), config('zbooks.coming_soon.friends'), 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M17 14a5 5 0 0 1 4 6'],
    ];
    $rowClasses = 'flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-left hover:bg-paper focus:bg-paper focus:outline-none';
@endphp
<nav aria-label="{{ __('Your account') }}" class="flex flex-col py-2">
    <a href="{{ route('profile.show', $currentUser->username) }}" class="{{ $rowClasses }}">
        <svg class="size-5 text-ink-soft" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0z"/></svg>
        {{ __('My profile') }}
    </a>
    <a href="{{ route('account') }}" class="{{ $rowClasses }}" @if (request()->routeIs('account')) aria-current="page" @endif>
        <svg class="size-5 text-ink-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/></svg>
        {{ __('My account') }}
    </a>
    <a href="{{ route('books.index') }}" class="{{ $rowClasses }}" @if (request()->routeIs('books.index')) aria-current="page" @endif>
        <svg class="size-5 text-ink-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5zM8 7h6"/></svg>
        {{ __('My books') }}
    </a>
    <a href="{{ route('books.create') }}" class="{{ $rowClasses }}" @if (request()->routeIs('books.create')) aria-current="page" @endif>
        <svg class="size-5 text-ink-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5zM11 8v6M8 11h6"/></svg>
        {{ __('Register a book') }}
    </a>
    @foreach ($comingSoon as [$text, $version, $icon])
        <span class="{{ $rowClasses }} cursor-not-allowed text-ink-soft/60 hover:bg-transparent" title="{{ $version ? __('Available in version :version', ['version' => $version]) : __('Coming soon') }}">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
            {{ $text }}
            <span class="ml-auto font-mono text-xs">{{ $version ? 'v'.$version : __('coming soon') }}</span>
        </span>
    @endforeach
</nav>
