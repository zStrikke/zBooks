{{--
    Ficha de socio para imprimir (#293, ADR-0016). Diseño: docs/diseno/v0.7.x (hoja A4 apaisada).
    Las dos caras juntas a tamaño tarjeta (85,6 × 54 mm), para recortar y doblar por la línea
    dorada: al doblar, el reverso queda bien orientado detrás del anverso, sin imprimir a doble
    cara. El PDF lo hace el navegador («Guardar como PDF»). En color: la ficha es la tela y el dorado.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Member file') }} · {{ $user->username }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4 landscape; margin: 0; }
        .hoja { width: 297mm; min-height: 210mm; }
        .cara { width: 85.6mm; height: 54mm; overflow: hidden; }
        /* Why this way: la ficha está hecha para 400 px (la vista previa de Mi cuenta); a 85,6 mm
           (323,5 px) su cabecera no cabe. Se pinta a 400 × 252 px y se reduce a tarjeta. El factor
           va como número (323,5 / 400): dividir medidas en calc() no lo entienden todos los navegadores */
        .cara > .escala { width: 400px; height: 252px; transform: scale(0.8088); transform-origin: top left; }
        /* Why this way: los navegadores no imprimen fondos por defecto; sin esto, la tela verde saldría en blanco */
        .hoja, .hoja * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        @media print {
            html, body { background: #fff !important; }
            .no-imprimir { display: none !important; }
            .hoja { box-shadow: none !important; margin: 0 !important; }
        }
    </style>
</head>
<body class="bg-paper-deep text-ink">
    <div class="no-imprimir mx-auto flex max-w-[297mm] flex-wrap items-center justify-between gap-3 px-4 py-4">
        @if ($fromAccount)
            <a href="{{ route('account') }}" class="font-display font-semibold text-stamp underline">← {{ __('Back to My account') }}</a>
        @else
            <a href="{{ route('profile.show', $user->username) }}" class="font-display font-semibold text-stamp underline">← {{ __('Back to your profile') }}</a>
        @endif
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm text-ink-soft">{{ __('In the print window, choose «Save as PDF» to keep it.') }}</p>
            <button type="button" onclick="window.print()" class="min-h-12 rounded-lg bg-stamp px-5 font-display font-bold text-white hover:bg-stamp-dark">{{ __('Print or save as PDF') }}</button>
        </div>
    </div>

    <main class="hoja mx-auto mb-10 flex flex-col gap-[9mm] bg-white px-[19mm] py-[11mm] shadow-[0_12px_40px_-20px_rgba(23,32,43,.5)]">
        <div class="flex items-baseline justify-between gap-4 border-b border-ink pb-2.5">
            <span class="flex items-center gap-2 font-display text-lg font-extrabold">
                <svg class="size-[22px]" viewBox="0 0 32 32" aria-hidden="true"><rect x="4" y="5" width="10" height="22" rx="2" fill="#4c3ba0"/><rect x="16" y="5" width="12" height="22" rx="2" fill="#1f3a33"/><path d="M19 11h6M19 15h6" stroke="#c9a64a" stroke-width="2"/></svg>
                {{ __('Member file') }} · {{ $user->username }}
            </span>
            <span class="font-mono text-sm font-semibold">{{ __('No. :number', ['number' => $user->memberNumber()]) }}</span>
        </div>

        {{-- Las dos caras, pegadas por la línea de doblez; las marcas de las esquinas, para recortar --}}
        <div class="flex flex-col items-center gap-3">
            <div class="relative flex p-[5mm]">
                <span aria-hidden="true" class="absolute left-0 top-[5mm] h-px w-[3.5mm] bg-ink"></span>
                <span aria-hidden="true" class="absolute left-[5mm] top-0 h-[3.5mm] w-px bg-ink"></span>
                <span aria-hidden="true" class="absolute right-0 top-[5mm] h-px w-[3.5mm] bg-ink"></span>
                <span aria-hidden="true" class="absolute right-[5mm] top-0 h-[3.5mm] w-px bg-ink"></span>
                <span aria-hidden="true" class="absolute bottom-[5mm] left-0 h-px w-[3.5mm] bg-ink"></span>
                <span aria-hidden="true" class="absolute bottom-0 left-[5mm] h-[3.5mm] w-px bg-ink"></span>
                <span aria-hidden="true" class="absolute bottom-[5mm] right-0 h-px w-[3.5mm] bg-ink"></span>
                <span aria-hidden="true" class="absolute bottom-0 right-[5mm] h-[3.5mm] w-px bg-ink"></span>
                <section aria-label="{{ __('Member file, front') }}" class="cara">
                    <div class="escala"><x-member-card :user="$user" class="[&>div]:rounded-none [&>div]:shadow-none" /></div>
                </section>
                <span aria-hidden="true" class="absolute left-1/2 top-[5mm] bottom-[5mm] z-10 border-l border-dashed border-gilt"></span>
                <section aria-label="{{ __('Member file, back: badge register') }}" class="cara">
                    <div class="escala [&>div>div]:rounded-none [&>div>div]:shadow-none">
                        @include('profile.partials.card-back', ['printing' => true])
                    </div>
                </section>
            </div>
            <p class="flex w-[171.2mm] justify-between font-mono text-[11px] text-ink-soft">
                <span>{{ __('Front face') }}</span><span>{{ __('✂ cut around the outside · fold along the dotted line') }}</span><span>{{ __('Back face') }}</span>
            </p>
        </div>

        <section aria-labelledby="como" class="grid grid-cols-2 gap-x-12 gap-y-2 border-t-2 border-dashed border-ink pt-5">
            <h2 id="como" class="col-span-2 font-display text-xl font-extrabold">{{ __('How to print it') }}</h2>
            <ol class="flex list-decimal flex-col gap-1.5 pl-5 font-serif text-[15px] leading-normal">
                <li>{!! __('Print it in <strong>landscape</strong>, at <strong>actual size (100 %)</strong>, without «Fit to page».') !!}</li>
                <li>{!! __('Turn on <strong>background graphics</strong> so the colour comes out.') !!}</li>
                <li>{{ __('Better on card or thick paper (200–300 g).') }}</li>
            </ol>
            <ol start="4" class="flex list-decimal flex-col gap-1.5 pl-5 font-serif text-[15px] leading-normal">
                <li>{{ __('Cut out the rectangle with both faces along the corner marks.') }}</li>
                <li>{{ __('Fold along the golden dotted line, with the green outside. If you like, glue or laminate it.') }}</li>
                <li>{{ __('Check the scale: each face measures 85.6 × 54 mm, like a card.') }}</li>
            </ol>
        </section>
    </main>
</body>
</html>
