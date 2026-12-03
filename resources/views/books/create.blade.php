{{--
    Registrar un libro (#108). Diseño: docs/diseno/v0.3.0 (registrar libro).
    «Buscar datos» (#111) rellena la ficha desde zBooks (si la obra ya existe) o desde Open
    Library, y la bloquea: el ISBN manda (ADR-0017). Sin JavaScript, el formulario funciona igual.
--}}
@php
    use App\Enums\BookCondition;

    $inputClass = 'h-12 w-full rounded-lg border-2 border-line-strong bg-white px-3.5 font-display text-[1.0625rem] focus:border-stamp focus:outline-none';
@endphp

<x-layouts::app :title="__('Register a book')">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <h1 class="text-[1.875rem] font-extrabold leading-tight tracking-tight lg:text-[2.5rem]">{{ __('Register a book') }}</h1>
        <p class="mt-1.5 max-w-[38rem] text-ink-soft lg:text-lg">{{ __('Fill in its card and we will give you its ZBID, the code that will travel with it all the way.') }}</p>

        <div class="mt-6 flex flex-col gap-6 lg:mt-8 lg:flex-row-reverse lg:items-start lg:gap-10"
             data-isbn-url="{{ route('books.isbn') }}"
             x-data="{
                status: '',
                cover: null,
                isLocked: false,
                isFilled: false,
                messages: @js([
                    'zbooks' => __('This book is already on zBooks: we will use its details, which are the same for every copy.'),
                    'found' => __('Found on Open Library: we will use its details.'),
                    'not_found' => __('Open Library does not have this ISBN: fill in the details by hand.'),
                    'unavailable' => __('Open Library is not answering right now: fill in the details by hand.'),
                ]),
                message: '',
                async search() {
                    const isbn = this.$refs.isbn.value.trim();
                    if (! isbn) { return; }
                    this.status = 'searching';
                    try {
                        const r = await fetch(this.$root.dataset.isbnUrl + '?isbn=' + encodeURIComponent(isbn), { headers: { Accept: 'application/json' } });
                        const data = await r.json();
                        this.status = data.status;
                        this.message = data.message ?? this.messages[data.status] ?? '';
                        if (data.work) { this.fill(data.work, true); }
                    } catch (e) {
                        this.status = 'unavailable';
                        this.message = this.messages.unavailable;
                    }
                },
                fill(work, shouldLock) {
                    this.$refs.title.value = work.title ?? '';
                    this.$refs.author.value = work.author ?? '';
                    this.$refs.language.value = work.language ?? '';
                    this.cover = work.cover_url;
                    this.isFilled = true;
                    this.lock(shouldLock);
                },
                lock(locked) {
                    this.isLocked = locked;
                    this.$refs.title.readOnly = locked;
                    this.$refs.author.readOnly = locked;
                    this.$refs.language.classList.toggle('pointer-events-none', locked);
                    this.$refs.language.setAttribute('aria-readonly', locked);
                    [this.$refs.title, this.$refs.author, this.$refs.language].forEach((field) => {
                        field.classList.toggle('bg-paper-deep', locked);
                        field.classList.toggle('bg-white', ! locked);
                        field.classList.toggle('text-ink-soft', locked);
                    });
                },
                {{-- Si el ISBN cambia, lo que rellenó la búsqueda ya no vale: se vacía --}}
                isbnChanged() {
                    if (this.isLocked) { this.lock(false); }
                    if (this.isFilled) {
                        this.$refs.title.value = '';
                        this.$refs.author.value = '';
                        this.isFilled = false;
                    }
                    this.status = '';
                    this.message = '';
                    this.cover = null;
                },
             }">
            {{-- Así quedará: arriba en móvil, a la derecha en escritorio --}}
            <aside class="flex flex-col gap-5 lg:w-80 lg:shrink-0">
                <h2 class="hidden text-xl font-extrabold lg:block">{{ __('How it will look') }}</h2>
                <x-zbid-ticket :stub="__('zBooks · copy')">
                    <span class="mt-1 self-end -rotate-3 rounded border-2 border-stamp px-2 py-0.5 font-mono text-xs font-semibold text-stamp">{{ __('Assigned on registering') }}</span>
                </x-zbid-ticket>
                <template x-if="cover">
                    <img :src="cover" alt="{{ __('Cover from Open Library') }}" referrerpolicy="no-referrer" class="mx-auto h-44 w-auto rounded-sm shadow-[0_10px_20px_-12px_rgba(23,32,43,.6)] lg:h-56">
                </template>
                <div class="hidden lg:block">
                    <h3 class="mb-2 text-[1.0625rem] font-bold">{{ __('Next') }}</h3>
                    <ol class="list-decimal space-y-1 pl-5">
                        <li>{{ __('Download and print its label.') }}</li>
                        <li>{{ __('Stick it inside the cover.') }}</li>
                        <li>{{ __('Release it whenever you want') }}.</li>
                    </ol>
                </div>
            </aside>

            <form method="POST" action="{{ route('books.store') }}" class="min-w-0 flex-1 rounded-md border border-catalog-border bg-catalog shadow-[0_1px_0_#e9e2cc]" novalidate>
                @csrf
                <div class="flex items-baseline justify-between gap-4 border-b-2 border-catalog-rule px-5 pb-3 pt-4 lg:px-7">
                    <span class="font-display text-[1.0625rem] font-bold">{{ __('Copy registration card') }}</span>
                </div>

                <div class="flex flex-col gap-5 px-5 py-5 lg:px-7 lg:py-6">
                    <div class="flex flex-col gap-1.5">
                        <label for="isbn" class="text-[0.95rem] font-semibold">{{ __('ISBN') }} <span class="font-normal text-ink-soft">({{ __('optional') }})</span></label>
                        <div class="flex gap-2.5 lg:max-w-md">
                            <input id="isbn" name="isbn" type="text" inputmode="numeric" autocomplete="off" value="{{ old('isbn') }}" placeholder="978-…" x-ref="isbn"
                                   @input="isbnChanged()" @keydown.enter.prevent="search()"
                                   aria-describedby="isbn-help isbn-status @error('isbn') isbn-error @enderror" @error('isbn') aria-invalid="true" @enderror
                                   class="{{ $inputClass }} min-w-0 flex-1 font-mono">
                            <button type="button" @click="search()" :disabled="status === 'searching'" x-cloak x-show="true"
                                    class="min-h-12 shrink-0 whitespace-nowrap rounded-lg border-2 border-ink px-4 font-display text-[0.95rem] font-bold hover:bg-white disabled:opacity-60">
                                <span x-show="status !== 'searching'">{{ __('Find details') }}</span>
                                <span x-show="status === 'searching'" x-cloak>{{ __('Searching…') }}</span>
                            </button>
                        </div>
                        <p id="isbn-help" class="text-sm text-ink-soft">{{ __('You will find it on the back cover, next to the barcode. With it we fill in the rest from Open Library.') }}</p>
                        <p id="isbn-status" role="status" aria-live="polite" x-show="message && status !== 'searching'" x-cloak x-text="message"
                           :class="{ 'text-route': status === 'found' || status === 'zbooks', 'text-ink-soft': status === 'not_found' || status === 'unavailable', 'text-error': status === 'invalid' }"
                           class="text-sm font-semibold"></p>
                        @error('isbn') <p id="isbn-error" class="text-sm font-semibold text-error">{{ $message }}</p> @enderror
                    </div>

                    @include('books.partials.fields', ['values' => ['title' => '', 'author' => '', 'language' => 'es', 'condition' => BookCondition::Good->value, 'note' => '']])

                    {{-- Tope de libros al día (#265): cuántos te quedan o, al llegar, que vuelvas mañana --}}
                    @if ($registeredToday >= $dailyLimit || $errors->has('daily_limit'))
                        <div role="alert" class="flex items-start gap-3 rounded-lg border-2 border-brick bg-[#fbeeec] px-4 py-3.5 text-[#5e241e] sm:max-w-md">
                            <svg class="mt-0.5 size-5.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            <div>
                                <p class="font-display text-[1.0625rem] font-extrabold">{{ trans_choice('You can register up to :count book a day.|You can register up to :count books a day.', $dailyLimit) }}</p>
                                <p class="mt-1 text-[0.95rem] leading-normal">{{ $errors->has('daily_limit')
                                    ? __('You have registered :count today. Come back tomorrow: what you have written stays here.', ['count' => $registeredToday])
                                    : __('You have registered :count today. Come back tomorrow.', ['count' => $registeredToday]) }}</p>
                            </div>
                        </div>
                    @elseif ($registeredToday > 0)
                        <p class="flex items-center gap-2 text-[0.95rem] text-ink-soft">
                            <svg class="size-4.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                            {{ trans_choice('Today you can register :count more book.|Today you can register :count more books.', $dailyLimit - $registeredToday) }}
                        </p>
                    @endif

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:gap-5">
                        <button type="submit" class="min-h-12 rounded-lg bg-stamp px-6 font-display text-base font-bold text-white hover:bg-stamp-dark">{{ __('Register and get its ZBID') }}</button>
                        <a href="{{ route('home') }}" class="self-center font-display text-[0.95rem] font-semibold text-stamp underline">{{ __('Cancel') }}</a>
                    </div>
                </div>
            </form>
        </div>
        <p class="mt-5 text-ink-soft lg:hidden">{{ __('Next you will be able to download its label to stick it inside the cover.') }}</p>
    </div>
</x-layouts::app>
