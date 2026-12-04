{{--
    Ficha de socio (#16): tapa de tela con filete dorado, sello de alta y firma.
    - size: «auto» se adapta a la pantalla (perfil público); «mobile» y «desktop»
      fijan uno de los dos tamaños (vista previa de Mi cuenta, #17).
    - live: la bio y el avatar salen de las variables Alpine «bio» y «avatarUrl»
      del formulario que la contiene, para verla cambiar mientras se escribe.
--}}
@props(['user', 'size' => 'auto', 'live' => false])

@php
    [$avatar, $name] = match ($size) {
        'mobile' => ['h-19 w-19', 'text-[1.75rem]'],
        'desktop' => ['h-21 w-21', 'text-[1.875rem]'],
        default => ['h-19 w-19 lg:h-21 lg:w-21', 'text-[1.75rem] lg:text-[1.875rem]'],
    };
    $avatarUrl = $user->avatar ? Storage::url($user->avatar) : null;
@endphp

<div {{ $attributes->class('rounded-xl bg-cloth p-2 shadow-[0_30px_60px_-32px_rgba(23,32,43,0.6)]') }}>
    <div class="relative flex flex-col gap-4 overflow-hidden rounded-lg border-[1.5px] border-gilt bg-[repeating-linear-gradient(45deg,rgba(255,255,255,0.025)_0_2px,transparent_2px_5px)] px-5 pb-4.5 pt-5 text-paper">
        <div class="-mt-1 flex items-baseline justify-center gap-2.5 border-b border-gilt/60 pb-2">
            <p class="font-display text-xs font-bold uppercase tracking-[3px] text-gilt">{{ __('Member file') }}</p>
            <p class="font-display text-lg font-extrabold text-gilt-light">zBooks</p>
        </div>

        <div class="flex items-center gap-4.5">
            @if ($live)
                <img x-show="avatarUrl" :src="avatarUrl" src="{{ $avatarUrl }}" @style(['display: none' => ! $avatarUrl])
                     alt="{{ __('Avatar of :username', ['username' => $user->username]) }}"
                     class="{{ $avatar }} shrink-0 rounded-full object-cover outline-2 outline-offset-3 outline-gilt">
            @elseif ($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="{{ __('Avatar of :username', ['username' => $user->username]) }}"
                     class="{{ $avatar }} shrink-0 rounded-full object-cover outline-2 outline-offset-3 outline-gilt">
            @endif
            @if ($live || ! $avatarUrl)
                <div role="img" aria-label="{{ __('Avatar of :username', ['username' => $user->username]) }}"
                     @if ($live) x-show="! avatarUrl" @style(['display: none' => (bool) $avatarUrl]) @endif
                     class="{{ $avatar }} flex shrink-0 items-center justify-center rounded-full bg-label font-display text-3xl font-extrabold text-ink outline-2 outline-offset-3 outline-gilt">
                    {{ $user->initials() }}
                </div>
            @endif
            <div class="flex min-w-0 flex-col gap-1.5">
                {{-- En el perfil es el título de la página; en la vista previa, un texto más --}}
                <{{ $live ? 'p' : 'h1' }} class="break-all font-display {{ $name }} font-extrabold leading-tight">{{ $user->username }}</{{ $live ? 'p' : 'h1' }}>
                <p class="font-mono text-[0.8125rem] text-[#d8cfae]">
                    <span class="whitespace-nowrap">{{ __('No. :number', ['number' => $user->memberNumber()]) }}</span> ·
                    <span class="whitespace-nowrap">{{ __('since :date', ['date' => $user->created_at->isoFormat('MMM YYYY')]) }}</span>
                </p>
            </div>
        </div>

        @if ($live)
            <p x-show="bio.trim() !== ''" x-text="'«' + bio.trim() + '»'" @style(['display: none' => blank($user->bio)])
               class="whitespace-pre-line text-[0.9375rem] italic leading-normal text-[#e4e8ec]">«{{ $user->bio }}»</p>
        @elseif ($user->bio)
            <p class="whitespace-pre-line text-[0.9375rem] italic leading-normal text-[#e4e8ec]">«{{ $user->bio }}»</p>
        @endif

        {{-- Sello de alta puesto deprisa en la esquina (lo corta el filete, con la tinta gastada) y el username firmado --}}
        <div class="flex min-h-14.5 items-end justify-end border-t border-gilt/60 pt-2.5">
            <x-member-stamp :user="$user" class="absolute -bottom-9 -left-6 size-28" />
            <p aria-hidden="true" class="-mb-1.5 max-w-[60%] -rotate-4 truncate font-signature text-[2.75rem] leading-none">{{ $user->username }}</p>
        </div>
    </div>
</div>
