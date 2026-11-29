{{--
    Corregir los datos de un libro (#110): el mismo formulario que registrar (diseño v0.3.0),
    con lo que hay ahora. El ZBID no se puede cambiar.
--}}
@php
    use App\Actions\Books\UpdateBook;

    $work = $book->work;
    $zbid = $book->code()->formatted();
    $withWork = UpdateBook::canEditWork($book);
@endphp

<x-layouts::app :title="__('Correct its details')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <p class="mb-2 font-display text-[0.95rem] text-ink-soft">
            <a href="{{ route('books.index') }}" class="text-stamp underline">{{ __('My books') }}</a> <span aria-hidden="true">›</span>
            <a href="{{ route('books.show', $zbid) }}" class="text-stamp underline">{{ $work->title }}</a> <span aria-hidden="true">›</span> {{ __('Correct its details') }}
        </p>
        <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Correct its details') }}</h1>
        <p class="mt-1.5 max-w-[38rem] text-ink-soft lg:text-lg">{{ $withWork ? __('Fix whatever was wrong when you registered it. Its ZBID stays the same, so its label is still valid.') : __('Update its condition or its note. Its ZBID stays the same, so its label is still valid.') }}</p>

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
                    @unless ($withWork)
                        <div class="rounded-md border border-line bg-white/70 px-4 py-3.5">
                            <dl class="flex flex-col gap-1.5">
                                <div class="flex flex-wrap gap-x-2"><dt class="font-display text-[0.95rem] font-semibold">{{ __('Title') }}:</dt><dd>{{ $work->title }}</dd></div>
                                <div class="flex flex-wrap gap-x-2"><dt class="font-display text-[0.95rem] font-semibold">{{ __('Author') }}:</dt><dd>{{ $work->author }}</dd></div>
                                @if ($work->languageName())
                                    <div class="flex flex-wrap gap-x-2"><dt class="font-display text-[0.95rem] font-semibold">{{ __('Language') }}:</dt><dd>{{ $work->languageName() }}</dd></div>
                                @endif
                                <div class="flex flex-wrap gap-x-2"><dt class="font-display text-[0.95rem] font-semibold">ISBN:</dt><dd class="font-mono text-[0.95rem]">{{ $work->isbn }}</dd></div>
                            </dl>
                            <p class="mt-2.5 text-sm text-ink-soft">{{ __('These details come with the ISBN and are the same for every copy of this book, so they cannot be changed here.') }}</p>
                        </div>
                    @endunless

                    @include('books.partials.fields', ['withWork' => $withWork, 'values' => [
                        'title' => $work->title,
                        'author' => $work->author,
                        'language' => (string) $work->language,
                        'condition' => $book->condition?->value,
                        'note' => (string) $book->note,
                    ]])

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-5">
                        <button type="submit" class="min-h-12 rounded-lg bg-stamp px-6 font-display text-base font-bold text-white hover:bg-stamp-dark">{{ __('Save changes') }}</button>
                        <a href="{{ route('books.show', $zbid) }}" class="self-center font-display text-[0.95rem] font-semibold text-stamp underline">{{ __('Cancel') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>
