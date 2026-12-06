{{--
    Reverso de la ficha (#82): el registro de insignias, sellos fechados por mes y sin el libro (ADR-0010).
    $printing (#293): en la hoja para imprimir caben las 5 últimas y no se habla de la vitrina.
--}}
@php($printing ??= false)
<div class="@container size-full">
<div class="size-full rounded-xl bg-cloth p-1.5 shadow-[0_30px_60px_-32px_rgba(23,32,43,0.6)] @xl:p-2">
    <div class="flex size-full flex-col gap-1.5 overflow-hidden rounded-lg border-[1.5px] border-gilt bg-[repeating-linear-gradient(45deg,rgba(255,255,255,0.025)_0_2px,transparent_2px_5px)] px-4 py-3 text-paper @xl:px-6 @xl:py-4.5">
        <div class="flex items-baseline gap-2.5 border-b border-gilt/60 pb-1.5">
            <p class="font-display text-[0.625rem] font-bold uppercase tracking-[3px] text-gilt @xl:text-xs">{{ __('Badge register') }}</p>
            <p class="ml-auto font-display text-sm font-extrabold text-gilt-light @xl:text-lg">zBooks</p>
        </div>

        @if ($badges->isEmpty())
            <p class="my-auto text-center text-[0.9375rem] italic text-[#e4e8ec]">{{ $own ? __('You have no badges yet.') : __('No badges yet.') }}</p>
        @else
            {{-- En móvil caben 3 (también a 320 px): las últimas, y el resto en la vitrina de debajo --}}
            <ul @class(['grid gap-x-6', '@xl:grid-cols-2' => $badges->count() > 5])>
                @foreach ($badges as $earned)
                    <li @class(['flex items-center gap-3 border-b border-gilt/35 py-0.5 @xl:py-1.5', '@max-xl:hidden' => $loop->remaining >= ($printing ? 5 : 3)])>
                        <span class="w-16 shrink-0 font-mono text-[0.6875rem] text-[#d8cfae] @xl:w-20 @xl:text-xs">{{ $earned->earned_at->isoFormat('MMM YYYY') }}</span>
                        <span class="min-w-0 flex-1 truncate font-display text-[0.8125rem] font-bold @xl:text-base">{{ $earned->badge->label($user->gender) }}</span>
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full border-[1.5px] border-gilt text-gilt-light @xl:size-7.5">
                            <svg class="size-3.5 @xl:size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $earned->badge->icon() !!}</svg>
                        </span>
                    </li>
                @endforeach
            </ul>
            @if ($badges->count() > 3 && ! $printing)
                <p class="font-mono text-[0.6875rem] text-[#d8cfae] @xl:hidden">{{ trans_choice('and :count more in the showcase|and :count more in the showcase', $badges->count() - 3) }}</p>
            @endif
        @endif
    </div>
</div>
</div>
