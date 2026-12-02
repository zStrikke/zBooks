{{--
    Foto opcional de un formulario: reseña (#226) y diario, al liberar y al capturar (#217).
    El aviso de no enseñar caras va siempre a la vista: lo que se sube es público.

    El input nativo queda oculto (sigue siendo el que se envía y el que recibe el foco):
    en su lugar, un botón con una cámara. Al elegirla se previsualiza en el propio
    navegador, sin subirla, y «Quitar foto» vacía el campo (también si no es una imagen
    y no hay vista previa).

    $id, $title y $help; si cambian con el formulario (capturar), $titleExpr y $helpExpr
    son las expresiones de Alpine que los sustituyen. $notice, un aviso más, que sale
    cuando se cumple $noticeShow (Alpine); $noticeInitial, si se cumple al cargar (así no
    parpadea antes de que arranque Alpine).

    $current, la URL de la foto que ya tiene (corregir la reseña, #249): se ve con
    «Cambiar foto» y «Quitar foto». Quitarla no borra nada hasta guardar: manda
    `remove_photo` y se puede deshacer.
--}}
@php
    $titleExpr ??= null;
    $helpExpr ??= null;
    $notice ??= null;
    $noticeShow ??= 'true';
    $noticeInitial ??= true;
    $current ??= null;
    $removed = $current !== null && old('remove_photo') === '1';
@endphp
<div x-data="{
        preview: null,
        chosen: false,
        current: @js($current !== null),
        removed: @js($removed),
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
        get showsCurrent() { return this.current && ! this.removed && ! this.chosen },
        drop() {
            if (this.chosen) return this.clear();
            this.removed = true;
            this.$refs.photo.focus();
        },
    }" class="flex flex-col gap-2">
    <div>
        <p id="{{ $id }}-title" class="font-display text-[0.9375rem] font-bold">
            <span @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $title }}</span>
            <span class="font-medium text-ink-soft">{{ __('(optional)') }}</span>
        </p>
        <p class="text-sm text-ink-soft" @if ($helpExpr) x-text="{{ $helpExpr }}" @endif>{{ $help }}</p>
    </div>

    @if ($current)
        <input type="hidden" name="remove_photo" :value="removed && ! chosen ? 1 : 0" value="{{ $removed ? 1 : 0 }}">
        <p x-show="removed && ! chosen" @style(['display: none' => ! $removed]) role="status" data-photo-removed
           class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-dashed border-line-strong bg-[#f1f2ee] px-3.5 py-2.5 text-[0.9375rem] text-ink-soft">
            <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/></svg>
            <span class="flex-1">{{ __('The photo will be removed when you save the changes.') }}</span>
            <button type="button" @click="removed = false" class="min-h-11 font-display font-bold text-stamp underline">{{ __('Undo') }}</button>
        </p>
    @endif

    <div class="flex flex-wrap items-center gap-4">
        @if ($current)
            <img x-show="showsCurrent" @style(['display: none' => $removed]) src="{{ $current }}" alt="{{ __('Your current photo') }}" data-photo-current class="h-[90px] w-[120px] rounded object-cover">
        @endif
        <img x-show="preview" x-cloak :src="preview" alt="{{ __('Preview of your photo') }}" data-photo-preview class="h-[90px] w-[120px] rounded object-cover">

        <input id="{{ $id }}" type="file" name="photo" accept="image/jpeg,image/png,image/webp" x-ref="photo" @change="show($event.target.files[0])"
               aria-labelledby="{{ $id }}-title {{ $id }}-button" aria-describedby="{{ $id }}-help" @error('photo') aria-invalid="true" @enderror
               class="peer sr-only">
        <label for="{{ $id }}" id="{{ $id }}-button"
               class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-dashed border-line-strong bg-white px-4 font-display text-[0.9375rem] font-bold text-stamp hover:border-stamp hover:bg-[#f4f1fb] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-stamp">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/>
                <circle cx="12" cy="13.5" r="3.5"/>
            </svg>
            <span x-text="chosen || showsCurrent ? @js(__('Change photo')) : @js(__('Add a photo'))">{{ $current && ! $removed ? __('Change photo') : __('Add a photo') }}</span>
        </label>
        <button type="button" x-show="chosen || showsCurrent" @style(['display: none' => ! $current || $removed]) @click="drop()" class="inline-flex min-h-11 items-center font-display text-[0.9375rem] font-bold text-[#8a3b32] hover:underline">{{ __('Remove photo') }}</button>
    </div>

    @if ($notice)
        <p x-show="{{ $noticeShow }}" @style(['display: none' => ! $noticeInitial]) role="note" data-photo-notice class="flex gap-2.5 rounded-lg border border-[#e3c98a] bg-[#fbf0d9] px-3.5 py-3 text-[0.9375rem] leading-normal">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="#8a5a00" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/></svg>
            <span>{!! $notice !!}</span>
        </p>
    @endif

    <span id="{{ $id }}-help" class="flex gap-1.5 text-sm text-ink-soft">
        <span aria-hidden="true">⚠︎</span>
        {{ __('No faces or personal details: no number plates, no addresses, no inside of a home. JPG, PNG or WebP, up to 5 MB.') }}
    </span>
    @error('photo')
        <p class="text-sm font-semibold text-error">{{ $message }}</p>
    @enderror
</div>
