{{-- Tu nivel (#82, #268): la barra hacia el siguiente y la escalera. Los puntos, solo para su dueño --}}
<section aria-labelledby="level-title" class="flex flex-col gap-3 rounded-[10px] border border-catalog-border bg-catalog p-5 sm:p-6">
    <h2 id="level-title" class="text-2xl font-extrabold">{{ $own ? __('Your level') : __('Their level') }}</h2>

    <div class="flex flex-col gap-1.5">
        <div class="flex items-baseline justify-between gap-3">
            <p class="font-display text-lg font-bold text-stamp">{{ $progress->level->label($user->gender) }}</p>
            @if ($own && $progress->next)
                <p class="font-mono text-[0.8125rem] text-ink-soft">{{ __(':points / :next points', ['points' => $progress->points, 'next' => $progress->next->threshold()]) }}</p>
            @endif
        </div>
        @if ($own)
            <div class="h-2.5 overflow-hidden rounded-full bg-stamp/15" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress->percent }}" aria-label="{{ __('Progress to the next level') }}">
                <div class="h-full rounded-full bg-stamp" style="width: {{ $progress->percent }}%"></div>
            </div>
        @endif
        <p class="font-mono text-xs text-ink-soft">
            {{ $progress->next ? __('Next: :level', ['level' => $progress->next->label($user->gender)]) : __('You have reached the highest level.') }}
        </p>
    </div>

    <ol class="mt-1 flex flex-col gap-2">
        @foreach (App\Enums\Level::cases() as $level)
            <li @class(['flex items-center gap-2.5 font-display text-[0.95rem] font-bold', 'text-ink-soft' => $level->isAbove($progress->level)])>
                <span @class([
                    'size-5 shrink-0 rounded-full border-2 border-stamp',
                    'bg-stamp' => ! $level->isAbove($progress->level),
                    'outline-3 outline-offset-1 outline-gilt' => $level === $progress->level,
                ]) aria-hidden="true"></span>
                {{ $level->label($user->gender) }}@if ($level === $progress->level) · {{ $own ? __('you') : __('now') }}@endif
            </li>
        @endforeach
    </ol>
</section>
