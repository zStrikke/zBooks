{{--
    Liberar un libro (#129). Diseño: docs/diseno/v0.4.0 (liberar).
    El punto es exacto: es donde estará el libro y lo verá cualquiera. Por eso el aviso de
    solo sitios públicos va antes del nombre del sitio. Marcar el punto necesita JavaScript.
--}}
@php
    use App\Actions\Books\ReleaseBook;

    $work = $book->work;
    $zbid = $book->code()->formatted();
    $inputClass = 'h-12 w-full rounded-lg border-2 border-line-strong bg-white px-3.5 font-display text-[1.0625rem] focus:border-stamp focus:outline-none';
@endphp

<x-layouts::app :title="__('Release the book')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <a href="{{ route('books.show', $zbid) }}" class="font-display text-[0.95rem] font-semibold text-stamp underline">← {{ $work->title }}</a>

        <div class="mt-3.5 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Release the book') }}</h1>
                <p class="mt-1.5 text-ink-soft lg:text-lg">{{ __('Mark where you leave it so the next reader can find it.') }}</p>
            </div>
            <x-zbid-ticket :zbid="$zbid" :label="$work->title" :stub="__('copy')" size="medium" class="lg:min-w-72" />
        </div>

        <form method="POST" action="{{ route('books.release.store', $zbid) }}" enctype="multipart/form-data" class="mt-7 flex flex-col gap-8 lg:flex-row lg:items-start" novalidate>
            @csrf

            {{-- Mapa: en móvil, arriba --}}
            <div class="flex min-w-0 flex-1 flex-col gap-3">
                <span class="font-display text-[0.95rem] font-bold">{{ __('Where do you leave it?') }}</span>
                @include('books.partials.point-map', ['id' => 'release', 'mapLabel' => __('Map: tap where you leave the book'), 'height' => 'h-60 lg:h-[28rem]'])
            </div>

            <div class="rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc] lg:w-[25rem] lg:shrink-0">
                <div class="border-b-2 border-catalog-rule px-5 pb-2.5 pt-4 lg:px-6">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Release card') }}</span>
                </div>
                <div class="flex flex-col gap-5 px-5 py-5 lg:px-6">
                    @include('books.partials.public-place-notice')

                    <div class="flex flex-col gap-1.5">
                        <label for="place_name" class="font-display text-[0.95rem] font-bold">{{ __('Name of the place') }}</label>
                        <input id="place_name" name="place_name" value="{{ old('place_name') }}" maxlength="{{ ReleaseBook::PLACE_MAX }}" required
                               aria-describedby="place-help @error('place_name') place-error @enderror" @error('place_name') aria-invalid="true" @enderror class="{{ $inputClass }}">
                        <p id="place-help" class="text-sm text-ink-soft">{{ __('How someone walking by would call it.') }}</p>
                        @error('place_name') <p id="place-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5" x-data="{ n: {{ mb_strlen((string) old('hint', '')) }} }">
                        <label for="hint" class="font-display text-[0.95rem] font-bold">{{ __('Hint to find it') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label>
                        <textarea id="hint" name="hint" rows="3" maxlength="{{ ReleaseBook::HINT_MAX }}" @input="n = $el.value.length"
                                  aria-describedby="hint-count @error('hint') hint-error @enderror" @error('hint') aria-invalid="true" @enderror
                                  class="{{ $inputClass }} h-auto py-2.5 leading-normal">{{ old('hint') }}</textarea>
                        <p id="hint-count" class="text-right text-sm text-ink-soft"><span x-text="n">{{ mb_strlen((string) old('hint', '')) }}</span> / {{ ReleaseBook::HINT_MAX }}</p>
                        @error('hint') <p id="hint-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    {{-- Foto del sitio (#217): sale en «Dónde está», junto a la pista --}}
                    @include('books.partials.photo-field', ['id' => 'release-photo', 'title' => __('Show where you leave it'), 'help' => __('A photo of the place helps the next reader find it.')])

                    <button type="submit" class="min-h-[3.25rem] rounded-lg bg-stamp px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-stamp-dark">{{ __('Release the book') }}</button>
                    <p class="text-sm text-ink-soft">{{ __('It will leave your shelf and you will follow it in «Travelling», in My books.') }}</p>
                </div>
            </div>
        </form>
    </div>
</x-layouts::app>
