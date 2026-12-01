{{--
    Vista previa de la etiqueta grande (#109, #32, diseño v0.3.0): lo mismo que se
    imprimirá, en pequeño, con su QR de verdad.
--}}
@props(['book'])

<div {{ $attributes->class(['relative mx-auto flex w-full max-w-[300px] -rotate-[1.5deg] flex-col gap-2 rounded-lg border-2 border-ink bg-white px-[18px] pb-3.5 pt-[26px] text-ink shadow-[0_12px_24px_-14px_rgba(23,32,43,.55)]']) }}
     role="img" aria-label="{{ __('Preview of the label with the ZBID :zbid', ['zbid' => $book->code()->formatted()]) }}">
    <span class="absolute left-1/2 top-[9px] -ml-1.5 size-3 rounded-full border-2 border-ink" aria-hidden="true"></span>
    <div aria-hidden="true" class="flex items-center gap-1.5 font-display text-sm font-extrabold">
        <svg class="size-4" viewBox="0 0 32 32"><rect x="4" y="5" width="10" height="22" rx="2" fill="currentColor"/><rect x="16" y="5" width="12" height="22" rx="2" fill="none" stroke="currentColor" stroke-width="2"/></svg>zBooks
    </div>
    <div aria-hidden="true" class="font-display text-[1.1875rem] font-extrabold leading-tight">{{ __('This book is travelling') }}</div>
    <div aria-hidden="true" class="font-serif text-xs leading-snug">{{ __('Read me and leave me where another reader can find me.') }}</div>
    <div aria-hidden="true" class="flex items-baseline justify-between border-y-2 border-dashed border-ink py-1.5">
        <span class="font-mono text-[0.625rem]">ZBID</span>
        <span class="font-mono text-[1.3125rem] font-semibold tracking-wider">{{ $book->code()->formatted() }}</span>
    </div>
    <div aria-hidden="true" class="flex items-center gap-2.5">
        <span class="w-[70px] shrink-0 [&_svg]:block [&_svg]:h-auto [&_svg]:w-full" data-qr>{!! \App\Books\LabelQr::svg(\App\Books\LabelQr::url($book)) !!}</span>
        <span class="font-serif text-[0.65625rem] leading-snug">{{ __('Scan the code or enter it on zBooks and tell where you found me.') }}</span>
    </div>
    {{-- Una nota oculta por reportes (#223) no se imprime --}}
    @if ($book->note && ! $book->isHidden())
        <div aria-hidden="true" class="font-serif text-[0.6875rem] italic leading-snug">«{{ $book->note }}»</div>
    @endif
</div>
