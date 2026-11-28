{{--
    Etiqueta para imprimir (#32, ADR-0016). Diseño: docs/diseno/v0.3.0 (hoja de etiquetas A4).
    Una hoja A4 por libro: la etiqueta grande, dos pegatinas para la contraportada, dos tiras para
    el lomo y cómo prepararlo. El PDF lo hace el navegador («Guardar como PDF»). En blanco y negro,
    para imprimirla en casa.
--}}
@php
    use App\Books\LabelQr;

    $obra = $book->work;
    $zbid = $book->code()->formatted();
    $url = LabelQr::url($book);
    $qr = LabelQr::svg($url);
    $urlVisible = preg_replace('#^https?://#', '', $url);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Label') }} {{ $zbid }} · {{ $obra->title }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 0; }
        .hoja { width: 210mm; min-height: 297mm; }
        .qr svg { display: block; width: 100%; height: auto; }
        @media print {
            html, body { background: #fff !important; }
            .no-imprimir { display: none !important; }
            .hoja { box-shadow: none !important; margin: 0 !important; }
        }
    </style>
</head>
<body class="bg-papel-hondo text-tinta">
    <div class="no-imprimir mx-auto flex max-w-[210mm] flex-wrap items-center justify-between gap-3 px-4 py-4">
        <a href="{{ route('books.show', $zbid) }}" class="font-display font-semibold text-sello underline">← {{ __('Back to its page') }}</a>
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm text-tinta-suave">{{ __('In the print window, choose «Save as PDF» to keep it.') }}</p>
            <button type="button" onclick="window.print()" class="min-h-12 rounded-lg bg-sello px-5 font-display font-bold text-white hover:bg-sello-oscuro">{{ __('Print or save as PDF') }}</button>
        </div>
    </div>

    <main class="hoja mx-auto mb-10 flex flex-col gap-7 bg-white p-[12mm] shadow-[0_12px_40px_-20px_rgba(23,32,43,.5)]">
        <div class="flex items-baseline justify-between gap-4 border-b border-tinta pb-2.5">
            <span class="font-display text-lg font-extrabold">{{ $obra->title }} · {{ $obra->author }}</span>
            <span class="font-mono text-sm font-semibold">{{ $zbid }}</span>
        </div>

        <div class="flex items-start gap-8">
            {{-- Etiqueta grande: por dentro de la cubierta --}}
            <section aria-label="{{ __('Label to stick inside the cover') }}" class="relative flex h-[148mm] w-[100mm] shrink-0 flex-col gap-4 rounded-[10px] border-2 border-tinta px-[8mm] pb-6 pt-10">
                <span class="absolute left-1/2 top-3.5 -ml-2 size-4 rounded-full border-2 border-tinta" aria-hidden="true"></span>
                <div class="flex items-center gap-2 font-display text-[1.375rem] font-extrabold">
                    <svg class="size-[26px]" viewBox="0 0 32 32" aria-hidden="true"><rect x="4" y="5" width="10" height="22" rx="2" fill="currentColor"/><rect x="16" y="5" width="12" height="22" rx="2" fill="none" stroke="currentColor" stroke-width="2"/></svg>zBooks
                </div>
                <p class="font-display text-[2rem] font-extrabold leading-[1.05]">{{ __('This book is travelling') }}</p>
                <p class="font-serif text-lg leading-snug">{{ __('Read me and leave me where another reader can find me.') }}</p>
                <div class="flex items-baseline justify-between border-y-2 border-dashed border-tinta py-3">
                    <span class="font-mono text-sm">ZBID</span>
                    <span class="font-mono text-[2.25rem] font-semibold tracking-wider">{{ $zbid }}</span>
                </div>
                <div class="flex items-center gap-4">
                    <div class="qr w-32 shrink-0" role="img" aria-label="{{ __('QR code of :zbid', ['zbid' => $zbid]) }}">{!! $qr !!}</div>
                    <p class="font-serif text-[0.9375rem] leading-snug">{{ __('Scan the code or go to') }} <span class="break-all font-mono text-sm">{{ $urlVisible }}</span> {{ __('and tell where you found me. No need to sign up.') }}</p>
                </div>
                @if ($book->note)
                    <p class="mt-auto font-serif text-[0.9375rem] italic leading-snug">«{{ $book->note }}»</p>
                @endif
            </section>

            <div class="flex min-w-0 flex-1 flex-col gap-5">
                <div class="flex flex-col gap-2.5">
                    <span class="font-mono text-[0.6875rem] text-tinta-suave">{{ __('Stickers for the back cover') }}</span>
                    <div class="flex gap-3">
                        @foreach ([1, 2] as $_)
                            <div class="flex flex-1 flex-col items-center gap-2 rounded-lg border-2 border-tinta p-3">
                                <div class="qr w-[84px]" aria-hidden="true">{!! $qr !!}</div>
                                <span class="font-display text-[0.8125rem] font-extrabold">{{ __('A zBooks book') }}</span>
                                <span class="font-mono text-[0.9375rem] font-semibold tracking-wide">{{ $zbid }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex flex-col gap-2.5">
                    <span class="font-mono text-[0.6875rem] text-tinta-suave">{{ __('Strips for the spine') }}</span>
                    @foreach ([1, 2] as $_)
                        <div class="flex items-center justify-between gap-2.5 rounded-md border-2 border-tinta px-3.5 py-2.5">
                            <span class="font-display text-[0.9375rem] font-extrabold">zBooks</span>
                            <span class="font-mono text-xl font-semibold tracking-wider">{{ $zbid }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <section aria-labelledby="como" class="flex flex-col gap-3 border-t-2 border-dashed border-tinta pt-5">
            <h2 id="como" class="text-xl font-extrabold">{{ __('How to prepare it') }}</h2>
            <ol class="list-decimal space-y-1 pl-6 font-serif">
                <li>{{ __('Cut along the edge of each piece.') }}</li>
                <li>{{ __('Stick the big label inside the cover: that way the rain will not peel it off.') }}</li>
                <li>{{ __('Put a sticker on the back cover or a strip on the spine, so anyone can see from outside that it is a zBooks book.') }}</li>
                <li>{{ __('Release it and mark it as released on its page.') }}</li>
            </ol>
        </section>
    </main>
</body>
</html>
