{{--
    Sello «Capturado por ti» (#294): redondo, verde y dorado, con una mano que sostiene un libro,
    como el registro de insignias. Solo en Mis libros, que es privado (ADR-0010).
    Why this way: no solo con color. El texto se ve en escritorio; en móvil queda para el lector
    de pantalla (`compact`), y la leyenda de arriba explica el icono.
--}}
@props(['compact' => false])

<span data-caught-stamp {{ $attributes->class('inline-flex shrink-0 items-center gap-1.5') }}>
    <span aria-hidden="true" class="inline-flex size-7 -rotate-[8deg] items-center justify-center rounded-full border-2 border-gilt bg-cloth text-gilt-light">
        <svg class="size-[15px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="12" y="2" width="8" height="8" rx="1"/><path d="M14.5 2v8"/><path d="M11 15h2a2 2 0 1 0 0-4h-3c-.6 0-1.1.2-1.4.6L3 17"/><path d="m7 21 1.6-1.4c.3-.4.8-.6 1.4-.6h4c1.1 0 2.1-.4 2.8-1.2l4.6-4.4a2 2 0 0 0-2.75-2.91l-4.2 3.9"/><path d="m2 16 6 6"/></svg>
    </span>
    <span @class(['whitespace-nowrap font-mono text-xs font-semibold text-cardstock-ink', 'sr-only lg:not-sr-only' => $compact])>{{ __('Caught by you') }}</span>
</span>
