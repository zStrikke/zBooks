{{--
    Capturar un libro (#130), también sin cuenta (#131). Diseño: docs/diseno/v0.4.0
    (capturar con y sin cuenta). Sin cuenta lleva el antispam: campo trampa y tiempo mínimo.
    Primero «¿Qué haces con él?» y después un solo «dónde» (#145): si se lo queda, dónde lo
    encontró (opcional: ciudad, punto o nada); si ya lo ha dejado, dónde (punto exacto y
    obligatorio). Contar además dónde lo encontró al dejarlo queda para más adelante.
--}}
@php
    use App\Actions\Books\CaptureBook;
    use App\Actions\Books\ReleaseBook;
    use App\Books\GuestCaptureGuard;

    $invitado = auth()->guest();

    $obra = $book->work;
    $zbid = $book->code()->formatted();
    $campo = 'h-12 w-full rounded-lg border-2 border-linea-fuerte bg-white px-3.5 font-display text-[1.0625rem] focus:border-sello focus:outline-none';
    $chip = 'flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-linea bg-white px-3.5 font-display text-[0.9375rem] font-semibold has-[:checked]:border-sello has-[:checked]:bg-[#f1eefb] has-[:checked]:text-sello-oscuro';
    $opcion = 'flex flex-1 basis-60 cursor-pointer items-start gap-3 rounded-[10px] border-2 border-linea bg-white p-4 has-[:checked]:border-sello has-[:checked]:bg-[#f6f4fd]';
    $donde = old('found', 'none');
    $resultado = old('outcome', 'keep');
@endphp

<x-layouts::app :title="__('I have found it')">
    <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-6 sm:px-6 lg:flex-row lg:items-start lg:gap-12 lg:py-10">
        <aside class="flex flex-col gap-5 lg:w-80 lg:shrink-0">
            <x-zbid-ticket :zbid="$zbid" :label="__('You have found the ZBID')" :stub="__('copy')" />
            <div class="flex items-center gap-4">
                @if ($obra->cover_url)
                    <img src="{{ $obra->cover_url }}" alt="" referrerpolicy="no-referrer" class="h-[122px] w-auto rounded-sm object-cover">
                @else
                    <span aria-hidden="true" class="h-[122px] w-[84px] shrink-0 rounded-l-sm rounded-r-md bg-tela shadow-[inset_5px_0_0_#18302a]"></span>
                @endif
                <div>
                    <p class="font-serif text-xl font-semibold leading-tight">{{ $obra->title }}</p>
                    <p class="italic text-tinta-suave">{{ $obra->author }}</p>
                </div>
            </div>
            <section aria-labelledby="viaje" class="hidden overflow-hidden rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc] lg:block">
                <h2 id="viaje" class="border-b-2 border-ficha-raya px-4 pb-2 pt-3 text-[1.0625rem] font-extrabold">{{ __('Its journey so far') }}</h2>
                <ol>
                    @foreach ($entries as $entrada)
                        <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 border-b border-[#e3dcc6] px-4 py-3 text-[0.95rem] last:border-b-0">
                            <span class="-rotate-2 whitespace-nowrap rounded border-2 border-sello px-1.5 py-px font-mono text-[0.6875rem] font-semibold text-sello">{{ $entrada->moment()->label() }}</span>
                            <span>{{ $entrada->type->label() }}@if ($entrada->place_name) <span class="text-tinta-suave">· {{ $entrada->place_name }}</span>@endif</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col gap-5">
            <div>
                <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('You have found it!') }}</h1>
                <p class="mt-1.5 text-tinta-suave lg:text-lg">{{ $invitado ? __('Tell it in its journal. No need to sign up.') : __('Tell it in its journal so its journey goes on.') }}</p>
            </div>

            @if ($invitado)
                <p class="rounded-lg bg-papel-hondo px-4 py-3">{{ __('Have you got an account?') }} <a href="{{ route('login') }}" class="font-semibold text-sello underline">{{ __('Log in now') }}</a> {{ __('and the catch will be yours.') }}</p>
            @endif

            @error('book') <p role="alert" class="rounded-lg border border-error/30 bg-error/5 px-4 py-3 font-semibold text-error">{{ $message }}</p> @enderror

            <form method="POST" action="{{ route('books.catch.store', $zbid) }}" x-data="{ donde: @js($donde), resultado: @js($resultado) }"
                  x-init="$watch('resultado', (r) => { if (r === 'left') donde = 'none' })"
                  class="relative rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]" novalidate>
                @csrf
                @if ($invitado)
                    {{-- Antispam (#131): una persona no ve este campo; un bot lo rellena --}}
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="{{ GuestCaptureGuard::HONEYPOT }}">{{ __('Leave this field empty') }}</label>
                        <input id="{{ GuestCaptureGuard::HONEYPOT }}" name="{{ GuestCaptureGuard::HONEYPOT }}" tabindex="-1" autocomplete="off">
                    </div>
                    <input type="hidden" name="{{ GuestCaptureGuard::STARTED }}" value="{{ GuestCaptureGuard::startedToken() }}">
                @endif
                <div class="border-b-2 border-ficha-raya px-5 pb-2.5 pt-4 lg:px-6">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Catch card') }}</span>
                </div>
                <div class="flex flex-col gap-6 px-5 py-5 lg:px-6 lg:py-6">
                    <div class="flex flex-col gap-1.5" x-data="{ n: {{ mb_strlen((string) old('comment', '')) }} }">
                        <label for="comment" class="font-display text-[0.95rem] font-bold">{{ __('Tell it in the journal') }}</label>
                        <textarea id="comment" name="comment" rows="3" maxlength="{{ CaptureBook::COMMENT_MAX }}" @input="n = $el.value.length"
                                  aria-describedby="comment-ayuda @error('comment') comment-error @enderror" @error('comment') aria-invalid="true" @enderror
                                  class="{{ $campo }} h-auto py-2.5 leading-normal">{{ old('comment') }}</textarea>
                        <p id="comment-ayuda" class="flex justify-between gap-3 text-sm text-tinta-suave"><span>{{ __('No links.') }}</span><span><span x-text="n">{{ mb_strlen((string) old('comment', '')) }}</span> / {{ CaptureBook::COMMENT_MAX }}</span></p>
                        @error('comment') <p id="comment-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    <fieldset class="flex flex-col gap-3">
                        <legend class="mb-2 font-display text-[0.95rem] font-bold">{{ __('What do you do with it?') }}</legend>
                        <div class="flex flex-wrap gap-3">
                            <label class="{{ $opcion }}">
                                <input type="radio" name="outcome" value="keep" x-model="resultado" @checked($resultado === 'keep') class="mt-1 size-5 shrink-0 accent-sello">
                                <span><span class="block font-display font-bold">{{ __('I keep it to read it') }}</span><span class="mt-0.5 block text-sm text-tinta-suave">{{ $invitado ? __('When you finish it, leave it in a public place and come back to tell it here.') : __('It goes to your shelf. When you finish it, release it from its page.') }}</span></span>
                            </label>
                            <label class="{{ $opcion }}">
                                <input type="radio" name="outcome" value="left" x-model="resultado" @checked($resultado === 'left') class="mt-1 size-5 shrink-0 accent-sello">
                                <span><span class="block font-display font-bold">{{ __('I have already left it somewhere else') }}</span><span class="mt-0.5 block text-sm text-tinta-suave">{{ __('Mark where, so someone else can find it.') }}</span></span>
                            </label>
                        </div>
                    </fieldset>
                    <template x-if="resultado === 'left'">
                        <section aria-labelledby="dejado-titulo" class="flex flex-col gap-3 border-l-[3px] border-sello bg-[#f6f4fd] p-4">
                            <h3 id="dejado-titulo" class="font-display text-[0.95rem] font-bold">{{ __('Where have you left it?') }}</h3>
                            <p class="-mt-1.5 text-sm text-tinta-suave">{{ __('Mark the exact spot, or as close as you can, so someone else can find it.') }}</p>
                            @include('books.partials.aviso-sitio-publico')
                            @include('books.partials.mapa-punto', ['prefijo' => 'left_', 'id' => 'dejado', 'etiquetaMapa' => __('Map: tap where you left the book')])
                            <div class="flex flex-col gap-1.5">
                                <label for="left_place" class="font-display text-[0.95rem] font-bold">{{ __('Name of the place') }}</label>
                                <input id="left_place" name="left_place" value="{{ old('left_place') }}" maxlength="{{ ReleaseBook::PLACE_MAX }}" class="{{ $campo }}">
                                @error('left_place') <p class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                            </div>
                        </section>
                    </template>

                    {{-- Dónde lo encontró: solo con «me lo quedo» (#145). Contarlo también al dejarlo: #147 --}}
                    <div x-show="resultado === 'keep'" @style(['display: none' => $resultado === 'left'])>
                    <fieldset class="flex flex-col gap-3">
                        <legend class="mb-2 font-display text-[0.95rem] font-bold">{{ __('Where did you find it?') }} <span class="font-normal text-tinta-suave">({{ __('optional') }})</span></legend>
                        <div class="flex flex-wrap gap-2">
                            <label class="{{ $chip }}"><input type="radio" name="found" value="city" x-model="donde" @checked($donde === 'city') class="accent-sello">{{ __('City or town') }}</label>
                            <label class="{{ $chip }}"><input type="radio" name="found" value="point" x-model="donde" @checked($donde === 'point') class="accent-sello">{{ __('A spot on the map') }}</label>
                            <label class="{{ $chip }}"><input type="radio" name="found" value="none" x-model="donde" @checked($donde === 'none') class="accent-sello">{{ __('Rather not say') }}</label>
                        </div>

                        <template x-if="donde === 'city'">
                            <div x-data="ciudadBuscador(@js([
                                    'nombre' => old('found') === 'city' ? old('found_place') : null,
                                    'lat' => old('found') === 'city' && is_numeric(old('found_latitude')) ? (float) old('found_latitude') : null,
                                    'lon' => old('found') === 'city' && is_numeric(old('found_longitude')) ? (float) old('found_longitude') : null,
                                    'url' => route('places.cities'),
                                    'teselas' => config('zbooks.map.tiles'),
                                    'atribucion' => config('zbooks.map.attribution'),
                                    'radioCiudad' => App\Books\CityArea::RADIUS_M,
                                    'textos' => [
                                        'sinResultados' => __('No towns found with that name.'),
                                        'error' => __('The search is not available right now. Try again later or choose another option.'),
                                    ],
                                 ]))" class="relative flex max-w-md flex-col gap-1.5">
                                <label for="found-ciudad" class="sr-only">{{ __('City or town') }}</label>
                                <input id="found-ciudad" type="search" x-model="consulta" autocomplete="off" @keydown.enter.prevent
                                       placeholder="{{ __('Start typing the city or town') }}" class="{{ $campo }}">
                                <input type="hidden" name="found_place" :value="nombre">
                                <input type="hidden" name="found_latitude" :value="lat">
                                <input type="hidden" name="found_longitude" :value="lon">
                                <ul x-show="resultados.length" x-cloak class="absolute inset-x-0 top-12 z-[1000] overflow-hidden rounded-b-lg border-2 border-t-0 border-sello bg-white">
                                    <template x-for="lugar in resultados" :key="lugar.label">
                                        <li><button type="button" @click="elegir(lugar)" x-text="lugar.label" class="block w-full px-3.5 py-2.5 text-left leading-snug hover:bg-papel focus:bg-papel"></button></li>
                                    </template>
                                </ul>
                                <p x-show="aviso" x-text="aviso" x-cloak role="status" class="text-sm font-semibold text-error"></p>
                                <div x-show="lat !== null" x-cloak class="overflow-hidden rounded-lg border-2 border-linea-fuerte">
                                    <div x-ref="mapa" class="h-44" role="img" :aria-label="@js(__('Map of')) + ' ' + nombre"></div>
                                </div>
                                <p class="text-sm text-tinta-suave">{{ __('Only the city is saved, not where you were.') }}</p>
                            </div>
                        </template>

                        <template x-if="donde === 'point'">
                            <div class="flex flex-col gap-3 border-l-[3px] border-sello bg-[#f6f4fd] p-4">
                                @include('books.partials.aviso-sitio-publico')
                                @include('books.partials.mapa-punto', ['prefijo' => 'found_', 'id' => 'encontrado', 'etiquetaMapa' => __('Map: tap where you found the book')])
                                <div class="flex flex-col gap-1.5">
                                    <label for="found_place" class="font-display text-[0.95rem] font-bold">{{ __('Name of the place') }}</label>
                                    <input id="found_place" name="found_place" value="{{ old('found') === 'point' ? old('found_place') : '' }}" maxlength="{{ ReleaseBook::PLACE_MAX }}" class="{{ $campo }}">
                                </div>
                            </div>
                        </template>
                        @error('found_place') <p class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                        @if ($errors->has('found_latitude') && ! $errors->has('found_place'))
                            <p class="text-sm font-semibold text-error">{{ __('Choose a town from the list or mark the spot on the map.') }}</p>
                        @endif
                    </fieldset>
                    </div>

                    @if ($invitado)
                        {{-- Reclamarla después (#132): solo si se lo queda. El email se usa para enviar el enlace y no se guarda --}}
                        <div x-show="resultado === 'keep'" @style(['display: none' => $resultado === 'left']) class="flex max-w-md flex-col gap-1.5">
                            <label for="email" class="font-display text-[0.95rem] font-bold">{{ __('Your email') }} <span class="font-normal text-tinta-suave">({{ __('optional') }})</span></label>
                            <input id="email" name="email" type="email" :disabled="resultado !== 'keep'" autocomplete="email" value="{{ old('email') }}" placeholder="{{ __('you@email.com') }}"
                                   aria-describedby="email-ayuda @error('email') email-error @enderror" @error('email') aria-invalid="true" @enderror class="{{ $campo }}">
                            <p id="email-ayuda" class="text-sm text-tinta-suave">{{ __('We send you a link to keep this catch if you ever create an account. We do not keep your email.') }}</p>
                            @error('email') <p id="email-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-5">
                        <button type="submit" class="min-h-[3.25rem] rounded-lg bg-sello px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-sello-oscuro">{{ $invitado ? __('Tell it without an account') : __('Catch the book') }}</button>
                        <p class="text-sm text-tinta-suave">{{ $invitado ? __('In its journal you will appear as «a guest».') : __('In its journal you will appear as «a member».') }}</p>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>
