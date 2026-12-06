{{-- «Descargar para imprimir» la ficha de socio (#293): en tu perfil y en Mi cuenta. $class y $query, opcionales --}}
<a href="{{ route('account.card', $query ?? []) }}" @class(['inline-flex min-h-12 items-center justify-center gap-2 rounded-lg border-2 border-stamp bg-white px-5 font-display font-bold text-stamp hover:bg-stamp/5', $class ?? ''])>
    <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>
    {{ __('Download to print') }}
</a>
