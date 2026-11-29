{{-- Pie de página --}}
<footer class="mt-24 border-t border-line bg-paper-deep">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 text-[0.95rem] sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="flex items-center gap-2 font-display font-semibold">
            <x-logo class="h-6 w-6" />
            <span>zBooks</span>
            <span class="font-normal text-ink-soft">{{ __('version :version', ['version' => config('app.version')]) }}</span>
        </div>
        <ul class="flex flex-wrap gap-x-6 gap-y-2 font-display text-ink-soft">
            <li><a href="{{ route('home') }}#como-funciona" class="hover:text-ink">{{ __('How it works') }}</a></li>
            <li><a href="https://github.com/zStrikke/zBooks" class="hover:text-ink">{{ __('Source code') }}</a></li>
            <li><a href="{{ route('legal.privacy') }}" class="hover:text-ink">{{ __('Privacy') }}</a></li>
            <li><a href="{{ route('legal.notice') }}" class="hover:text-ink">{{ __('Legal notice') }}</a></li>
        </ul>
    </div>
</footer>
