{{--
    Retirar un libro (#224): la confirmación. Diseño: docs/diseno/v0.6.0 (retirado y perdido).
    Solo para quien lo registró y lo tiene en su estantería.
--}}
@php
    $zbid = $book->code()->formatted();
@endphp

<x-layouts::app :title="__('Retire the book')">
    <div class="mx-auto max-w-xl px-4 py-6 sm:px-6 lg:py-10">
        <a href="{{ route('books.show', $zbid) }}" class="font-display text-[0.95rem] font-semibold text-stamp underline">← {{ $book->work->title }}</a>

        <section aria-labelledby="retire-title" class="mt-5 flex flex-col gap-3 rounded-[10px] border-2 border-brick bg-white p-5">
            <h1 id="retire-title" class="font-display text-xl font-extrabold">{{ __('Retire «:title» from zBooks?', ['title' => $book->work->title]) }}</h1>
            <p class="leading-relaxed">{{ __('Its journey, its journal and its reviews stay, and its journal ends here. It leaves your shelf and «Nearby books». You will have it in My books, under «Retired»: you can release it again whenever you like. And if someone found it, they could catch it.') }}</p>
            <form method="POST" action="{{ route('books.retire.store', $zbid) }}" class="flex flex-wrap gap-2.5">
                @csrf
                <button type="submit" class="inline-flex min-h-12 items-center rounded-lg bg-brick px-5 font-display font-bold text-white hover:opacity-90">{{ __('Yes, retire it') }}</button>
                <a href="{{ route('books.show', $zbid) }}" class="inline-flex min-h-12 items-center rounded-lg border-2 border-stamp bg-white px-5 font-display font-bold text-stamp">{{ __('Cancel') }}</a>
            </form>
        </section>
    </div>
</x-layouts::app>
