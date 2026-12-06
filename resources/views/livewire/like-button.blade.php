{{-- «Me ha servido» / 👍 (#271). Diseño: docs/diseno/v0.7.0 (ficha con likes). Solo el número, nunca quién --}}
<span class="inline-flex">
    @if ($canLike)
        <button type="button" wire:click="toggle" aria-pressed="{{ $liked ? 'true' : 'false' }}"
                @unless ($isReview) aria-label="{{ $liked ? __('You like this comment, :count', ['count' => $count]) : __('I like this comment, :count', ['count' => $count]) }}" @endunless
                @class([
                    'inline-flex min-h-10 items-center gap-2 rounded-full border-[1.5px] px-3.5 font-display text-sm font-bold disabled:opacity-60',
                    'border-stamp bg-[#e5e1f3] text-stamp-dark' => $liked,
                    'border-line-strong bg-white text-ink hover:border-ink' => ! $liked,
                ]) wire:loading.attr="disabled">
            <x-app-icon name="thumbs-up" class="size-4.5" />
            @if ($isReview)
                {{ $liked ? __('Helpful to you · :count', ['count' => $count]) : __('Helpful to me · :count', ['count' => $count]) }}
            @else
                {{ $count }}
            @endif
        </button>
    @elseif ($count > 0)
        <span class="inline-flex items-center gap-2 font-display text-sm font-bold text-ink-soft">
            <x-app-icon name="thumbs-up" class="size-4.5" />
            @if ($isReview)
                {{ trans_choice('It has helped :count person|It has helped :count people', $count) }}
            @else
                <span class="sr-only">{{ trans_choice(':count person likes this comment|:count people like this comment', $count) }}</span>
                <span aria-hidden="true">{{ $count }}</span>
            @endif
        </span>
    @endif
</span>
