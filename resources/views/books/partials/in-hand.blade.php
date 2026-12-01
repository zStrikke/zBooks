{{--
    Ficha pública (#230): en lugar de «Lo he encontrado», explica que para capturarlo hace
    falta el código de la etiqueta (ADR-0015) y lleva al buscador de ZBID. En escritorio va
    en la columna de la tapa y en móvil al final ($class), como en docs/diseno/v0.6.0.
--}}
<section aria-labelledby="{{ $headingId }}" class="{{ $class }} flex-col gap-3 rounded-[10px] border-2 border-dashed border-cardstock-border bg-[#fbf6e8] p-5">
    <h2 id="{{ $headingId }}" class="text-xl font-extrabold">{{ __('Have you got it in your hands?') }}</h2>
    <p>{{ __('To catch it you need the code on its label: that is how we know you have it. Scan the QR or type it.') }}</p>
    <a href="{{ route('zbid.search') }}" class="inline-flex min-h-12 items-center justify-center self-stretch rounded-lg border-2 border-stamp bg-white px-5 font-display font-bold text-stamp hover:bg-[#f3f0fb] lg:self-start">{{ __('Type the ZBID') }}</a>
    <p class="flex items-start gap-2.5 text-sm text-ink-soft">
        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
        <span>{{ __('This page is public and does not show the book\'s code.') }}</span>
    </p>
</section>
