{{--
    Ficha del ejemplar (#108), de momento solo para su poseedor. Diseño: docs/diseno/v0.3.0.
    El diario completo, la vista pública y la etiqueta llegan con la #109 y la #32.
--}}
@php
    use App\Http\Controllers\BookController;

    $obra = $book->work;
    $recienRegistrado = session('status') === BookController::REGISTERED;
@endphp

<x-layouts::app :title="$obra->title">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        @if ($recienRegistrado)
            <p role="status" class="mb-6 rounded-lg border border-ruta/30 bg-[#e6f2ef] px-4 py-3 font-display font-semibold text-ruta">
                {{ __('Registered! This is its ZBID: write it down or keep its label.') }}
            </p>
        @endif

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start lg:gap-12">
            <div class="flex flex-col gap-6 lg:w-80 lg:shrink-0">
                <div aria-hidden="true" class="mx-auto hidden h-[290px] w-[200px] flex-col items-center justify-center rounded-l rounded-r-[10px] bg-tela px-6 text-center shadow-[inset_10px_0_0_#18302a,0_14px_28px_-16px_rgba(23,32,43,.6)] lg:flex">
                    <div class="w-full border-y border-filete py-3.5">
                        <div class="font-serif text-[1.375rem] font-semibold leading-tight text-[#f4ecd6]">{{ $obra->title }}</div>
                        <div class="mt-2 font-serif text-[0.8125rem] italic text-filete-claro">{{ $obra->author }}</div>
                    </div>
                </div>
                <x-zbid-ticket :zbid="$book->code()->formatted()" :stub="__('copy')" />
                <p class="text-[0.95rem] text-tinta-suave">{{ __('Very soon you will be able to download its label from here.') }}</p>
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-7">
                <div>
                    <div class="flex flex-wrap items-center gap-3.5">
                        <h1 class="font-serif text-[1.75rem] font-semibold leading-tight lg:text-[2.625rem]">{{ $obra->title }}</h1>
                        <span class="-rotate-3 whitespace-nowrap rounded border-2 border-sello px-2 py-0.5 font-mono text-xs font-semibold text-sello">{{ $book->status->label() }}</span>
                    </div>
                    <p class="mt-1.5 text-lg italic text-tinta-suave lg:text-xl">{{ $obra->author }}</p>
                    <dl class="mt-5 flex flex-wrap gap-x-10 gap-y-3">
                        <div><dt class="font-display text-[0.8125rem] font-semibold text-tinta-suave">ZBID</dt><dd class="font-mono font-semibold tracking-wider">{{ $book->code()->formatted() }}</dd></div>
                        @if ($obra->languageName())
                            <div><dt class="font-display text-[0.8125rem] font-semibold text-tinta-suave">{{ __('Language') }}</dt><dd>{{ $obra->languageName() }}</dd></div>
                        @endif
                        @if ($book->condition)
                            <div><dt class="font-display text-[0.8125rem] font-semibold text-tinta-suave">{{ __('Condition') }}</dt><dd>{{ $book->condition->label() }}</dd></div>
                        @endif
                        @if ($obra->isbn)
                            <div><dt class="font-display text-[0.8125rem] font-semibold text-tinta-suave">ISBN</dt><dd class="font-mono text-[0.95rem]">{{ $obra->isbn }}</dd></div>
                        @endif
                        <div><dt class="font-display text-[0.8125rem] font-semibold text-tinta-suave">{{ __('Registered') }}</dt><dd>{{ $book->created_at?->translatedFormat('j M Y') }}</dd></div>
                    </dl>
                </div>

                @if ($book->note)
                    <figure class="rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]">
                        <blockquote class="px-5 pb-1.5 pt-4 font-serif text-lg italic leading-normal lg:text-[1.1875rem]">«{{ $book->note }}»</blockquote>
                        <figcaption class="px-5 pb-4 font-display text-sm text-tinta-suave">{{ __('Note from whoever registered it · anyone with the code can see it') }}</figcaption>
                    </figure>
                @endif

                <p class="flex items-start gap-2.5 text-[0.95rem] text-tinta-suave">
                    <svg class="mt-0.5 size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <span>{{ __('Nobody sees who registered it or who has it.') }}</span>
                </p>
            </div>
        </div>
    </div>
</x-layouts::app>
