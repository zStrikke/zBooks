{{-- Perfil (#16): solo lo ven el miembro y sus amigos (#93). Diseño: docs/diseno/v0.2.0. Cifras, nunca qué libros ni dónde vive (ADR-0010) --}}
<x-layouts::app :title="$user->username" :description="__(':username on zBooks: books registered, released and caught.', ['username' => $user->username])">
    <div class="mx-auto flex max-w-6xl flex-wrap items-start gap-12 lg:px-6 lg:py-14">
        <aside aria-label="{{ __('Member card') }}" class="flex w-full flex-col gap-4 lg:max-w-100 lg:flex-1 lg:basis-85">
            <x-member-card :user="$user" class="mx-5 mt-6 lg:mx-0 lg:mt-0" />

            <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-3 gap-2.5 px-5 lg:px-0">
                @foreach ([
                    ['value' => $stats->registered, 'label' => __('books registered'), 'color' => 'text-stamp'],
                    ['value' => $stats->released, 'label' => __('released'), 'color' => 'text-stamp'],
                    ['value' => $stats->caught, 'label' => __('caught'), 'color' => 'text-route'],
                ] as $figure)
                    <div class="flex flex-col gap-0.5 rounded-[10px] border border-line bg-white px-3 py-3.5 lg:px-3.5 lg:py-4">
                        <p class="font-display text-3xl font-extrabold lg:text-[2rem] {{ $figure['color'] }}">{{ $figure['value'] }}</p>
                        <p class="text-sm leading-tight text-ink-soft">{{ $figure['label'] }}</p>
                    </div>
                @endforeach
            </section>

            <p class="hidden text-sm leading-normal text-ink-soft lg:block">{{ __('For privacy, the profile shows numbers, never which books or where each member lives.') }}</p>
        </aside>

        <section class="flex min-w-0 flex-[999_1_32rem] flex-col gap-5 px-5 lg:px-0">
            {{-- Lo que han provocado sus libros (#270). Diseño: docs/diseno/v0.7.0 (perfil); la ficha apaisada llega con la #82 --}}
            <h2 class="text-[1.75rem] font-extrabold leading-tight tracking-tight">{{ $own ? __('What your books have brought about') : __('What their books have brought about') }}</h2>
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

            <h2 class="mt-5 text-[2rem] font-extrabold tracking-tight">{{ __('Blog') }}</h2>
            <div class="flex flex-col justify-center gap-3 rounded-[14px] border-2 border-dashed border-line-strong px-6 py-10 lg:min-h-90 lg:px-10 lg:py-12">
                <svg class="h-10 w-10 text-stamp" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5V5a2 2 0 0 1 2-2h12v18H6a2 2 0 0 1-2-1.5z"/><path d="M8 7h6M8 11h6"/></svg>
                <p class="font-display text-[1.375rem] font-bold">{{ __('Their blog will be here') }}</p>
                <p class="max-w-130 leading-normal text-ink-soft">{{ __('Each member will have a space to write about their reading and the books they set free. Coming in a future version.') }}</p>
            </div>
            <p class="pb-10 text-sm leading-normal text-ink-soft lg:hidden">{{ __('For privacy, the profile shows numbers, never which books or where each member lives.') }}</p>
        </section>
    </div>
</x-layouts::app>
