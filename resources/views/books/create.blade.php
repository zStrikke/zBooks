{{-- Registrar un libro (#108). Diseño: docs/diseno/v0.3.0 (registrar libro) --}}
@php
    use App\Enums\BookCondition;
    use App\Models\Book;

    $campo = 'h-12 w-full rounded-lg border-2 border-linea-fuerte bg-white px-3.5 font-display text-[1.0625rem] focus:border-sello focus:outline-none';
    $condicion = old('condition', BookCondition::Good->value);
@endphp

<x-layouts::app :title="__('Register a book')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Register a book') }}</h1>
        <p class="mt-1.5 max-w-[38rem] text-tinta-suave lg:text-lg">{{ __('Fill in its card and we will give you its ZBID, the code that will travel with it all the way.') }}</p>

        <div class="mt-6 flex flex-col gap-6 lg:mt-8 lg:flex-row-reverse lg:items-start lg:gap-10">
            {{-- Así quedará: arriba en móvil, a la derecha en escritorio --}}
            <aside class="flex flex-col gap-5 lg:w-80 lg:shrink-0">
                <h2 class="hidden text-xl font-extrabold lg:block">{{ __('How it will look') }}</h2>
                <x-zbid-ticket :stub="__('zBooks · copy')">
                    <span class="mt-1 self-end -rotate-3 rounded border-2 border-sello px-2 py-0.5 font-mono text-xs font-semibold text-sello">{{ __('Assigned on registering') }}</span>
                </x-zbid-ticket>
                <div class="hidden lg:block">
                    <h3 class="mb-2 text-[1.0625rem] font-bold">{{ __('Next') }}</h3>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>{{ __('Download and print its label.') }}</li>
                        <li>{{ __('Stick it inside the cover.') }}</li>
                        <li>{{ __('Release it whenever you want') }} <span class="text-tinta-suave">({{ __('coming in version :version', ['version' => '0.4.0']) }})</span>.</li>
                    </ol>
                </div>
            </aside>

            <form method="POST" action="{{ route('books.store') }}" class="min-w-0 flex-1 rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]" novalidate>
                @csrf
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-ficha-raya px-5 pb-3 pt-4 lg:px-7">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Copy registration card') }}</span>
                </div>

                <div class="flex flex-col gap-5 px-5 py-5 lg:px-7 lg:py-6">
                    <div class="flex flex-col gap-1.5">
                        <label for="isbn" class="text-[0.95rem] font-semibold">{{ __('ISBN') }} <span class="font-normal text-tinta-suave">({{ __('optional') }})</span></label>
                        <input id="isbn" name="isbn" type="text" inputmode="numeric" autocomplete="off" value="{{ old('isbn') }}" placeholder="978-…"
                               aria-describedby="isbn-ayuda @error('isbn') isbn-error @enderror" @error('isbn') aria-invalid="true" @enderror
                               class="{{ $campo }} font-mono lg:max-w-xs">
                        <p id="isbn-ayuda" class="text-sm text-tinta-suave">{{ __('You will find it on the back cover, next to the barcode.') }}</p>
                        @error('isbn') <p id="isbn-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="title" class="text-[0.95rem] font-semibold">{{ __('Title') }}</label>
                        <input id="title" name="title" type="text" required maxlength="255" value="{{ old('title') }}"
                               @error('title') aria-invalid="true" aria-describedby="title-error" @enderror class="{{ $campo }}">
                        @error('title') <p id="title-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="author" class="text-[0.95rem] font-semibold">{{ __('Author') }}</label>
                        <input id="author" name="author" type="text" required maxlength="255" value="{{ old('author') }}"
                               @error('author') aria-invalid="true" aria-describedby="author-error" @enderror class="{{ $campo }}">
                        @error('author') <p id="author-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5 lg:max-w-[16rem]">
                        <label for="language" class="text-[0.95rem] font-semibold">{{ __('Language') }}</label>
                        <select id="language" name="language" class="{{ $campo }}">
                            @foreach ($languages as $codigo => $nombre)
                                <option value="{{ $codigo }}" @selected(old('language', 'es') === $codigo)>{{ $nombre }}</option>
                            @endforeach
                            <option value="" @selected(old('language', 'es') === '')>{{ __('Other') }}</option>
                        </select>
                        @error('language') <p class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <fieldset>
                        <legend class="mb-2 font-display text-[0.95rem] font-semibold">{{ __('Condition') }}</legend>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach (BookCondition::cases() as $caso)
                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-linea-fuerte bg-white px-4 text-[0.95rem] font-semibold has-checked:border-sello has-checked:bg-[#ece9f8] has-checked:text-sello-oscuro has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-sello">
                                    <input type="radio" name="condition" value="{{ $caso->value }}" @checked($condicion === $caso->value) class="accent-sello">
                                    {{ $caso->label() }}
                                </label>
                            @endforeach
                        </div>
                        @error('condition') <p class="mt-1.5 text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </fieldset>

                    <div x-data="{ nota: @js((string) old('note', '')) }" class="flex flex-col gap-1.5">
                        <label for="note" class="text-[0.95rem] font-semibold">{{ __('Note') }} <span class="font-normal text-tinta-suave">({{ __('optional') }})</span></label>
                        <textarea id="note" name="note" rows="2" maxlength="{{ Book::NOTE_MAX }}" x-model="nota"
                                  placeholder="{{ __('Why you liked it, who you would recommend it to…') }}"
                                  aria-describedby="note-ayuda @error('note') note-error @enderror"
                                  class="w-full resize-none rounded-lg border-2 border-linea-fuerte bg-white px-3.5 py-3 font-serif leading-normal focus:border-sello focus:outline-none">{{ old('note') }}</textarea>
                        <p id="note-ayuda" class="flex justify-between gap-3 text-sm text-tinta-suave">
                            <span>{{ __('Whoever finds it will see it. Do not include personal details.') }}</span>
                            <span class="font-mono text-[0.8125rem]" aria-hidden="true"><span x-text="nota.length">{{ mb_strlen((string) old('note', '')) }}</span>/{{ Book::NOTE_MAX }}</span>
                        </p>
                        @error('note') <p id="note-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-5">
                        <button type="submit" class="min-h-12 rounded-lg bg-sello px-6 font-display text-base font-bold text-white hover:bg-sello-oscuro">{{ __('Register and get its ZBID') }}</button>
                        <a href="{{ route('home') }}" class="self-center font-display text-[0.95rem] font-semibold text-sello underline">{{ __('Cancel') }}</a>
                    </div>
                </div>
            </form>
        </div>
        <p class="mt-5 text-tinta-suave lg:hidden">{{ __('Next you will be able to download its label to stick it inside the cover.') }}</p>
    </div>
</x-layouts::app>
