{{--
    Notificaciones (#95): la campana de la cabecera, junto al avatar. De momento
    solo enseña los tipos que llegarán, desactivados con su versión o «próximamente»
    (config/zbooks.php, coming_soon, #297).
--}}
@php
    $types = [
        [__('Private messages'), config('zbooks.coming_soon.private_messages'), 'M4 6h16v12H4zM4 7l8 6 8-6'],
        [__('Your books, caught'), config('zbooks.coming_soon.books_caught'), 'M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5zM9 10l2 2 4-4'],
        [__('Books released near you'), config('zbooks.coming_soon.books_nearby'), 'M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z'],
        [__('Events'), config('zbooks.coming_soon.events'), 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4'],
        [__('Friend requests'), config('zbooks.coming_soon.friend_requests'), 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM3 20a6 6 0 0 1 12 0M19 8v6M16 11h6'],
    ];
@endphp

<div x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" class="relative">
    <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="notifications-menu" aria-haspopup="true"
            class="flex size-10 items-center justify-center rounded-full text-ink-soft hover:bg-paper-deep hover:text-ink focus:outline-2 focus:outline-offset-2 focus:outline-stamp">
        <span class="sr-only">{{ __('Your notifications') }}</span>
        <svg class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a6 6 0 0 0-6 6v4.6L4.3 15.4A1 1 0 0 0 5.2 17h13.6a1 1 0 0 0 .9-1.6L18 12.6V8a6 6 0 0 0-6-6zM9.5 19a2.5 2.5 0 0 0 5 0z"/></svg>
    </button>

    <div id="notifications-menu" x-show="open" x-cloak x-transition.origin.top.right
         class="absolute right-0 z-[1100] mt-3 w-[min(19rem,calc(100vw-2rem))] rounded-2xl border border-line bg-white p-2 font-display text-[0.95rem] shadow-[0_24px_48px_-24px_rgba(23,32,43,0.45)]">
        <p class="px-3 pb-3 pt-2.5 text-lg font-semibold text-route">{{ __('Your notifications') }}</p>
        <hr class="mx-3 border-line">
        <ul class="flex flex-col py-2">
            @foreach ($types as [$text, $version, $icon])
                <li class="flex cursor-not-allowed items-center gap-3 rounded-md px-3 py-2.5 text-ink-soft/60"
                    title="{{ $version ? __('Available in version :version', ['version' => $version]) : __('Coming soon') }}">
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                    {{ $text }}
                    <span class="ml-auto shrink-0 font-mono text-xs">{{ $version ? 'v'.$version : __('coming soon') }}</span>
                </li>
            @endforeach
        </ul>
        <hr class="mx-3 border-line">
        <p class="px-3 pb-2 pt-3 text-sm leading-snug text-ink-soft">{{ __('For now we email you when someone catches one of your books, if you have notices turned on. Notifications here will come later.') }}</p>
    </div>
</div>
