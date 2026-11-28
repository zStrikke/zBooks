{{--
    Corregir los datos de un libro (#110): el mismo formulario que registrar (diseño v0.3.0),
    con lo que hay ahora. El ZBID no se puede cambiar.
--}}
@php
    $obra = $book->work;
    $zbid = $book->code()->formatted();
@endphp

<x-layouts::app :title="__('Correct its details')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <p class="mb-2 font-display text-[0.95rem] text-tinta-suave">
            <a href="{{ route('books.index') }}" class="text-sello underline">{{ __('My books') }}</a> <span aria-hidden="true">›</span>
            <a href="{{ route('books.show', $zbid) }}" class="text-sello underline">{{ $obra->title }}</a> <span aria-hidden="true">›</span> {{ __('Correct its details') }}
        </p>
        <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Correct its details') }}</h1>
        <p class="mt-1.5 max-w-[38rem] text-tinta-suave lg:text-lg">{{ __('Fix whatever was wrong when you registered it. Its ZBID stays the same, so its label is still valid.') }}</p>

        <div class="mt-6 flex flex-col gap-6 lg:mt-8 lg:flex-row-reverse lg:items-start lg:gap-10">
            <aside class="lg:w-80 lg:shrink-0">
                <x-zbid-ticket :zbid="$zbid" :stub="__('copy')">
                    <span class="mt-1 self-end -rotate-3 rounded border-2 border-sello px-2 py-0.5 font-mono text-xs font-semibold text-sello">{{ __('It does not change') }}</span>
                </x-zbid-ticket>
            </aside>

            <form method="POST" action="{{ route('books.update', $zbid) }}" class="min-w-0 flex-1 rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]" novalidate>
                @csrf
                @method('PATCH')
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-ficha-raya px-5 pb-3 pt-4 lg:px-7">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Copy card') }}</span>
                    <span class="font-mono text-[0.8125rem] text-tinta-suave">ZBID {{ $zbid }}</span>
                </div>

                <div class="flex flex-col gap-5 px-5 py-5 lg:px-7 lg:py-6">
                    @if ($obra->isbn)
                        <p class="text-sm text-tinta-suave">ISBN <span class="font-mono">{{ $obra->isbn }}</span></p>
                    @endif

                    @include('books.partials.campos', ['valores' => [
                        'title' => $obra->title,
                        'author' => $obra->author,
                        'language' => (string) $obra->language,
                        'condition' => $book->condition?->value,
                        'note' => (string) $book->note,
                    ]])

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-5">
                        <button type="submit" class="min-h-12 rounded-lg bg-sello px-6 font-display text-base font-bold text-white hover:bg-sello-oscuro">{{ __('Save changes') }}</button>
                        <a href="{{ route('books.show', $zbid) }}" class="self-center font-display text-[0.95rem] font-semibold text-sello underline">{{ __('Cancel') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>
