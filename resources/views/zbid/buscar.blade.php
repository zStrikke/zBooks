{{--
    Búsqueda por ZBID (#107, #109). Si el libro existe, la ruta lleva a su ficha;
    aquí solo se llega si no existe ($zbid leído) o si no es un ZBID ($zbid null).
    Lo que escribió la persona no se repite en la página: solo el código ya leído.
--}}
<x-layouts::app :title="__('Search a book')">
    <section class="mx-auto max-w-2xl px-4 py-20 sm:px-6">
        <h1 class="font-display text-3xl font-bold tracking-tight">{{ __('Search a book by its code') }}</h1>

        @if ($zbid)
            <p class="mt-6">
                {{ __('You searched for') }} <span class="rounded bg-etiqueta px-2 py-0.5 font-mono font-medium tracking-wider">{{ $zbid->formatted() }}</span>.
            </p>
            <p class="mt-4 text-tinta-suave">
                {{ __('There is no book with that code. Check that it is written exactly as on the label.') }}
            </p>
        @elseif ($escrito)
            <p class="mt-6" role="alert">
                {{ __('That does not look like a zBooks code. It has 8 letters and numbers, like :example.', ['example' => '7K3M-Q9TD']) }}
            </p>
        @else
            <p class="mt-6 text-tinta-suave">
                {{ __('Write the code on the book label, like :example.', ['example' => '7K3M-Q9TD']) }}
            </p>
        @endif

        <a href="{{ route('home') }}" class="mt-8 inline-block font-display font-semibold text-sello underline underline-offset-4">
            {{ __('Back to the home page') }}
        </a>
    </section>
</x-layouts::app>
