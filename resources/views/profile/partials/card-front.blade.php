{{-- Anverso de la ficha (#82): foto, nombre, nivel, bio, número de socio y firma --}}
<div class="size-full rounded-xl bg-cloth p-1.5 shadow-[0_30px_60px_-32px_rgba(23,32,43,0.6)] sm:p-2">
    <div class="relative flex size-full flex-col gap-2.5 overflow-hidden rounded-lg border-[1.5px] border-gilt bg-[repeating-linear-gradient(45deg,rgba(255,255,255,0.025)_0_2px,transparent_2px_5px)] px-4 py-3 text-paper sm:gap-3.5 sm:px-6 sm:py-5">
        <div class="flex items-baseline gap-2.5 border-b border-gilt/60 pb-1.5 sm:pb-2">
            <p class="font-display text-[0.625rem] font-bold uppercase tracking-[3px] text-gilt sm:text-xs">{{ __('Member file') }}</p>
            <p class="font-display text-sm font-extrabold text-gilt-light sm:text-lg">zBooks</p>
            <p class="ml-auto font-mono text-[0.6875rem] text-[#d8cfae] sm:text-xs">{{ __('since :date', ['date' => $user->created_at->isoFormat('MMM YYYY')]) }}</p>
        </div>

        <div class="flex min-h-0 items-start gap-3.5 overflow-hidden sm:gap-5.5">
            @if ($user->avatar)
                <img src="{{ Storage::url($user->avatar) }}" alt="{{ __('Avatar of :username', ['username' => $user->username]) }}"
                     class="size-14 shrink-0 rounded-full object-cover outline-2 outline-offset-3 outline-gilt sm:size-25">
            @else
                <div role="img" aria-label="{{ __('Avatar of :username', ['username' => $user->username]) }}"
                     class="flex size-14 shrink-0 items-center justify-center rounded-full bg-label font-display text-xl font-extrabold text-ink outline-2 outline-offset-3 outline-gilt sm:size-25 sm:text-4xl">
                    {{ $user->initials() }}
                </div>
            @endif
            <div class="flex min-w-0 flex-col gap-1 sm:gap-2">
                {{-- El título de la página va fuera de la ficha (show), para que no se esconda al girarla --}}
                <p class="line-clamp-1 break-all font-display text-xl font-extrabold leading-tight sm:line-clamp-2 sm:text-[2rem]">{{ $user->username }}</p>
                <p class="font-mono text-[0.6875rem] text-gilt-light sm:text-[0.8125rem]">{{ __(':level · level :number', ['level' => $user->level->label(), 'number' => $user->level->number()]) }}</p>
                @if ($user->bio)
                    <p class="line-clamp-2 whitespace-pre-line text-[0.8125rem] italic leading-normal text-[#e4e8ec] sm:line-clamp-3 sm:text-[0.9375rem]">«{{ $user->bio }}»</p>
                @endif
            </div>
        </div>

        {{-- El sello de alta, en la esquina: lo corta el filete --}}
        <x-member-stamp :user="$user" class="absolute -bottom-8 left-[38%] size-22 sm:-bottom-10 sm:size-30" />
        <div class="mt-auto flex items-end justify-between border-t border-gilt/60 pt-1.5">
            <p class="font-mono text-[0.6875rem] text-[#d8cfae] sm:text-xs">{{ __('No. :number', ['number' => $user->memberNumber()]) }}</p>
            <p aria-hidden="true" class="-mb-1 max-w-[60%] -rotate-2 truncate font-signature text-[1.75rem] leading-none sm:text-[2.625rem]">{{ $user->username }}</p>
        </div>
    </div>
</div>
