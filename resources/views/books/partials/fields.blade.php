{{--
    Campos de la ficha de un libro (#108, #110): los comparten registrar y corregir.
    $values trae lo que hay ahora (vacío al registrar); old() manda si el formulario volvió con errores.
    $withWork = false quita título, autor e idioma; $withNote y $withCondition, la nota y el estado:
    al editar solo salen los que se pueden cambiar (#291, ADR-0024). $conditionHelp, opcional.
--}}
@php
    use App\Enums\BookCondition;
    use App\Models\Book;

    $inputClass = 'h-12 w-full rounded-lg border-2 border-line-strong bg-white px-3.5 font-display text-[1.0625rem] focus:border-stamp focus:outline-none';
@endphp
@if ($withWork ?? true)
<div class="flex flex-col gap-1.5">
    <label for="title" class="text-[0.95rem] font-semibold">{{ __('Title') }}</label>
    <input id="title" name="title" x-ref="title" type="text" required maxlength="255" value="{{ old('title', $values['title']) }}"
           @error('title') aria-invalid="true" aria-describedby="title-error" @enderror class="{{ $inputClass }}">
    @error('title') <p id="title-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>

<div class="flex flex-col gap-1.5">
    <label for="author" class="text-[0.95rem] font-semibold">{{ __('Author') }}</label>
    <input id="author" name="author" x-ref="author" type="text" required maxlength="255" value="{{ old('author', $values['author']) }}"
           @error('author') aria-invalid="true" aria-describedby="author-error" @enderror class="{{ $inputClass }}">
    @error('author') <p id="author-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>

<div class="flex flex-col gap-1.5 lg:max-w-[16rem]">
    <label for="language" class="text-[0.95rem] font-semibold">{{ __('Language') }}</label>
    <select id="language" name="language" x-ref="language" class="{{ $inputClass }}">
        @foreach ($languages as $code => $name)
            <option value="{{ $code }}" @selected(old('language', $values['language']) === $code)>{{ $name }}</option>
        @endforeach
        <option value="" @selected(old('language', $values['language']) === '')>{{ __('Other') }}</option>
    </select>
    @error('language') <p class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>
@endif

@if ($withCondition ?? true)
<fieldset @isset($conditionHelp) aria-describedby="condition-help" @endisset>
    <legend class="mb-2 font-display text-[0.95rem] font-semibold">{{ __('Condition') }}</legend>
    <div class="flex flex-wrap gap-2.5">
        @foreach (BookCondition::cases() as $case)
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-line-strong bg-white px-4 text-[0.95rem] font-semibold has-checked:border-stamp has-checked:bg-[#ece9f8] has-checked:text-stamp-dark has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-stamp">
                <input type="radio" name="condition" value="{{ $case->value }}" @checked(old('condition', $values['condition']) === $case->value) class="accent-stamp">
                {{ $case->label() }}
            </label>
        @endforeach
    </div>
    @isset($conditionHelp) <p id="condition-help" class="mt-1.5 text-sm text-ink-soft">{{ $conditionHelp }}</p> @endisset
    @error('condition') <p class="mt-1.5 text-sm font-semibold text-error">{{ $message }}</p> @enderror
</fieldset>
@endif

@if ($withNote ?? true)

<div x-data="{ note: @js((string) old('note', $values['note'])) }" class="flex flex-col gap-1.5">
    <label for="note" class="text-[0.95rem] font-semibold">{{ __('Note') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label>
    <textarea id="note" name="note" rows="2" maxlength="{{ Book::NOTE_MAX }}" x-model="note"
              placeholder="{{ __('Why you liked it, who you would recommend it to…') }}"
              aria-describedby="note-help @error('note') note-error @enderror"
              class="w-full resize-none rounded-lg border-2 border-line-strong bg-white px-3.5 py-3 font-serif leading-normal focus:border-stamp focus:outline-none">{{ old('note', $values['note']) }}</textarea>
    <p id="note-help" class="flex justify-between gap-3 text-sm text-ink-soft">
        <span>{{ __('Whoever finds it will see it. Do not include personal details.') }}</span>
        <span class="font-mono text-[0.8125rem]" aria-hidden="true"><span x-text="note.length">{{ mb_strlen((string) old('note', $values['note'])) }}</span>/{{ Book::NOTE_MAX }}</span>
    </p>
    @error('note') <p id="note-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
</div>
@endif
