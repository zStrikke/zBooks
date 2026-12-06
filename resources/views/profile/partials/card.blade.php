{{--
    Ficha de socio apaisada (#82): anverso con la identidad, el nivel y la bio; reverso con el
    registro de insignias. Gira en 3D con el botón (sin animación con «reducir movimiento») y la
    cara que no se ve queda fuera del lector de pantalla.
--}}
<div x-data="{ flipped: false }" class="flex flex-col items-start gap-3.5">
    <div class="aspect-[1.587] w-full [perspective:1600px]">
        <div class="relative size-full transition-transform duration-700 [transform-style:preserve-3d] motion-reduce:transition-none"
             :class="flipped && '[transform:rotateY(180deg)]'">
            <section aria-label="{{ __('Member file, front') }}" :aria-hidden="flipped ? 'true' : 'false'"
                     class="absolute inset-0 [backface-visibility:hidden]">
                <x-member-card :user="$user" />
            </section>
            <section aria-label="{{ __('Member file, back: badge register') }}" :aria-hidden="flipped ? 'false' : 'true'" aria-hidden="true"
                     class="absolute inset-0 [backface-visibility:hidden] [transform:rotateY(180deg)]">
                @include('profile.partials.card-back')
            </section>
        </div>
    </div>

    <div class="flex w-full flex-wrap gap-2.5">
    <button type="button" @click="flipped = ! flipped" :aria-pressed="flipped ? 'true' : 'false'" aria-pressed="false"
            class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-lg border-2 border-stamp bg-white px-5 font-display font-bold text-stamp hover:bg-stamp/5 sm:w-auto">
        <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 21v-5h5"/></svg>
        <span x-show="! flipped">{{ $own ? __('Turn it over: your badges') : __('Turn it over: their badges') }}</span>
        <span x-show="flipped" x-cloak>{{ __('See the front') }}</span>
    </button>
    @if ($own)
        {{-- Descargar para imprimir (#293): solo la tuya --}}
        @include('account.partials.card-print-link', ['class' => 'w-full sm:w-auto'])
    @endif
    </div>
</div>
