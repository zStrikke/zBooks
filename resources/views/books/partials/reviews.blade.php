{{--
    Reseñas del ejemplar en la ficha (#221). Diseño: docs/diseno/v0.6.0 (reseñar, tu reseña).
    Firmadas «un lector» y con el mes, nunca el nombre ni la hora (ADR-0010); su autor ve «Tú»,
    cuánto hace y, los primeros minutos, el enlace para corregirla. Las borradas dejan su aviso.
    El formulario solo lo ve quien tiene el libro en su estantería (no uno retirado, #224) y aún no lo ha reseñado.
    Arriba, la media de la obra con las reseñas de todos sus ejemplares (#222).
--}}
@php
    use App\Http\Controllers\ReviewController;

    $viewer = auth()->user();
    $canReview = $isHolder && $book->isOnShelfOf($viewer) && $viewer->hasVerifiedEmail() && ! $reviews->contains(fn ($r) => $r->isBy($viewer));
    $flash = match (session('status')) {
        ReviewController::PUBLISHED => __('Review published.'),
        ReviewController::UPDATED => __('Review corrected.'),
        ReviewController::DELETED => __('Review deleted.'),
        default => null,
    };
@endphp

<section id="reviews" aria-labelledby="reviews-title" class="scroll-mt-6 overflow-hidden rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]">
    <div class="border-b-2 border-catalog-rule px-4 pb-2.5 pt-3.5 lg:px-5">
        <h2 id="reviews-title" class="text-lg font-extrabold lg:text-xl">{{ __('Reviews of this copy') }}</h2>
    </div>

    <div class="flex flex-wrap items-center gap-3 border-b border-[#e3dcc6] px-4 py-4 lg:px-5">
        @if ($rating)
            <span class="font-display text-[1.875rem] font-extrabold leading-none">{{ $rating->averageLabel() }}</span>
            <x-stars :rating="$rating->stars()" :label="$rating->averageLabel()" size="size-5" />
            <span class="text-[0.9375rem] text-ink-soft">
                {{ trans_choice(':count review of this work|:count reviews of this work', $rating->reviews) }}, {{ trans_choice('in :count copy|in :count copies', $rating->copies) }}
            </span>
        @else
            <p class="text-[0.9375rem] text-ink-soft">{{ __('There are no reviews of this work yet.') }}</p>
        @endif
    </div>

    @if ($flash)
        <p role="status" class="border-b border-[#e3dcc6] bg-[#e6f2ef] px-4 py-3 font-display font-semibold text-route lg:px-5">✓ {{ $flash }}</p>
    @endif

    @error('review')
        <p role="alert" class="border-b border-[#e3dcc6] bg-[#fbe9e6] px-4 py-3 font-display font-semibold text-[#8a3b32] lg:px-5">{{ $message }}</p>
    @enderror

    @if ($canReview)
        <form method="POST" action="{{ route('books.review.store', $zbid) }}" enctype="multipart/form-data" class="flex flex-col gap-3.5 border-b border-[#e3dcc6] bg-[#fbf6e8] px-4 py-4 lg:px-5" novalidate>
            @csrf
            <p class="text-[0.9375rem] text-ink-soft">{!! __('It is on your shelf: tell us what you thought of <strong>this copy</strong>. It will be signed «a reader».') !!}</p>
            @include('books.partials.review-fields', ['review' => null])
            @include('books.partials.photo-field', ['id' => 'review-photo', 'title' => __('Show us your copy'), 'help' => __('A photo of how it is: the cover, a dedication, a worn corner…')])
            <button type="submit" class="min-h-[3.25rem] rounded-lg bg-stamp px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-stamp-dark">{{ __('Publish review') }}</button>
        </form>
    @endif

    @foreach ($reviews as $review)
        @include('books.partials.review', ['review' => $review, 'mine' => $review->isBy($viewer)])
    @endforeach

    @if ($rating && $reviews->isEmpty() && ! $canReview)
        <p class="px-4 py-4 text-[0.9375rem] text-ink-soft lg:px-5">{{ __('This copy has no reviews yet.') }}</p>
    @endif
</section>
