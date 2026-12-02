{{--
    Las marcas finales del diario (docs/diseno/v0.6.0, retirado y perdido): «Retirado» (#224) y
    «Perdido» (#225). Van sin autor: la primera diría quién lo registró (ADR-0010) y la segunda
    la deja la tarea de los 12 meses.
--}}
@php
    $lost = $entry->type === App\Enums\JournalEntryType::Lost;
@endphp
<span @class(['inline-flex items-center gap-1.5 rounded border-2 px-2 py-0.5 font-mono text-xs font-semibold', 'border-[#5f6875] text-ink-soft' => $lost, 'border-brick text-brick' => ! $lost])>
    @if ($lost)
        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
    @else
        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 12h8"/></svg>
    @endif
    {{ $entry->type->label() }}
</span>
<span class="block text-[0.9375rem] text-ink-soft">{{ $lost ? __('A year without news.') : __('Out of circulation: end of the journey.') }}</span>
