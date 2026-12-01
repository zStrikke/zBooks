{{--
    Campos de una reseña (#221): valoración con estrellas y el texto. Las estrellas son
    radios accesibles; las que quedan a la izquierda de la elegida se pintan con CSS
    (.star-rating en app.css), sin JavaScript.
--}}
@php
    $rating = (int) old('rating', $review?->rating);
    $body = old('body', $review?->body);
@endphp

<fieldset>
    <legend class="mb-1 font-display text-[0.9375rem] font-bold">{{ __('Your rating') }}</legend>
    <div class="star-rating flex">
        @for ($i = 1; $i <= 5; $i++)
            <label class="inline-flex size-11 cursor-pointer items-center justify-center">
                <input type="radio" name="rating" value="{{ $i }}" class="peer sr-only" @checked($rating === $i) required>
                <span class="sr-only">{{ __(':rating out of 5', ['rating' => $i]) }}</span>
                <svg class="size-[30px] rounded peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-stamp" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z" stroke="#b08a2e" stroke-width="1.2"/>
                </svg>
            </label>
        @endfor
    </div>
    @error('rating')
        <p class="mt-1 text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</fieldset>

<div class="flex flex-col gap-1.5">
    <label for="review-body" class="font-display text-[0.9375rem] font-bold">{{ __('Your review') }}</label>
    <textarea id="review-body" name="body" rows="4" required minlength="{{ App\Models\Review::BODY_MIN }}" maxlength="{{ App\Models\Review::BODY_MAX }}"
              aria-describedby="review-body-help" @error('body') aria-invalid="true" @enderror
              class="w-full rounded-md border border-line-strong bg-white px-3 py-2.5 font-serif text-base">{{ $body }}</textarea>
    <span id="review-body-help" class="text-sm text-ink-soft">{{ __('At least :min characters. You can correct it for :minutes minutes.', ['min' => App\Models\Review::BODY_MIN, 'minutes' => App\Models\Review::EDIT_MINUTES]) }}</span>
    @error('body')
        <p class="text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</div>
