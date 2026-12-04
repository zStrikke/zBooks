{{--
    Perfil (#16, #82): solo lo ven el miembro y sus amigos (#93). Diseño: docs/diseno/v0.7.0
    (perfil, anverso y reverso). La ficha de socio apaisada gira para enseñar el registro de
    insignias; debajo, lo que han provocado sus libros, su nivel y la vitrina. Cifras, nunca qué
    libros ni dónde (ADR-0010); los puntos, solo para su dueño.
--}}
<x-layouts::app :title="$user->username" :description="__(':username on zBooks: level, badges and what their books have brought about.', ['username' => $user->username])">
    <h1 class="sr-only">{{ $user->username }}</h1>
    <div class="mx-auto grid max-w-310 gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[minmax(0,37.5rem)_minmax(0,1fr)] lg:gap-x-10 lg:gap-y-8 lg:px-8 lg:py-11">
        <div class="flex flex-col gap-4 lg:col-start-1 lg:row-start-1">
            @include('profile.partials.card')

            {{-- Sus cifras (#16): lo que ha hecho él; debajo, lo que han provocado sus libros (#270) --}}
            <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-3 gap-2.5">
                @foreach ([
                    ['value' => $stats->registered, 'label' => __('books registered'), 'color' => 'text-stamp'],
                    ['value' => $stats->released, 'label' => __('released'), 'color' => 'text-stamp'],
                    ['value' => $stats->caught, 'label' => __('caught'), 'color' => 'text-route'],
                ] as $figure)
                    <div class="flex flex-col gap-0.5 rounded-[10px] border border-line bg-white px-3 py-3 lg:px-3.5">
                        <p class="font-display text-2xl font-extrabold lg:text-[1.75rem] {{ $figure['color'] }}">{{ $figure['value'] }}</p>
                        <p class="text-sm leading-tight text-ink-soft">{{ $figure['label'] }}</p>
                    </div>
                @endforeach
            </section>
        </div>

        <div class="order-2 lg:order-none lg:col-start-2 lg:row-start-1">
            @include('profile.partials.level')
        </div>

        {{-- En escritorio, una fila con lo que han provocado sus libros y, al lado, a cuántos han ayudado sus
             reseñas y la nota; en móvil, cada cosa en el orden de la maqueta (contents) --}}
        <div class="contents lg:col-span-2 lg:row-start-2 lg:grid lg:grid-cols-[minmax(0,1fr)_21rem] lg:content-start lg:gap-x-10 lg:gap-y-4">
            <div class="order-1 lg:order-none lg:row-span-2">
                @include('profile.partials.impact')
            </div>

            @if ($own && $impact->helped > 0)
                {{-- «Me ha servido» en sus reseñas (#271), solo para su dueño: a otra persona le serviría
                     para averiguar quién escribió una reseña firmada «Un lector» (ADR-0010) --}}
                <p class="order-1 flex items-center gap-3 rounded-[10px] border border-catalog-border bg-catalog px-4 py-3.5 lg:order-none lg:col-start-2 lg:mt-14">
                    <svg class="size-5.5 shrink-0 text-route" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v11H3V10z"/><path d="M7 10l4-8a3 3 0 0 1 3 3v4h6a2 2 0 0 1 2 2.3l-1.4 8A2 2 0 0 1 18.6 21H7"/></svg>
                    <span>{{ trans_choice('Your reviews have helped :count person.|Your reviews have helped :count people.', $impact->helped) }}</span>
                </p>
            @endif

            <p @class(['order-4 flex gap-3 text-[0.9375rem] leading-normal text-ink-soft lg:order-none lg:col-start-2', 'lg:mt-14' => ! $own || $impact->helped === 0])>
                <svg class="mt-1 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                <span>{{ $own ? __('Only you see your points. Your friends will see your level, your badges and what your books have brought about, never which ones or where.') : __('For privacy, the profile shows numbers, never which books or where each member lives.') }}</span>
            </p>
        </div>

        <div class="order-3 lg:order-none lg:col-span-2 lg:row-start-3">
            @include('profile.partials.badges')
        </div>
    </div>
</x-layouts::app>
