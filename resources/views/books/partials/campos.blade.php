{{--
    Campos de la ficha de un libro (#108, #110): los comparten registrar y corregir.
    $valores trae lo que hay ahora (vacío al registrar); old() manda si el formulario volvió con errores.
    $conObra = false quita título, autor e idioma: con ISBN no se corrigen (ADR-0017).
--}}
@php
    use App\Enums\BookCondition;
    use App\Models\Book;

    $campo = 'h-12 w-full rounded-lg border-2 border-linea-fuerte bg-white px-3.5 font-display text-[1.0625rem] focus:border-sello focus:outline-none';
@endphp
@if ($conObra ?? true)
<div class="flex flex-col gap-1.5">
    <label for="title" class="text-[0.95rem] font-semibold">{{ __('Title') }}</label>
    <input id="title" name="title" x-ref="title" type="text" required maxlength="255" value="{{ old('title', $valores['title']) }}"
           @error('title') aria-invalid="true" aria-describedby="title-error" @enderror class="{{ $campo }}">
    @error('title') <p id="title-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>

<div class="flex flex-col gap-1.5">
    <label for="author" class="text-[0.95rem] font-semibold">{{ __('Author') }}</label>
    <input id="author" name="author" x-ref="author" type="text" required maxlength="255" value="{{ old('author', $valores['author']) }}"
           @error('author') aria-invalid="true" aria-describedby="author-error" @enderror class="{{ $campo }}">
    @error('author') <p id="author-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>

<div class="flex flex-col gap-1.5 lg:max-w-[16rem]">
    <label for="language" class="text-[0.95rem] font-semibold">{{ __('Language') }}</label>
    <select id="language" name="language" x-ref="language" class="{{ $campo }}">
        @foreach ($languages as $codigo => $nombre)
            <option value="{{ $codigo }}" @selected(old('language', $valores['language']) === $codigo)>{{ $nombre }}</option>
        @endforeach
        <option value="" @selected(old('language', $valores['language']) === '')>{{ __('Other') }}</option>
    </select>
    @error('language') <p class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>
@endif

<fieldset>
    <legend class="mb-2 font-display text-[0.95rem] font-semibold">{{ __('Condition') }}</legend>
    <div class="flex flex-wrap gap-2.5">
        @foreach (BookCondition::cases() as $caso)
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-linea-fuerte bg-white px-4 text-[0.95rem] font-semibold has-checked:border-sello has-checked:bg-[#ece9f8] has-checked:text-sello-oscuro has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-sello">
                <input type="radio" name="condition" value="{{ $caso->value }}" @checked(old('condition', $valores['condition']) === $caso->value) class="accent-sello">
                {{ $caso->label() }}
            </label>
        @endforeach
    </div>
    @error('condition') <p class="mt-1.5 text-sm font-semibold text-error">{{ $message }}</p> @enderror
</fieldset>

<div x-data="{ nota: @js((string) old('note', $valores['note'])) }" class="flex flex-col gap-1.5">
    <label for="note" class="text-[0.95rem] font-semibold">{{ __('Note') }} <span class="font-normal text-tinta-suave">({{ __('optional') }})</span></label>
    <textarea id="note" name="note" rows="2" maxlength="{{ Book::NOTE_MAX }}" x-model="nota"
              placeholder="{{ __('Why you liked it, who you would recommend it to…') }}"
              aria-describedby="note-ayuda @error('note') note-error @enderror"
              class="w-full resize-none rounded-lg border-2 border-linea-fuerte bg-white px-3.5 py-3 font-serif leading-normal focus:border-sello focus:outline-none">{{ old('note', $valores['note']) }}</textarea>
    <p id="note-ayuda" class="flex justify-between gap-3 text-sm text-tinta-suave">
        <span>{{ __('Whoever finds it will see it. Do not include personal details.') }}</span>
        <span class="font-mono text-[0.8125rem]" aria-hidden="true"><span x-text="nota.length">{{ mb_strlen((string) old('note', $valores['note'])) }}</span>/{{ Book::NOTE_MAX }}</span>
    </p>
    @error('note') <p id="note-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>
