{{--
    Valoración de 1 a 5 en estrellas (#221). Solo para leer; para elegirla, partials/review-fields.
    `label`: lo que oye el lector de pantalla si no es el número de estrellas (la media «4,3», #222).
--}}
@props(['rating', 'size' => 'size-4', 'label' => null])

<span role="img" aria-label="{{ __(':rating out of 5', ['rating' => $label ?? $rating]) }}" {{ $attributes->class('inline-flex gap-0.5') }}>
    @for ($i = 1; $i <= 5; $i++)
        <svg class="{{ $size }}" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"
                  fill="{{ $i <= $rating ? '#e0b13a' : 'none' }}" stroke="#b08a2e" stroke-width="1.2"/>
        </svg>
    @endfor
</span>
