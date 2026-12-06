{{-- La vitrina (#82, #269): solo las conseguidas, al estilo de GitHub, con el mes y sin el libro (ADR-0010) --}}
<section aria-labelledby="badges-title" class="flex flex-col gap-3.5">
    <h2 id="badges-title" class="flex items-baseline gap-3 text-[1.75rem] font-extrabold tracking-tight">
        {{ __('Badges') }}
        @if ($badges->isNotEmpty())
            <span class="font-mono text-[0.8125rem] font-normal text-ink-soft">{{ trans_choice(':count earned|:count earned', $badges->count()) }}</span>
        @endif
    </h2>

    <div class="rounded-[10px] border border-catalog-border bg-catalog p-5">
        @if ($badges->isEmpty())
            <p class="text-ink-soft">{{ $own ? __('You have no badges yet. The first one comes when you release your first book.') : __('No badges yet.') }}</p>
        @else
            <ul class="grid grid-cols-[repeat(auto-fill,minmax(7.5rem,1fr))] gap-x-4 gap-y-6">
                @foreach ($badges as $earned)
                    <li class="flex flex-col items-center gap-1.5 text-center">
                        <span class="flex size-16 items-center justify-center rounded-full border-2 border-gilt bg-cloth text-gilt-light lg:size-19">
                            <svg class="size-7 lg:size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $earned->badge->icon() !!}</svg>
                        </span>
                        <span class="font-display font-bold leading-tight">{{ $earned->badge->label($user->gender) }}</span>
                        <span class="font-mono text-xs text-ink-soft">{{ $earned->earned_at->isoFormat('MMM YYYY') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
