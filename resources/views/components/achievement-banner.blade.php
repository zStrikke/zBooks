{{-- Aviso de los logros, nivel e insignias (#268, #269). Diseño: docs/diseno/v0.7.0 (ficha con el aviso de nivel) --}}
<div role="status" x-data="{ open: true }" x-show="open" class="border-b-[3px] border-gilt bg-cloth text-paper">
    <div class="mx-auto flex max-w-6xl items-center gap-3.5 px-4 py-3 sm:px-6">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-full border-2 border-gilt text-gilt-light" aria-hidden="true">
            <svg class="size-5.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5z"/><path d="M8 7h6"/><path d="M8 11h4"/></svg>
        </span>
        <p class="flex-1 text-base leading-snug lg:text-[1.0625rem]">
            @if ($level)
                <strong class="font-display font-bold text-gilt-light">{{ __('Now you are :level.', ['level' => $level->label($user->gender)]) }}</strong>
            @endif
            @if ($badges !== [])
                <strong class="font-display font-bold text-gilt-light">{{ trans_choice('You have earned the badge :names.|You have earned the badges :names.', count($badges), ['names' => $badgeNames]) }}</strong>
            @endif
            <a href="{{ route('profile.show', $user->username) }}" class="text-paper underline hover:text-white">{{ __('See your card') }}</a>
        </p>
        <button type="button" @click="open = false" class="flex size-11 shrink-0 items-center justify-center text-paper hover:text-white">
            <span class="sr-only">{{ __('Close the notice') }}</span>
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
</div>
