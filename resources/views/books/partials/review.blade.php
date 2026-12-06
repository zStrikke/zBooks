{{--
    Una reseña (#221): la de su autor dice «Tú» y cuánto hace; la de los demás, «Un lector»
    y el mes (ADR-0010). Borrada u oculta (#223), solo queda el aviso, sin su texto.
--}}
<article id="review-{{ $review->id }}" class="flex scroll-mt-6 flex-col gap-2 border-b border-[#e3dcc6] px-4 py-4 last:border-b-0 lg:px-5">
    @if ($review->trashed())
        @include('moderation.hidden', ['message' => __('Review deleted by the user')])
    @elseif ($review->isHidden())
        @include('moderation.hidden', ['message' => $review->hiddenByModerator() ? __('Review hidden by a moderator') : __('Review hidden because several people reported it')])
        @include('moderation.flash', ['content' => $review])
    @else
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="font-display text-[0.9375rem] font-bold">{{ $mine ? __('You') : __('A reader') }}</span>
            <x-stars :rating="$review->rating" />
            <span class="text-sm text-ink-soft">{{ $mine ? $review->ageForAuthor() : $review->created_at->translatedFormat('M Y') }}</span>
        </div>
        <p class="whitespace-pre-line leading-relaxed">{{ $review->body }}</p>
        @if ($review->showsPhoto())
            {{-- Foto (#226): la miniatura la abre ampliada (#217) --}}
            <x-photo :url="$review->photoUrl()" :title="__('Photo of the review')" :alt="__('Photo of the review')" />
        @endif
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
            {{-- «Me ha servido» (#271): solo el número, nunca quién --}}
            <livewire:like-button :content="$review" :count="(int) $review->likes_count" :liked="(bool) $review->liked" :key="'like-review-'.$review->id" />
            @include('moderation.report', ['content' => $review, 'title' => __('Report this review')])
        </div>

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
                        <button type="button" data-cancel-delete @click="confirming = false" class="inline-flex min-h-11 items-center font-display text-[0.9375rem] font-semibold text-stamp underline">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        @endif
    @endif
</article>
