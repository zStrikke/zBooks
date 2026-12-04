{{-- Lo que han provocado sus libros (#270): solo números, nunca qué libros ni dónde (ADR-0010) --}}
<section aria-labelledby="impact-title" class="flex flex-col gap-4">
    <h2 id="impact-title" class="text-[1.75rem] font-extrabold leading-tight tracking-tight">{{ $own ? __('What your books have brought about') : __('What their books have brought about') }}</h2>
    <div class="grid gap-3 sm:grid-cols-3">
        @foreach ([
            ['value' => $impact->readers, 'label' => $own ? trans_choice('reader your books have reached|readers your books have reached', $impact->readers) : trans_choice('reader their books have reached|readers their books have reached', $impact->readers), 'color' => 'text-stamp'],
            ['value' => $impact->kmLabel(), 'label' => __('travelled between them all'), 'color' => 'text-route'],
            ['value' => $impact->inCirculation, 'label' => trans_choice('still in circulation now|still in circulation now', $impact->inCirculation), 'color' => 'text-stamp'],
        ] as $figure)
            <div class="flex flex-col gap-1 rounded-[10px] border border-catalog-border bg-catalog px-4 py-4">
                <p class="font-display text-[2.25rem] font-extrabold leading-none {{ $figure['color'] }}">{{ $figure['value'] }}</p>
                <p class="leading-snug text-ink-soft">{{ $figure['label'] }}</p>
            </div>
        @endforeach
    </div>
</section>
