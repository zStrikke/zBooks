{{--
    Reportar un error en los datos del libro (#291, H2; docs/diseno/v0.7.x, «reportar datos»):
    el título, el autor o el idioma, con o sin ISBN. Para miembros verificados. Al pulsar, el
    formulario se abre ahí mismo. No oculta nada: lo revisa un moderador en el panel.
    $detailsReported (si ya lo ha reportado) llega de ShowBook (#317).
--}}
@php
    use App\Models\DetailsReport;

    $viewer = auth()->user();
    $anchor = 'details-'.$book->id;
@endphp

<div id="{{ $anchor }}" class="mt-4 scroll-mt-6">
    <x-notice :at="$anchor" class="font-display text-[0.9375rem] font-semibold text-route" />
    @if ($viewer?->hasVerifiedEmail())
        @if ($detailsReported)
            <p class="text-[0.9375rem] text-ink-soft">{{ __('You have reported it') }}</p>
        @else
            <div x-data="{ open: {{ $errors->has('details') ? 'true' : 'false' }} }">
                <button type="button" x-show="! open" @click="open = true; $nextTick(() => $refs.body.focus())" aria-controls="report-{{ $anchor }}"
                        class="inline-flex min-h-11 items-center gap-2 font-display text-[0.9375rem] font-bold text-stamp hover:text-stamp-dark">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 21V4M5 4h11l-2 4 2 4H5"/></svg>
                    {{ __('Report an error') }}
                </button>
                <form id="report-{{ $anchor }}" method="POST" action="{{ route('reports.details.store', $book->public_id) }}" x-show="open" x-cloak
                      class="mt-2 flex max-w-xl flex-col gap-3 rounded-lg border-2 border-stamp bg-white px-4 py-4 shadow-[0_14px_28px_-18px_rgba(23,32,43,.5)]">
                    @csrf
                    <h3 class="font-display text-lg font-extrabold">{{ __('Report an error in its details') }}</h3>
                    <p class="text-[0.9375rem]">{{ __('Reason: wrong details (title, author or language).') }}</p>
                    <div class="flex flex-col gap-1.5">
                        <label for="details-body-{{ $book->id }}" class="font-display text-[0.95rem] font-semibold">{{ __('What is wrong?') }}</label>
                        <textarea id="details-body-{{ $book->id }}" name="details" x-ref="body" rows="3" required maxlength="{{ DetailsReport::BODY_MAX }}"
                                  aria-describedby="details-help-{{ $book->id }} @error('details') details-error-{{ $book->id }} @enderror"
                                  class="w-full resize-none rounded-lg border-2 border-line-strong bg-white px-3.5 py-3 font-serif leading-normal focus:border-stamp focus:outline-none">{{ old('details') }}</textarea>
                        <p id="details-help-{{ $book->id }}" class="text-sm text-ink-soft">{{ __('Say what is wrong and, if you know, how it should be. :max characters at most.', ['max' => DetailsReport::BODY_MAX]) }}</p>
                        @error('details') <p id="details-error-{{ $book->id }}" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>
                    <p class="text-sm text-ink-soft">{{ __('A moderator will review it. Nobody will know you reported it.') }}</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="min-h-11 rounded-lg bg-stamp px-5 font-display font-bold text-white hover:bg-stamp-dark">{{ __('Send report') }}</button>
                        <button type="button" @click="open = false" class="min-h-11 rounded-lg border-2 border-stamp px-5 font-display font-bold text-stamp hover:bg-[#f3f0fb]">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        @endif
    @endif
</div>
