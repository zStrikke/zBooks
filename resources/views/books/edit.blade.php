{{--
    Editar un libro (#110, #291, ADR-0024), con el formulario de registrar (diseño v0.3.0).
    Dos pantallas según $fields (UpdateBook::editableFields):
    - «Corregir datos»: quien lo registró, en los 5 minutos, con los minutos que le quedan.
      Con ISBN, el título, el autor y el idioma salen sin campos.
    - «Cambiar el estado»: el poseedor, pasado ese tiempo; los datos, sin campos.
    El ZBID no se puede cambiar.
--}}
@php
    $work = $book->work;
    $zbid = $book->code()->formatted();
    $correcting = in_array('note', $fields, true);
    $withWork = in_array('title', $fields, true);
    $heading = $correcting ? __('Correct its details') : __('Change its condition');
@endphp

<x-layouts::app :title="$heading">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <p class="mb-2 font-display text-[0.95rem] text-ink-soft">
            <a href="{{ route('books.index') }}" class="text-stamp underline">{{ __('My books') }}</a> <span aria-hidden="true">›</span>
            <a href="{{ route('books.show', $zbid) }}" class="text-stamp underline">{{ $work->title }}</a> <span aria-hidden="true">›</span> {{ $heading }}
        </p>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ $heading }}</h1>
            @if ($correcting)
                <span class="inline-flex items-center gap-2 rounded-full border border-[#e0c46a] bg-[#fdf3d0] px-3 py-1.5 font-display text-[0.9375rem] font-bold text-[#5c4612]">
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg>
                    {{ trans_choice('You have :count minute left|You have :count minutes left', $book->minutesLeftToEdit()) }}
                </span>
            @endif
        </div>
        <p class="mt-1.5 max-w-[38rem] text-ink-soft lg:text-lg">
            @if ($correcting)
                {{ $withWork
                    ? __('You have just registered it: fix any typo in the title, the author, the language or the note. After :minutes minutes, they can no longer be changed.', ['minutes' => App\Models\Book::EDIT_MINUTES])
                    : __('You have just registered it: fix any typo in the note. After :minutes minutes, it can no longer be changed.', ['minutes' => App\Models\Book::EDIT_MINUTES]) }}
            @else
                {{ __('Tell the next reader what condition the copy is in. Its ZBID stays the same, so its label is still valid.') }}
            @endif
        </p>

        <div class="mt-6 flex flex-col gap-6 lg:mt-8 lg:flex-row-reverse lg:items-start lg:gap-10">
            <aside class="lg:w-80 lg:shrink-0">
                <x-zbid-ticket :zbid="$zbid" :stub="__('copy')">
                    <span class="mt-1 self-end -rotate-3 rounded border-2 border-stamp px-2 py-0.5 font-mono text-xs font-semibold text-stamp">{{ __('It does not change') }}</span>
                </x-zbid-ticket>
            </aside>

            <form method="POST" action="{{ route('books.update', $zbid) }}" class="min-w-0 flex-1 rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]" novalidate>
                @csrf
                @method('PATCH')
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-catalog-rule px-5 pb-3 pt-4 lg:px-7">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Copy card') }}</span>
                    <span class="font-mono text-[0.8125rem] text-ink-soft">ZBID {{ $zbid }}</span>
                </div>

                <div class="flex flex-col gap-5 px-5 py-5 lg:px-7 lg:py-6">
                    @error('window')
                        <p role="alert" class="rounded-md border border-brick-border bg-brick-soft px-4 py-3 font-semibold">{{ $message }}</p>
                    @enderror

                    @unless ($withWork)
                        @include('books.partials.fixed-details', ['withNote' => ! $correcting])
                    @endunless

                    @include('books.partials.fields', [
                        'withWork' => $withWork,
                        'withNote' => $correcting,
                        'withCondition' => in_array('condition', $fields, true),
                        'conditionHelp' => __('How the copy is now. Whoever has it can change it.'),
                        'values' => [
                            'title' => $work->title,
                            'author' => $work->author,
                            'language' => (string) $work->language,
                            'condition' => $book->condition?->value,
                            'note' => (string) $book->note,
                        ],
                    ])

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-5">
                        <button type="submit" class="min-h-12 rounded-lg bg-stamp px-6 font-display text-base font-bold text-white hover:bg-stamp-dark">{{ $correcting ? __('Save changes') : __('Save the condition') }}</button>
                        <a href="{{ route('books.show', $zbid) }}" class="self-center font-display text-[0.95rem] font-semibold text-stamp underline">{{ __('Cancel') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>
