{{-- Dejar de recibir los avisos de capturas (#133): desde el enlace del email, sin sesión --}}
<x-layouts::app :title="__('Catch notices')">
    <div class="mx-auto flex max-w-xl flex-col gap-5 px-4 py-12 sm:px-6">
        @if ($done)
            <h1 class="text-[1.875rem] font-extrabold leading-tight">{{ __('Done: you will not receive these notices any more') }}</h1>
            <p class="text-tinta-suave lg:text-lg">{{ __('You can switch them on again in My account, whenever you want.') }}</p>
            <a href="{{ route('account') }}#avisos" class="self-start font-display font-semibold text-sello underline">{{ __('Go to My account') }}</a>
        @else
            <h1 class="text-[1.875rem] font-extrabold leading-tight">{{ __('Stop receiving catch notices?') }}</h1>
            <p class="text-tinta-suave lg:text-lg">{{ __('We will stop emailing :username when someone finds one of their books.', ['username' => $user->username]) }}</p>
            <form method="POST" action="{{ request()->fullUrl() }}">
                @csrf
                <button type="submit" class="min-h-[3.25rem] rounded-lg bg-sello px-6 font-display text-[1.0625rem] font-bold text-white hover:bg-sello-oscuro">{{ __('Stop the notices') }}</button>
            </form>
        @endif
    </div>
</x-layouts::app>
