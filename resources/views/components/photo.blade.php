{{--
    Foto de una reseña (#226) o del diario (#217): la miniatura abre la foto ampliada en un
    <dialog> (hasta 960 px de ancho y el 85 % del alto). Arriba, el título es el enlace para
    verla en una pestaña nueva; se cierra con la ✕, con Esc (el propio <dialog>) o tocando fuera.
    Diseño: docs/diseno/v0.6.0 (foto ampliada).
--}}
@props(['url', 'title', 'alt', 'caption' => null])

<div x-data class="w-fit">
    <button type="button" @click="$refs.dialog.showModal()" aria-label="{{ __('See the photo enlarged: :title', ['title' => $title]) }}"
            class="block rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stamp">
        <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" class="h-[90px] w-[120px] rounded object-cover">
    </button>
    <dialog x-ref="dialog" @click.self="$el.close()" aria-label="{{ $title }}" data-photo-dialog
            class="m-auto w-[min(960px,calc(100%-24px))] max-w-none rounded-lg bg-catalog p-0 shadow-2xl backdrop:bg-ink/80">
        <div class="flex flex-col gap-2.5 px-3 pb-3.5 pt-2.5">
            <div class="flex items-center gap-3">
                <a href="{{ $url }}" target="_blank" rel="noopener"
                   class="inline-flex min-h-11 min-w-0 flex-1 items-center gap-1.5 font-display font-bold text-stamp underline underline-offset-[3px] hover:text-stamp-dark">
                    {{ $title }}
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
                    <span class="sr-only">({{ __('opens in a new tab') }})</span>
                </a>
                <button type="button" @click="$refs.dialog.close()" aria-label="{{ __('Close the photo') }}"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-[#efe9d8] hover:bg-[#e3dcc6]">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" class="max-h-[85vh] w-full rounded object-contain">
            @if ($caption)
                <p class="italic text-ink-soft">«{{ $caption }}»</p>
            @endif
        </div>
    </dialog>
</div>
