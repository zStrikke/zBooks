{{--
    Los datos del libro que ya no se cambian en esta pantalla (#291), sin campos.
    Con ISBN, vienen de la API (ADR-0017); sin ISBN, pasaron los 5 minutos (ADR-0024).
    Un error se reporta desde la ficha (#291, H2), salvo si ya lo ha hecho ($detailsReported, del controlador).
    $withNote: la nota también, si no se puede cambiar (y no está oculta por reportes, #223).
--}}
@php
    $work = $book->work;
    $dt = 'font-display text-[0.8125rem] font-semibold text-ink-soft';
@endphp
<div class="rounded-md border border-line bg-white/70 px-4 py-3.5">
    <dl class="flex flex-col gap-2">
        <div><dt class="{{ $dt }}">{{ __('Title') }}</dt><dd>{{ $work->title }}</dd></div>
        <div><dt class="{{ $dt }}">{{ __('Author') }}</dt><dd>{{ $work->author }}</dd></div>
        @if ($work->languageName())
            <div><dt class="{{ $dt }}">{{ __('Language') }}</dt><dd>{{ $work->languageName() }}</dd></div>
        @endif
        @if ($work->isbn)
            <div><dt class="{{ $dt }}">ISBN</dt><dd class="font-mono text-[0.95rem]">{{ $work->isbn }}</dd></div>
        @endif
        @if ($withNote && $book->note && ! $book->isHidden())
            <div><dt class="{{ $dt }}">{{ $book->note_author_id === $book->registered_by ? __('Note from whoever registered it') : __('Note') }}</dt><dd class="font-serif italic">«{{ $book->note }}»</dd></div>
        @endif
    </dl>
    <p class="mt-2.5 text-sm text-ink-soft">
        {{ $work->isbn && ! $withNote ? __('These details come with the ISBN and are the same for every copy of this book, so they cannot be changed here.') : __('These details can no longer be changed here.') }}
        @unless ($detailsReported)
        <a href="{{ route('books.show', $book->code()->formatted()) }}#details-{{ $book->id }}" class="font-semibold text-stamp underline">{{ __('Do you see an error? Report it from its page and a moderator will fix it.') }}</a>
        @endunless
    </p>
</div>
