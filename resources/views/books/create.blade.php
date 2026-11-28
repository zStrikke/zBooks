{{--
    Registrar un libro (#108). Diseño: docs/diseno/v0.3.0 (registrar libro).
    «Buscar datos» (#111) rellena la ficha desde zBooks (si la obra ya existe, manda ella:
    ADR-0017) o desde Open Library. Sin JavaScript, el formulario funciona igual.
--}}
@php
    use App\Enums\BookCondition;

    $campo = 'h-12 w-full rounded-lg border-2 border-linea-fuerte bg-white px-3.5 font-display text-[1.0625rem] focus:border-sello focus:outline-none';
@endphp

<x-layouts::app :title="__('Register a book')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Register a book') }}</h1>
        <p class="mt-1.5 max-w-[38rem] text-tinta-suave lg:text-lg">{{ __('Fill in its card and we will give you its ZBID, the code that will travel with it all the way.') }}</p>

        <div class="mt-6 flex flex-col gap-6 lg:mt-8 lg:flex-row-reverse lg:items-start lg:gap-10"
             data-isbn-url="{{ route('books.isbn') }}"
             x-data="{
                estado: '',
                portada: null,
                bloqueado: false,
                rellenado: false,
                mensajes: @js([
                    'zbooks' => __('This book is already on zBooks: we will use its details, which are the same for every copy.'),
                    'found' => __('Found on Open Library. Check the details before registering it.'),
                    'not_found' => __('Open Library does not have this ISBN: fill in the details by hand.'),
                    'unavailable' => __('Open Library is not answering right now: fill in the details by hand.'),
                ]),
                mensaje: '',
                async buscar() {
                    const isbn = this.$refs.isbn.value.trim();
                    if (! isbn) { return; }
                    this.estado = 'buscando';
                    try {
                        const r = await fetch(this.$root.dataset.isbnUrl + '?isbn=' + encodeURIComponent(isbn), { headers: { Accept: 'application/json' } });
                        const datos = await r.json();
                        this.estado = datos.status;
                        this.mensaje = datos.message ?? this.mensajes[datos.status] ?? '';
                        if (datos.work) { this.rellenar(datos.work, datos.status === 'zbooks'); }
                    } catch (e) {
                        this.estado = 'unavailable';
                        this.mensaje = this.mensajes.unavailable;
                    }
                },
                rellenar(obra, bloquear) {
                    this.$refs.title.value = obra.title ?? '';
                    this.$refs.author.value = obra.author ?? '';
                    this.$refs.language.value = obra.language ?? '';
                    this.portada = obra.cover_url;
                    this.rellenado = true;
                    this.bloquear(bloquear);
                },
                bloquear(si) {
                    this.bloqueado = si;
                    this.$refs.title.readOnly = si;
                    this.$refs.author.readOnly = si;
                    this.$refs.language.classList.toggle('pointer-events-none', si);
                    this.$refs.language.setAttribute('aria-readonly', si);
                    [this.$refs.title, this.$refs.author, this.$refs.language].forEach((campo) => {
                        campo.classList.toggle('bg-papel-hondo', si);
                        campo.classList.toggle('bg-white', ! si);
                        campo.classList.toggle('text-tinta-suave', si);
                    });
                },
                {{-- Si el ISBN cambia, lo que rellenó la búsqueda ya no vale: se vacía --}}
                cambiaIsbn() {
                    if (this.bloqueado) { this.bloquear(false); }
                    if (this.rellenado) {
                        this.$refs.title.value = '';
                        this.$refs.author.value = '';
                        this.rellenado = false;
                    }
                    this.estado = '';
                    this.mensaje = '';
                    this.portada = null;
                },
             }">
            {{-- Así quedará: arriba en móvil, a la derecha en escritorio --}}
            <aside class="flex flex-col gap-5 lg:w-80 lg:shrink-0">
                <h2 class="hidden text-xl font-extrabold lg:block">{{ __('How it will look') }}</h2>
                <x-zbid-ticket :stub="__('zBooks · copy')">
                    <span class="mt-1 self-end -rotate-3 rounded border-2 border-sello px-2 py-0.5 font-mono text-xs font-semibold text-sello">{{ __('Assigned on registering') }}</span>
                </x-zbid-ticket>
                <template x-if="portada">
                    <img :src="portada" alt="{{ __('Cover from Open Library') }}" referrerpolicy="no-referrer" class="mx-auto h-44 w-auto rounded-sm shadow-[0_10px_20px_-12px_rgba(23,32,43,.6)] lg:h-56">
                </template>
                <div class="hidden lg:block">
                    <h3 class="mb-2 text-[1.0625rem] font-bold">{{ __('Next') }}</h3>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>{{ __('Download and print its label.') }}</li>
                        <li>{{ __('Stick it inside the cover.') }}</li>
                        <li>{{ __('Release it whenever you want') }} <span class="text-tinta-suave">({{ __('coming in version :version', ['version' => '0.4.0']) }})</span>.</li>
                    </ol>
                </div>
            </aside>

            <form method="POST" action="{{ route('books.store') }}" class="min-w-0 flex-1 rounded-md border border-ficha-borde bg-ficha shadow-[0_1px_0_#e9e2cc]" novalidate>
                @csrf
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-ficha-raya px-5 pb-3 pt-4 lg:px-7">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Copy registration card') }}</span>
                </div>

                <div class="flex flex-col gap-5 px-5 py-5 lg:px-7 lg:py-6">
                    <div class="flex flex-col gap-1.5">
                        <label for="isbn" class="text-[0.95rem] font-semibold">{{ __('ISBN') }} <span class="font-normal text-tinta-suave">({{ __('optional') }})</span></label>
                        <div class="flex gap-2.5 lg:max-w-md">
                            <input id="isbn" name="isbn" type="text" inputmode="numeric" autocomplete="off" value="{{ old('isbn') }}" placeholder="978-…" x-ref="isbn"
                                   @input="cambiaIsbn()" @keydown.enter.prevent="buscar()"
                                   aria-describedby="isbn-ayuda isbn-estado @error('isbn') isbn-error @enderror" @error('isbn') aria-invalid="true" @enderror
                                   class="{{ $campo }} min-w-0 flex-1 font-mono">
                            <button type="button" @click="buscar()" :disabled="estado === 'buscando'" x-cloak x-show="true"
                                    class="min-h-12 shrink-0 whitespace-nowrap rounded-lg border-2 border-tinta px-4 font-display text-[0.95rem] font-bold hover:bg-white disabled:opacity-60">
                                <span x-show="estado !== 'buscando'">{{ __('Find details') }}</span>
                                <span x-show="estado === 'buscando'" x-cloak>{{ __('Searching…') }}</span>
                            </button>
                        </div>
                        <p id="isbn-ayuda" class="text-sm text-tinta-suave">{{ __('You will find it on the back cover, next to the barcode. With it we fill in the rest from Open Library.') }}</p>
                        <p id="isbn-estado" role="status" aria-live="polite" x-show="mensaje && estado !== 'buscando'" x-cloak x-text="mensaje"
                           :class="{ 'text-ruta': estado === 'found' || estado === 'zbooks', 'text-tinta-suave': estado === 'not_found' || estado === 'unavailable', 'text-error': estado === 'invalid' }"
                           class="text-sm font-semibold"></p>
                        @error('isbn') <p id="isbn-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    @include('books.partials.campos', ['valores' => ['title' => '', 'author' => '', 'language' => 'es', 'condition' => BookCondition::Good->value, 'note' => '']])

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-5">
                        <button type="submit" class="min-h-12 rounded-lg bg-sello px-6 font-display text-base font-bold text-white hover:bg-sello-oscuro">{{ __('Register and get its ZBID') }}</button>
                        <a href="{{ route('home') }}" class="self-center font-display text-[0.95rem] font-semibold text-sello underline">{{ __('Cancel') }}</a>
                    </div>
                </div>
            </form>
        </div>
        <p class="mt-5 text-tinta-suave lg:hidden">{{ __('Next you will be able to download its label to stick it inside the cover.') }}</p>
    </div>
</x-layouts::app>
