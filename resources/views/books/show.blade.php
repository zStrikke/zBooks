{{--
    Ficha del ejemplar (#108, #109). Diseño: docs/diseno/v0.3.0 (ficha del poseedor y pública)
    y v0.4.0 (ficha de un libro liberado). Pública: nunca dice quién lo registró ni quién lo
    tiene (ADR-0010). Su poseedor ve además la etiqueta y qué puede hacer con el libro.
    «Dónde está» es la última ubicación registrada (ADR-0018), solo si nadie lo tiene en su estantería.
--}}
@php
    use App\Http\Controllers\BookController;

    $obra = $book->work;
    $zbid = $book->code()->formatted();
    $recienRegistrado = $isHolder && session('status') === BookController::REGISTERED;
    $recienCorregido = $isHolder && session('status') === BookController::UPDATED;
    $recienLiberado = session('status') === BookController::RELEASED;
    $estado = $isHolder ? $book->status->label() : $book->status->publicLabel();
    $dt = 'font-display text-[0.8125rem] font-semibold text-tinta-suave';
    $sello = '-rotate-3 whitespace-nowrap rounded border-2 px-2 py-0.5 font-mono text-xs font-semibold '
        .($book->status === App\Enums\BookStatus::Released ? 'border-ruta text-ruta' : 'border-sello text-sello');
@endphp

<x-layouts::app :title="$obra->title">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        @if ($isHolder)
            <p class="mb-4 font-display text-[0.95rem] text-tinta-suave"><a href="{{ route('books.index') }}" class="text-sello underline">{{ __('My books') }}</a> <span aria-hidden="true">›</span> {{ $obra->title }}</p>
        @endif

        @if ($recienCorregido)
            <p role="status" class="mb-6 rounded-lg border border-ruta/30 bg-[#e6f2ef] px-4 py-3 font-display font-semibold text-ruta">✓ {{ __('Details corrected.') }}</p>
        @endif

        @if (session('status') === App\Http\Controllers\ClaimController::CLAIMED)
            <p role="status" class="mb-6 rounded-lg border border-ruta/30 bg-[#e6f2ef] px-4 py-3 font-display font-semibold text-ruta">
                ✓ {{ session('claimed_to_shelf') ? __('The catch is yours, and the book is on your shelf.') : __('The catch is yours. The book has already moved on, so it stays where it is.') }}
            </p>
        @endif

        @if ($recienLiberado)
            <p role="status" class="mb-6 rounded-lg border border-ruta/30 bg-[#e6f2ef] px-4 py-3 font-display font-semibold text-ruta">
                ✓ {{ __('Released! Its journey starts now: you will follow it in «Travelling», in My books.') }}
            </p>
        @endif

        @if ($recienRegistrado)
            <p role="status" class="mb-6 rounded-lg border border-ruta/30 bg-[#e6f2ef] px-4 py-3 font-display font-semibold text-ruta">
                {{ __('Registered! This is its ZBID: write it down or keep its label.') }}
            </p>
        @endif

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start lg:gap-12">
            {{-- Columna izquierda: tapa y etiqueta (poseedor) o ticket del ZBID buscado (resto) --}}
            <div class="flex flex-col gap-6 lg:w-80 lg:shrink-0">
                @unless ($isHolder)
                    <x-zbid-ticket :zbid="$zbid" :label="__('You searched for the ZBID')" :stub="__('copy')" />
                @endunless
                @if ($obra->cover_url)
                    {{-- Portada de Open Library (#111): se pide sin decirle desde qué página --}}
                    <img src="{{ $obra->cover_url }}" alt="{{ __('Cover of :title', ['title' => $obra->title]) }}" referrerpolicy="no-referrer" loading="lazy"
                         class="mx-auto hidden h-[290px] w-auto max-w-[220px] rounded-sm object-contain shadow-[0_14px_28px_-16px_rgba(23,32,43,.6)] lg:block">
                @else
                    <div aria-hidden="true" class="mx-auto hidden h-[290px] w-[200px] flex-col items-center justify-center rounded-l rounded-r-[10px] bg-tela px-6 text-center shadow-[inset_10px_0_0_#18302a,0_14px_28px_-16px_rgba(23,32,43,.6)] lg:flex">
                        <div class="w-full border-y border-filete py-3.5">
                            <div class="font-serif text-[1.375rem] font-semibold leading-tight text-[#f4ecd6]">{{ $obra->title }}</div>
                            <div class="mt-2 font-serif text-[0.8125rem] italic text-filete-claro">{{ $obra->author }}</div>
                        </div>
                    </div>
                @endif
                @if ($isHolder)
                    <section aria-labelledby="etiqueta" class="hidden flex-col gap-3.5 lg:flex">
                        <h2 id="etiqueta" class="text-lg font-extrabold">{{ __('Its label') }}</h2>
                        <x-etiqueta-mini :book="$book" />
                        <a href="{{ route('books.label', $zbid) }}" class="flex min-h-12 items-center justify-center gap-2 rounded-lg bg-sello px-5 font-display font-bold text-white hover:bg-sello-oscuro">
                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2M7 14h10v7H7z"/></svg>
                            {{ __('Print label (PDF)') }}
                        </a>
                    </section>
                @endif
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-7">
                <div>
                    <div class="flex flex-wrap items-center gap-3.5">
                        <h1 class="font-serif text-[1.75rem] font-semibold leading-tight lg:text-[2.625rem]">{{ $obra->title }}</h1>
                        <span class="{{ $sello }}">{{ $estado }}</span>
                    </div>
                    <p class="mt-1.5 text-lg italic text-tinta-suave lg:text-xl">{{ $obra->author }}</p>
                    <dl class="mt-5 flex flex-wrap gap-x-10 gap-y-3">
                        @if ($isHolder)
                            <div><dt class="{{ $dt }}">ZBID</dt><dd class="font-mono font-semibold tracking-wider">{{ $zbid }}</dd></div>
                        @endif
                        @if ($obra->languageName())
                            <div><dt class="{{ $dt }}">{{ __('Language') }}</dt><dd>{{ $obra->languageName() }}</dd></div>
                        @endif
                        @if ($book->condition)
                            <div><dt class="{{ $dt }}">{{ __('Condition') }}</dt><dd>{{ $book->condition->label() }}</dd></div>
                        @endif
                        @if ($obra->isbn)
                            <div><dt class="{{ $dt }}">ISBN</dt><dd class="font-mono text-[0.95rem]">{{ $obra->isbn }}</dd></div>
                        @endif
                        <div>
                            <dt class="{{ $dt }}">{{ $isHolder ? __('Registered') : __('On zBooks since') }}</dt>
                            <dd>{{ $isHolder ? $book->created_at?->translatedFormat('j M Y') : $book->created_at?->translatedFormat('F \d\e Y') }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($book->note)
                    <figure class="rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]">
                        <blockquote class="px-5 pb-1.5 pt-4 font-serif text-lg italic leading-normal lg:text-[1.1875rem]">«{{ $book->note }}»</blockquote>
                        <figcaption class="px-5 pb-4 font-display text-sm text-tinta-suave">{{ $isHolder ? __('Note from whoever registered it · anyone with the code can see it') : __('Note from whoever registered it') }}</figcaption>
                    </figure>
                @endif

                @if ($whereabouts)
                    @include('books.partials.donde-esta', ['entrada' => $whereabouts])
                @endif

                @if ($isHolder)
                    {{-- En móvil, la etiqueta va aquí, después de la nota --}}
                    <section aria-labelledby="etiqueta-movil" class="flex flex-col gap-3.5 lg:hidden">
                        <h2 id="etiqueta-movil" class="text-lg font-extrabold">{{ __('Its label') }}</h2>
                        <x-etiqueta-mini :book="$book" />
                        <a href="{{ route('books.label', $zbid) }}" class="flex min-h-[3.25rem] items-center justify-center gap-2 rounded-lg bg-sello px-5 font-display text-[1.0625rem] font-bold text-white hover:bg-sello-oscuro">{{ __('Print label (PDF)') }}</a>
                    </section>
                @endif

                <section aria-labelledby="diario" class="overflow-hidden rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]">
                    <div class="flex items-baseline justify-between gap-3 border-b-2 border-ficha-raya px-4 pb-2.5 pt-3.5 lg:px-5">
                        <h2 id="diario" class="text-lg font-extrabold lg:text-xl">{{ __('Copy journal') }}</h2>
                        <span class="font-mono text-xs text-cartulina-tinta">{{ $zbid }}</span>
                    </div>
                    <ol>
                        @foreach ($entries as $entrada)
                            <li class="flex flex-wrap items-center gap-x-4 gap-y-1 border-b border-[#e3dcc6] px-4 py-3 last:border-b-0 lg:px-5">
                                <span class="-rotate-2 whitespace-nowrap rounded border-2 border-sello px-2 py-0.5 font-mono text-xs font-semibold text-sello">{{ $entrada->moment()->label() }}</span>
                                <span class="order-last min-w-0 basis-full sm:order-none sm:basis-0 sm:flex-1">{{ $entrada->type->label() }}@if ($entrada->place_name) <span class="text-tinta-suave">· {{ $entrada->place_name }}</span>@endif
                                    @if ($entrada->type === App\Enums\JournalEntryType::Caught && $entrada->body)
                                        <em class="block text-tinta-suave">«{{ $entrada->body }}»</em>
                                    @endif
                                </span>
                                <span class="ml-auto text-tinta-suave sm:ml-0">{{ $entrada->authorFor(auth()->user()) }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                @if ($isHolder)
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('books.release', $zbid) }}" class="inline-flex min-h-12 items-center rounded-lg bg-sello px-5 font-display font-bold text-white hover:bg-sello-oscuro">{{ __('Release') }}</a>
                        <a href="{{ route('books.edit', $zbid) }}" class="inline-flex min-h-12 items-center rounded-lg border-2 border-tinta px-5 font-display font-bold hover:bg-white">{{ __('Correct its details') }}</a>
                        <p class="text-tinta-suave">{{ __('When you release it, its journey will start here.') }}</p>
                    </div>
                @else
                    <section aria-labelledby="encontrado" class="flex flex-col gap-3 rounded-[10px] border-2 border-dashed border-cartulina-borde bg-[#fbf6e8] p-5 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h2 id="encontrado" class="text-xl font-extrabold">{{ __('Have you got it in your hands?') }}</h2>
                            <p class="mt-1.5">{{ __('Tell where you found it so its journey goes on.') }}</p>
                        </div>
                        <a href="{{ route('books.catch', $zbid) }}" class="inline-flex min-h-[3.25rem] shrink-0 items-center justify-center rounded-lg bg-sello px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-sello-oscuro">{{ __('I have found it') }}</a>
                    </section>
                @endif

                <p class="flex items-start gap-2.5 text-[0.95rem] text-tinta-suave">
                    <svg class="mt-0.5 size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <span>{{ $isHolder ? __('The page is public for anyone with the code, but nobody sees who registered it or who has it.') : __('On zBooks nobody sees who registered, released or has a book.') }}</span>
                </p>
            </div>
        </div>
    </div>
</x-layouts::app>
