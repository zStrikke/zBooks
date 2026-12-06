{{--
    Ficha de socio (#16), apaisada (#82): el anverso, con foto, nombre, nivel, bio, número de
    socio, sello de alta y firma. Mide su contenedor (@container) y no la pantalla: sirve igual
    en el perfil (600 px) que en la vista previa de Mi cuenta (#285). Desde 36rem (@xl), la grande:
    por debajo, la de móvil (también en la vista previa, que mide 400 px).
    - live: la bio y la foto salen de las variables Alpine «bio» y «avatarUrl» del formulario
      que la contiene, para verla cambiar mientras se escribe.
--}}
@props(['user', 'live' => false])

<div {{ $attributes->class('@container size-full') }}>
    <div class="size-full rounded-xl bg-cloth p-1.5 shadow-[0_30px_60px_-32px_rgba(23,32,43,0.6)] @xl:p-2">
        <div class="relative flex size-full flex-col gap-2.5 overflow-hidden rounded-lg border-[1.5px] border-gilt bg-[repeating-linear-gradient(45deg,rgba(255,255,255,0.025)_0_2px,transparent_2px_5px)] px-4 py-3 text-paper @xl:gap-3.5 @xl:px-6 @xl:py-5">
            <div class="flex items-baseline gap-2.5 border-b border-gilt/60 pb-1.5 @xl:pb-2">
                <p class="font-display text-[0.625rem] font-bold uppercase tracking-[3px] text-gilt @xl:text-xs">{{ __('Member file') }}</p>
                <p class="font-display text-sm font-extrabold text-gilt-light @xl:text-lg">zBooks</p>
                <p class="ml-auto font-mono text-[0.6875rem] text-[#d8cfae] @xl:text-xs">{{ __('since :date', ['date' => $user->created_at->isoFormat('MMM YYYY')]) }}</p>
            </div>

            {{-- Con un poco de aire: el borde dorado de la foto no se recorta --}}
            <div class="-m-1.5 flex min-h-0 items-start gap-3.5 overflow-hidden p-1.5 @xl:gap-5.5">
                @if ($live || $user->avatarUrl())
                    <img @if ($live) x-show="avatarUrl" :src="avatarUrl" @style(['display: none' => ! $user->avatarUrl()]) @endif src="{{ $user->avatarUrl() }}"
                         alt="{{ __('Avatar of :username', ['username' => $user->username]) }}"
                         class="size-14 shrink-0 rounded-full object-cover outline-2 outline-offset-3 outline-gilt @xl:size-25">
                @endif
                @if ($live || ! $user->avatarUrl())
                    <div role="img" aria-label="{{ __('Avatar of :username', ['username' => $user->username]) }}"
                         @if ($live) x-show="! avatarUrl" @style(['display: none' => (bool) $user->avatarUrl()]) @endif
                         class="flex size-14 shrink-0 items-center justify-center rounded-full bg-label font-display text-xl font-extrabold text-ink outline-2 outline-offset-3 outline-gilt @xl:size-25 @xl:text-4xl">
                        {{ $user->initials() }}
                    </div>
                @endif
                <div class="flex min-w-0 flex-col gap-1 @xl:gap-2">
                    {{-- El título de la página va fuera de la ficha (show), para que no se esconda al girarla --}}
                    <p class="line-clamp-1 break-all font-display text-xl font-extrabold leading-tight @xl:line-clamp-2 @xl:text-[2rem]">{{ $user->username }}</p>
                    <p class="font-mono text-[0.6875rem] text-gilt-light @xl:text-[0.8125rem]">{{ __(':level · level :number', ['level' => $user->level->label($user->gender), 'number' => $user->level->number()]) }}</p>
                    @if ($live)
                        <p x-show="bio.trim() !== ''" x-text="'«' + bio.trim() + '»'" @style(['display: none' => blank($user->bio)])
                           class="line-clamp-2 whitespace-pre-line text-[0.8125rem] italic leading-normal text-[#e4e8ec] @xl:line-clamp-3 @xl:text-[0.9375rem]">«{{ $user->bio }}»</p>
                    @elseif ($user->bio)
                        <p class="line-clamp-2 whitespace-pre-line text-[0.8125rem] italic leading-normal text-[#e4e8ec] @xl:line-clamp-3 @xl:text-[0.9375rem]">«{{ $user->bio }}»</p>
                    @endif
                </div>
            </div>

            {{-- El sello de alta, en la esquina: lo corta el filete --}}
            <x-member-stamp :user="$user" class="absolute -bottom-8 left-[38%] size-22 @xl:-bottom-10 @xl:size-30" />
            <div class="mt-auto flex items-end justify-between border-t border-gilt/60 pt-1.5">
                <p class="font-mono text-[0.6875rem] text-[#d8cfae] @xl:text-xs">{{ __('No. :number', ['number' => $user->memberNumber()]) }}</p>
                <p aria-hidden="true" class="-mb-1 max-w-[60%] -rotate-2 truncate font-signature text-[1.75rem] leading-none @xl:text-[2.625rem]">{{ $user->username }}</p>
            </div>
        </div>
    </div>
</div>
