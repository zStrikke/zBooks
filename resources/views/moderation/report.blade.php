{{--
    Reportar un contenido (#223, ADR-0021): la nota, una reseña o un comentario del diario.
    Solo para miembros verificados que no son su autor, y si aún se ve. Al pulsar, el
    formulario con el motivo se abre ahí mismo (docs/diseno/v0.6.0, «tu reseña y reportar»).
    Si ya lo reportaste, «Retirar». Nadie más sabe quién lo ha reportado.
    $content: el contenido; $title: «Reportar esta reseña»…; $reported: claves «tipo:id» ya reportadas.
--}}
@php
    use App\Enums\ReportReason;

    $viewer = auth()->user();
    $anchor = $content->reportRouteType().'-'.$content->getKey();
    $route = ['type' => $content->reportRouteType(), 'id' => $content->reportRouteKey()];
    $canReport = $viewer?->hasVerifiedEmail() && $content->reportAuthorId() !== $viewer->id && ! $content->isHidden();
    $alreadyReported = in_array($content->getMorphClass().':'.$content->getKey(), $reported, true);
@endphp

@include('moderation.flash', ['content' => $content])

@if ($canReport && $alreadyReported)
    <form method="POST" action="{{ route('reports.destroy', $route) }}" class="flex flex-wrap items-center gap-x-2 text-[0.9375rem] text-ink-soft">
        @csrf
        @method('DELETE')
        <span>{{ __('You have reported it') }} ·</span>
        <button type="submit" class="inline-flex min-h-11 items-center font-display font-semibold text-stamp underline hover:text-stamp-dark">{{ __('Withdraw') }}</button>
    </form>
@elseif ($canReport)
    <div x-data="{ open: false }">
        <button type="button" x-show="! open" @click="open = true; $nextTick(() => $refs.reason.focus())" aria-controls="report-{{ $anchor }}"
                class="inline-flex min-h-11 items-center gap-2 font-display text-[0.9375rem] font-bold text-stamp hover:text-stamp-dark">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 21V4M5 4h11l-2 4 2 4H5"/></svg>
            {{ __('Report') }}
        </button>
        <form id="report-{{ $anchor }}" method="POST" action="{{ route('reports.store', $route) }}" x-show="open" x-cloak
              class="mt-2 flex flex-col gap-3 rounded-lg border-2 border-stamp bg-white px-4 py-4 shadow-[0_14px_28px_-18px_rgba(23,32,43,.5)]">
            @csrf
            <fieldset class="flex flex-col gap-1">
                <legend class="mb-2 font-display text-lg font-extrabold">{{ $title }}</legend>
                @foreach (ReportReason::cases() as $i => $reason)
                    <label class="flex min-h-11 cursor-pointer items-center gap-3">
                        <input type="radio" name="reason" value="{{ $reason->value }}" required @if ($i === 0) x-ref="reason" @endif class="size-5 accent-stamp">
                        <span>{{ $reason->label() }}</span>
                    </label>
                @endforeach
            </fieldset>
            <p class="text-sm text-ink-soft">{{ __('Nobody will know you reported it. If several people report it, it is hidden until a moderator reviews it.') }}</p>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="min-h-11 rounded-lg bg-stamp px-5 font-display font-bold text-white hover:bg-stamp-dark">{{ __('Send report') }}</button>
                <button type="button" @click="open = false" class="min-h-11 rounded-lg border-2 border-stamp px-5 font-display font-bold text-stamp hover:bg-[#f3f0fb]">{{ __('Cancel') }}</button>
            </div>
        </form>
    </div>
@endif
