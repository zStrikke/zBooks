{{--
    Una reseña (#221): la de su autor dice «Tú» y cuánto hace; la de los demás, «Un lector»
    y el mes (ADR-0010). Borrada, solo queda el aviso, sin su texto.
--}}
<article class="flex flex-col gap-2 border-b border-[#e3dcc6] px-4 py-4 last:border-b-0 lg:px-5">
    @if ($review->trashed())
        <p class="flex items-center gap-2.5 rounded-md border border-dashed border-line-strong bg-[#f1f2ee] px-4 py-3 text-[0.9375rem] italic text-ink-soft">
            <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.1A9.8 9.8 0 0 1 12 5c5 0 9 4.5 10 7a13 13 0 0 1-3.2 4.3M6.1 6.1A13 13 0 0 0 2 12c1 2.5 5 7 10 7a9.6 9.6 0 0 0 4.2-.9"/></svg>
            {{ __('Review deleted by the user') }}
        </p>
    @else
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="font-display text-[0.9375rem] font-bold">{{ $mine ? __('You') : __('A reader') }}</span>
            <x-stars :rating="$review->rating" />
            <span class="text-sm text-ink-soft">{{ $mine ? $review->ageForAuthor() : $review->created_at->translatedFormat('M Y') }}</span>
        </div>
        <p class="whitespace-pre-line leading-relaxed">{{ $review->body }}</p>

        {{-- Corregir y borrar cuelgan del ZBID: en la ficha pública no se ofrecen (#230) --}}
        @if ($mine && $actionable)
            {{-- Borrar es definitivo: «Borrar» solo enseña el aviso y se confirma ahí mismo --}}
            <div x-data="{ confirming: false }" class="flex flex-col gap-2">
                <div x-show="! confirming" class="flex flex-wrap items-center gap-5">
                    @can('update', $review)
                        <a href="{{ route('books.review.edit', $zbid) }}" class="inline-flex min-h-11 items-center font-display text-[0.9375rem] font-bold text-stamp hover:text-stamp-dark">
                            {{ trans_choice('Edit · :count min left|Edit · :count min left', $review->minutesLeftToEdit(), ['count' => $review->minutesLeftToEdit()]) }}
                        </a>
                    @endcan
                    <button type="button" @click="confirming = true; $nextTick(() => $refs.confirm.focus())" aria-controls="delete-review" class="inline-flex min-h-11 items-center font-display text-[0.9375rem] font-bold text-[#8a3b32] hover:underline">{{ __('Delete') }}</button>
                </div>
                <form id="delete-review" method="POST" action="{{ route('books.review.destroy', $zbid) }}" x-show="confirming" x-cloak
                      class="flex flex-col gap-3 rounded-md border border-[#e3c4bf] bg-[#fbe9e6] px-4 py-3 sm:flex-row sm:items-center sm:gap-5">
                    @csrf
                    @method('DELETE')
                    <p role="alert" class="text-[0.9375rem] font-semibold text-[#8a3b32] sm:flex-1">{{ __('You will not be able to review this copy again.') }}</p>
                    <div class="flex items-center gap-5">
                        <button type="submit" data-confirm-delete x-ref="confirm" class="min-h-11 rounded-lg bg-[#8a3b32] px-5 font-display text-[0.9375rem] font-bold text-white hover:bg-[#6f2f28]">{{ __('Yes, delete it') }}</button>
                        <button type="button" @click="confirming = false" class="inline-flex min-h-11 items-center font-display text-[0.9375rem] font-semibold text-stamp underline">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        @endif
    @endif
</article>
