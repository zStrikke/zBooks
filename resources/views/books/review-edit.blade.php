{{--
    Corregir mi reseña (#221): solo en los minutos siguientes a escribirla.
    Mismos campos que el formulario de la ficha (partials/review-fields).
--}}
@php
    $work = $book->work;
    $zbid = $book->code()->formatted();
@endphp

<x-layouts::app :title="__('Correct your review')">
    <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6 lg:py-10">
        <p class="mb-2 font-display text-[0.95rem] text-ink-soft">
            <a href="{{ route('books.show', $zbid) }}" class="text-stamp underline">{{ $work->title }}</a> <span aria-hidden="true">›</span> {{ __('Correct your review') }}
        </p>
        <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Correct your review') }}</h1>
        <p class="mt-1.5 text-ink-soft lg:text-lg">{{ trans_choice('You have :count minute left to correct it.|You have :count minutes left to correct it.', $review->minutesLeftToEdit(), ['count' => $review->minutesLeftToEdit()]) }}</p>

        <form method="POST" action="{{ route('books.review.update', $zbid) }}" class="mt-6 flex flex-col gap-4 rounded-md border border-catalog-border bg-catalog px-5 py-5 shadow-[0_1px_0_#e9e2cc] lg:px-7" novalidate>
            @csrf
            @method('PATCH')
            @include('books.partials.review-fields', ['review' => $review])
            <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-5">
                <button type="submit" class="min-h-12 rounded-lg bg-stamp px-6 font-display text-base font-bold text-white hover:bg-stamp-dark">{{ __('Save changes') }}</button>
                <a href="{{ route('books.show', $zbid) }}#reviews" class="self-center font-display text-[0.95rem] font-semibold text-stamp underline">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</x-layouts::app>
