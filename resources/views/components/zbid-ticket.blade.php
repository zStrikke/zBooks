{{--
    El ZBID como ticket troquelado (#108, diseño v0.3.0): matriz a la izquierda y
    perforación con muescas. Sin código, enseña el hueco: «se asigna al registrar».
--}}
@props(['zbid' => null, 'label' => 'ZBID', 'stub' => __('copy'), 'size' => 'grande'])

<div {{ $attributes->class(['relative flex rounded-lg bg-cardstock text-ink']) }}>
    <span class="absolute -top-2 left-[25px] size-4 rounded-full bg-paper" aria-hidden="true"></span>
    <span class="absolute -bottom-2 left-[25px] size-4 rounded-full bg-paper" aria-hidden="true"></span>
    <span class="flex w-[34px] shrink-0 rotate-180 items-center justify-center border-l-2 border-dashed border-cardstock-border font-mono text-[0.6875rem] tracking-wider text-cardstock-ink [writing-mode:vertical-rl]" aria-hidden="true">{{ $stub }}</span>
    <div class="flex min-w-0 flex-1 flex-col gap-1 px-4 py-3.5 sm:px-5">
        <span class="font-mono text-xs text-cardstock-ink">{{ $label }}</span>
        @if ($zbid)
            <span @class(['font-mono font-semibold tracking-wider', 'text-[1.75rem] sm:text-[2rem]' => $size === 'grande', 'text-2xl' => $size !== 'grande'])>{{ $zbid }}</span>
        @else
            <span class="font-mono text-[1.75rem] font-semibold tracking-wider text-cardstock-ink" aria-label="{{ __('No code yet') }}">····-····</span>
        @endif
        {{ $slot }}
    </div>
</div>
