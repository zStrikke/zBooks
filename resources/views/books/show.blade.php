{{--
    Ficha del ejemplar (#108, #109). Diseño: docs/diseno/v0.3.0 (ficha del poseedor y pública)
    y v0.4.0 (ficha de un libro liberado). Pública: nunca dice quién lo registró ni quién lo
    tiene (ADR-0010). Su poseedor ve además la etiqueta y qué puede hacer con el libro.
    «Dónde está» es la última ubicación registrada (ADR-0018), solo si nadie lo tiene en su estantería.
    Dos pestañas (#171): la ficha y su viaje ($tab), cada una en su URL. Reseñas (#221): docs/diseno/v0.6.0.
    Dos entradas (#230, ADR-0022): por ZBID ($actionable), con el código y las acciones; o la pública,
    por su identificador público, sin el ZBID en ninguna parte y sin acciones (docs/diseno/v0.6.0).
--}}
@php
    $work = $book->work;
    // En la pública, ni rastro del ZBID: ni en el HTML ni en los enlaces
    $zbid = $actionable ? $book->code()->formatted() : null;
    $detailsUrl = $actionable ? route('books.show', $zbid) : route('books.public.show', $book->public_id);
    $journeyUrl = $actionable ? route('books.journey', $zbid) : route('books.public.journey', $book->public_id);
    // Lo que el visitante ya ha reportado de esta ficha (#223), en una sola consulta
    $reported = App\Models\Report::keysReportedBy(auth()->user(), $book, ...$entries->filter(fn ($e) => $e->body || $e->photo)->all(), ...$reviews->all());
    $retired = $book->status === App\Enums\BookStatus::Archived;
    // El diario sigue tras una marca final («Retirado», «Perdido») si alguien lo captura (#224, #225)
    $previousType = null;
    $catches = $entries->where('type', App\Enums\JournalEntryType::Caught)->count();
    $status = $isHolder ? $book->status->label() : $book->status->publicLabel();
    $dt = 'font-display text-[0.8125rem] font-semibold text-ink-soft';
    $stampClasses = '-rotate-3 whitespace-nowrap rounded border-2 px-2 py-0.5 font-mono text-xs font-semibold '
        .($book->status === App\Enums\BookStatus::Released ? 'border-route text-route' : 'border-stamp text-stamp');
@endphp

<x-layouts::app :title="$work->title">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        @if ($isHolder)
            <p class="mb-4 font-display text-[0.95rem] text-ink-soft"><a href="{{ route('books.index') }}" class="text-stamp underline">{{ __('My books') }}</a> <span aria-hidden="true">›</span> {{ $work->title }}</p>
        @endif

        {{-- Avisos tras registrar, corregir, liberar, retirar o reclamar (#276) --}}
        <x-notice at="book" class="mb-6 rounded-lg border border-route/30 bg-[#e6f2ef] px-4 py-3 font-display font-semibold text-route" />

        <div class="flex flex-col gap-8 lg:flex-row lg:items-start lg:gap-12">
            {{-- Columna izquierda: tapa y etiqueta (poseedor), ticket del ZBID buscado (resto) o, en la pública, «¿Lo tienes en la mano?» --}}
            <div class="flex flex-col gap-6 lg:w-80 lg:shrink-0">
                @if ($actionable && ! $isHolder)
                    <x-zbid-ticket :zbid="$zbid" :label="__('You searched for the ZBID')" :stub="__('copy')" />
                @endif
                @if ($work->cover_url)
                    {{-- Portada de Open Library (#111): se pide sin decirle desde qué página --}}
                    <img src="{{ $work->cover_url }}" alt="{{ __('Cover of :title', ['title' => $work->title]) }}" referrerpolicy="no-referrer" loading="lazy"
                         class="mx-auto hidden h-[290px] w-auto max-w-[220px] rounded-sm object-contain shadow-[0_14px_28px_-16px_rgba(23,32,43,.6)] lg:block">
                @else
                    <div aria-hidden="true" class="mx-auto hidden h-[290px] w-[200px] flex-col items-center justify-center rounded-l rounded-r-[10px] bg-cloth px-6 text-center shadow-[inset_10px_0_0_#18302a,0_14px_28px_-16px_rgba(23,32,43,.6)] lg:flex">
                        <div class="w-full border-y border-gilt py-3.5">
                            <div class="font-serif text-[1.375rem] font-semibold leading-tight text-[#f4ecd6]">{{ $work->title }}</div>
                            <div class="mt-2 font-serif text-[0.8125rem] italic text-gilt-light">{{ $work->author }}</div>
                        </div>
                    </div>
                @endif
                @unless ($actionable)
                    @include('books.partials.in-hand', ['headingId' => 'in-hand-desktop', 'class' => 'hidden lg:flex'])
                @endunless
                @if ($isHolder)
                    <section aria-labelledby="label-desktop" class="hidden flex-col gap-3.5 lg:flex">
                        <h2 id="label-desktop" class="text-lg font-extrabold">{{ __('Its label') }}</h2>
                        <x-mini-label :book="$book" />
                        <a href="{{ route('books.label', $zbid) }}" class="flex min-h-12 items-center justify-center gap-2 rounded-lg bg-stamp px-5 font-display font-bold text-white hover:bg-stamp-dark">
                            <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2M7 14h10v7H7z"/></svg>
                            {{ __('Print label (PDF)') }}
                        </a>
                    </section>
                @endif
            </div>

            <div class="flex min-w-0 flex-1 flex-col gap-7">
                <div>
                    <div class="flex flex-wrap items-center gap-3.5">
                        <h1 class="font-serif text-[1.75rem] font-semibold leading-tight lg:text-[2.625rem]">{{ $work->title }}</h1>
                        <span class="{{ $stampClasses }}">{{ $status }}</span>
                    </div>
                    <p class="mt-1.5 text-lg italic text-ink-soft lg:text-xl">{{ $work->author }}</p>
                    {{-- Su repercusión (#270): a cuántos lectores ha llegado y cuánto ha viajado, sin decir quién --}}
                    @if ($readers > 0 || $journey->km > 0)
                        <p class="mt-3 flex flex-wrap items-center gap-x-3.5 gap-y-1.5 font-display text-[0.95rem] font-bold lg:text-[1.0625rem]">
                            @if ($readers > 0)
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="size-5 text-stamp" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1.5a4.5 4.5 0 0 1 4.5-4.5h4a4.5 4.5 0 0 1 4.5 4.5V20"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M21.5 20v-1.5a4.5 4.5 0 0 0-3-4.2"/></svg>
                                    {{ trans_choice('It has reached :count reader|It has reached :count readers', $readers) }}
                                </span>
                            @endif
                            @if ($readers > 0 && $journey->km > 0)
                                <span class="text-line-strong" aria-hidden="true">·</span>
                            @endif
                            @if ($journey->km > 0)
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="size-5 text-route" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="5" r="2.5"/><path d="M8.5 19H16a3.5 3.5 0 0 0 0-7H8a3.5 3.5 0 0 1 0-7h7.5"/></svg>
                                    {{ $journey->totalLabel() }}
                                </span>
                            @endif
                        </p>
                    @endif
                    <dl class="mt-5 flex flex-wrap gap-x-10 gap-y-3">
                        @if ($isHolder)
                            <div><dt class="{{ $dt }}">ZBID</dt><dd class="font-mono font-semibold tracking-wider">{{ $zbid }}</dd></div>
                        @endif
                        @if ($work->languageName())
                            <div><dt class="{{ $dt }}">{{ __('Language') }}</dt><dd>{{ $work->languageName() }}</dd></div>
                        @endif
                        @if ($book->condition)
                            <div><dt class="{{ $dt }}">{{ __('Condition') }}</dt><dd>{{ $book->condition->label() }}</dd></div>
                        @endif
                        @if ($work->isbn)
                            <div><dt class="{{ $dt }}">ISBN</dt><dd class="font-mono text-[0.95rem]">{{ $work->isbn }}</dd></div>
                        @endif
                        @if ($catches > 0)
                            <div><dt class="{{ $dt }}">{{ __('Catches') }}</dt><dd>{{ $catches }}</dd></div>
                        @endif
                        <div>
                            <dt class="{{ $dt }}">{{ $isHolder ? __('Registered') : __('On zBooks since') }}</dt>
                            <dd>{{ $isHolder ? $book->created_at?->translatedFormat('j M Y') : $book->created_at?->translatedFormat('F \d\e Y') }}</dd>
                        </div>
                    </dl>
                    @include('moderation.report-details')
                </div>

                @include('books.partials.tabs')

                @if ($tab === 'journey')
                    @include('books.partials.journey')
                @else
                @if ($book->note)
                    {{-- Lo que se reporta de un ejemplar es su nota: isHidden() habla de ella (#223) --}}
                    <figure id="note-{{ $book->id }}" class="scroll-mt-6 rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]">
                        @if ($book->isHidden())
                            <div class="flex flex-col gap-2 p-4">
                                @include('moderation.hidden', ['message' => $book->hiddenByModerator() ? __('Note hidden by a moderator') : __('Note hidden because several people reported it')])
                                @include('moderation.flash', ['content' => $book])
                            </div>
                        @else
                            <blockquote class="px-5 pb-1.5 pt-4 font-serif text-lg italic leading-normal lg:text-[1.1875rem]">«{{ $book->note }}»</blockquote>
                            <figcaption class="px-5 pb-3 font-display text-sm text-ink-soft">{{ $isHolder ? __('Note from whoever registered it · it is public') : __('Note from whoever registered it') }}</figcaption>
                            <div class="px-5 pb-3">@include('moderation.report', ['content' => $book, 'title' => __('Report this note')])</div>
                        @endif
                    </figure>
                @endif

                @if ($whereabouts)
                    @include('books.partials.whereabouts', ['entry' => $whereabouts, 'journey' => $journey, 'journeyUrl' => $journeyUrl])
                @endif

                @if ($isHolder)
                    {{-- En móvil, la etiqueta va aquí, después de la nota --}}
                    <section aria-labelledby="label-mobile" class="flex flex-col gap-3.5 lg:hidden">
                        <h2 id="label-mobile" class="text-lg font-extrabold">{{ __('Its label') }}</h2>
                        <x-mini-label :book="$book" />
                        <a href="{{ route('books.label', $zbid) }}" class="flex min-h-[3.25rem] items-center justify-center gap-2 rounded-lg bg-stamp px-5 font-display text-[1.0625rem] font-bold text-white hover:bg-stamp-dark">{{ __('Print label (PDF)') }}</a>
                    </section>
                @endif

                @include('books.partials.reviews')

                <section aria-labelledby="journal" class="overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]">
                    <div class="flex items-baseline justify-between gap-3 border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 lg:px-5">
                        <h2 id="journal" class="text-lg font-extrabold lg:text-xl">{{ __('Copy journal') }}</h2>
                        @if ($zbid)
                            <span class="font-mono text-xs text-cardstock-ink">{{ $zbid }}</span>
                        @endif
                    </div>
                    <ol>
                        @foreach ($entries as $journalEntry)
                            @php
                                $isFinalMark = $journalEntry->type->isFinalMark();
                                $backAgain = $journalEntry->type === App\Enums\JournalEntryType::Caught && $previousType?->isFinalMark();
                                $previousType = $journalEntry->type;
                            @endphp
                            <li id="entry-{{ $journalEntry->id }}" class="flex scroll-mt-6 flex-wrap items-center gap-x-4 gap-y-1 border-b border-[#e3dcc6] px-4 py-3 last:border-b-0 lg:px-5">
                                <span class="-rotate-2 whitespace-nowrap rounded border-2 border-stamp px-2 py-0.5 font-mono text-xs font-semibold text-stamp">{{ $journalEntry->moment()->label() }}</span>
                                @if ($isFinalMark)
                                    <span class="order-last min-w-0 basis-full sm:order-none sm:basis-0 sm:flex-1">
                                        @include('books.partials.final-mark', ['entry' => $journalEntry])
                                    </span>
                                @else
                                <div class="order-last min-w-0 basis-full sm:order-none sm:basis-0 sm:flex-1">{{ $journalEntry->type->label() }}@if ($journalEntry->place_name) <span class="text-ink-soft">· {{ $journalEntry->place_name }}</span>@endif
                                    @if ($backAgain)
                                        <span class="block text-[0.9375rem] text-route">{{ __('It has turned up again: the journey goes on.') }}</span>
                                    @endif
                                    {{-- El comentario de la entrada (al capturar, o la pista al liberar) y su foto (#217), que se pueden reportar (#223) --}}
                                    @if (($journalEntry->body || $journalEntry->photo) && $journalEntry->isHidden())
                                        <em class="mt-1 flex items-center gap-2 text-sm text-ink-soft">
                                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A9.8 9.8 0 0 1 12 5c5 0 9 4.5 10 7a13 13 0 0 1-3.2 4.3M6.1 6.1A13 13 0 0 0 2 12c1 2.5 5 7 10 7a9.6 9.6 0 0 0 4.2-.9"/></svg>
                                            @if ($journalEntry->body)
                                                {{ $journalEntry->hiddenByModerator() ? __('Comment hidden by a moderator') : __('Comment hidden because several people reported it') }}
                                            @else
                                                {{ $journalEntry->hiddenByModerator() ? __('Photo hidden by a moderator') : __('Photo hidden because several people reported it') }}
                                            @endif
                                        </em>
                                        @include('moderation.flash', ['content' => $journalEntry])
                                    @elseif ($journalEntry->body || $journalEntry->photo)
                                        @if ($journalEntry->body)
                                            <em class="block text-ink-soft">«{{ $journalEntry->body }}»</em>
                                        @endif
                                        @if ($journalEntry->showsPhoto())
                                            <div class="mt-2"><x-photo :url="route('entries.photo', $journalEntry)" :title="$journalEntry->photoTitle()" :alt="$journalEntry->photoTitle()" :caption="$journalEntry->body" /></div>
                                        @endif
                                        <span class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                                            @if ($journalEntry->isLikeable())
                                                {{-- 👍 en los comentarios (#271): solo el número, nunca quién --}}
                                                <livewire:like-button :content="$journalEntry" :count="(int) $journalEntry->likes_count" :liked="(bool) $journalEntry->liked" :key="'like-entry-'.$journalEntry->id" />
                                            @endif
                                            @include('moderation.report', ['content' => $journalEntry, 'title' => $journalEntry->body ? __('Report this comment') : __('Report this photo')])
                                        </span>
                                    @endif
                                </div>
                                <span class="ml-auto text-ink-soft sm:ml-0">{{ $journalEntry->authorFor(auth()->user()) }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </section>
                @if ($entries->contains(fn ($entry) => $entry->isLikeable()) || $reviews->contains(fn ($review) => $review->isLikeable()))
                <p class="-mt-4 flex items-center gap-2 text-[0.9375rem] text-ink-soft">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    {{ __('Only the number of people who marked it is shown, never who.') }}
                </p>
                @endif
                @endif

                @if ($isHolder)
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('books.release', $zbid) }}" class="inline-flex min-h-12 items-center rounded-lg bg-stamp px-5 font-display font-bold text-white hover:bg-stamp-dark">{{ __('Release') }}</a>
                        <a href="{{ route('books.edit', $zbid) }}" class="inline-flex min-h-12 items-center rounded-lg border-2 border-ink px-5 font-display font-bold hover:bg-white">{{ auth()->user()?->can('correct', $book) ? __('Correct its details') : __('Change its condition') }}</a>
                        <p class="text-ink-soft">{{ $retired ? __('You can release it again whenever you like.') : __('When you release it, its journey will start here.') }}</p>
                    </div>
                    @can('retire', $book)
                        <section aria-labelledby="retire" class="flex flex-col gap-2.5 rounded-[10px] border border-brick-border bg-brick-soft p-5">
                            <h2 id="retire" class="font-display text-lg font-extrabold">{{ __('Retire it from zBooks') }}</h2>
                            <p class="text-[0.9375rem] leading-relaxed">{{ __('If you want to take it out of circulation, retire it: its journal ends here and it stops showing in «Nearby books». You can release it again from My books whenever you like.') }}</p>
                            <a href="{{ route('books.retire', $zbid) }}" class="inline-flex min-h-12 items-center self-start rounded-lg border-2 border-brick bg-white px-5 font-display font-bold text-brick">{{ __('Retire this book') }}</a>
                            <p class="text-sm text-ink-soft">{{ __('Only you see this because you registered it and have it on your shelf.') }}</p>
                        </section>
                    @endcan
                @elseif (! $actionable)
                    @include('books.partials.in-hand', ['headingId' => 'in-hand-mobile', 'class' => 'flex lg:hidden'])
                @else
                    <section aria-labelledby="found-it" class="flex flex-col gap-3 rounded-[10px] border-2 border-dashed border-cardstock-border bg-[#fbf6e8] p-5 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h2 id="found-it" class="text-xl font-extrabold">{{ __('Have you got it in your hands?') }}</h2>
                            <p class="mt-1.5">{{ __('Tell where you found it so its journey goes on.') }}</p>
                        </div>
                        <a href="{{ route('books.catch', $zbid) }}" class="inline-flex min-h-[3.25rem] shrink-0 items-center justify-center rounded-lg bg-stamp px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-stamp-dark">{{ __('I have found it') }}</a>
                    </section>
                @endif

                @if (! $isHolder && $actionable)
                    @can('correct', $book)
                        {{-- Lo registró y ya no lo tiene, pero aún está en los 5 minutos (#291) --}}
                        <a href="{{ route('books.edit', $zbid) }}" class="inline-flex min-h-12 items-center self-start rounded-lg border-2 border-ink px-5 font-display font-bold hover:bg-white">{{ __('Correct its details') }}</a>
                    @endcan
                @endif

                <p class="flex items-start gap-2.5 text-[0.95rem] text-ink-soft">
                    <svg class="mt-0.5 size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <span>{{ $isHolder ? __('Its page is public, but nobody sees who registered it or who has it.') : __('On zBooks nobody sees who registered, released or has a book.') }}</span>
                </p>
            </div>
        </div>
    </div>
</x-layouts::app>
