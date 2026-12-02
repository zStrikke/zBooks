{{--
    Foto de la reseña (#226): opcional, solo al publicarla. Invita a enseñar cómo está el
    ejemplar, que es de lo que va la reseña. El aviso va siempre a la vista: nada que
    identifique a nadie, porque la reseña es pública.

    El input nativo queda oculto (sigue siendo el que se envía y el que recibe el foco):
    en su lugar, un botón con una cámara. Al elegirla se previsualiza en el propio
    navegador, sin subirla, y «Quitar foto» vacía el campo (también si no es una imagen
    y no hay vista previa).
--}}
<div x-data="{
        preview: null,
        chosen: false,
        show(file) {
            this.chosen = Boolean(file);
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = file && file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
        },
        clear() {
            this.$refs.photo.value = '';
            this.show(null);
            this.$refs.photo.focus();
        },
    }" class="flex flex-col gap-2">
    <div>
        <p id="review-photo-title" class="font-display text-[0.9375rem] font-bold">{{ __('Show us your copy') }} <span class="font-medium text-ink-soft">{{ __('(optional)') }}</span></p>
        <p class="text-sm text-ink-soft">{{ __('A photo of how it is: the cover, a dedication, a worn corner…') }}</p>
    </div>

    <div class="flex flex-wrap items-center gap-4">
        <img x-show="preview" x-cloak :src="preview" alt="{{ __('Preview of your photo') }}" data-photo-preview class="h-[90px] w-[120px] rounded object-cover">

        <input id="review-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" x-ref="photo" @change="show($event.target.files[0])"
               aria-labelledby="review-photo-title review-photo-button" aria-describedby="review-photo-help" @error('photo') aria-invalid="true" @enderror
               class="peer sr-only">
        <label for="review-photo" id="review-photo-button"
               class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-dashed border-line-strong bg-white px-4 font-display text-[0.9375rem] font-bold text-stamp hover:border-stamp hover:bg-[#f4f1fb] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-stamp">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/>
                <circle cx="12" cy="13.5" r="3.5"/>
            </svg>
            <span x-text="chosen ? @js(__('Change photo')) : @js(__('Add a photo'))">{{ __('Add a photo') }}</span>
        </label>
        <button type="button" x-show="chosen" x-cloak @click="clear()" class="inline-flex min-h-11 items-center font-display text-[0.9375rem] font-bold text-[#8a3b32] hover:underline">{{ __('Remove photo') }}</button>
    </div>

    <span id="review-photo-help" class="flex gap-1.5 text-sm text-ink-soft">
        <span aria-hidden="true">⚠︎</span>
        {{ __('No faces or personal details: no number plates, no addresses, no inside of a home. JPG, PNG or WebP, up to 5 MB.') }}
    </span>
    @error('photo')
        <p class="text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</div>
