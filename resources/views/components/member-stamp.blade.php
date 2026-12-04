{{--
    Sello de alta de la ficha de socio (#16, #82): puesto deprisa, con la tinta gastada,
    «zBooks · socio aprobado» y el mes y el año del alta. Cada ficha lo coloca con `class`.
--}}
@props(['user'])

@php
    // Ids propios: la misma página puede tener varias fichas y el filtro de una oculta no se aplicaría
    $id = 'sello-'.Str::random(6);
@endphp

<svg aria-hidden="true" viewBox="0 0 100 100" {{ $attributes->class('-rotate-24 text-gilt-light opacity-80') }}>
    <defs>
        <path id="{{ $id }}-aro" d="M50,50 m-37,0 a37,37 0 1,1 74,0 a37,37 0 1,1 -74,0"/>
        {{-- Desgaste: ruido que se come la tinta a parches, más un poco de temblor en los bordes --}}
        <filter id="{{ $id }}-gastado" x="-10%" y="-10%" width="120%" height="120%">
            <feTurbulence type="fractalNoise" baseFrequency="0.9" numOctaves="2" seed="7" result="grain"/>
            <feTurbulence type="fractalNoise" baseFrequency="0.06" numOctaves="2" seed="3" result="blotches"/>
            <feComposite in="grain" in2="blotches" operator="arithmetic" k2="0.6" k3="0.9" k4="-0.35" result="noise"/>
            <feColorMatrix in="noise" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 -2.4 1.6" result="mask"/>
            <feComposite in="SourceGraphic" in2="mask" operator="in" result="ink"/>
            <feDisplacementMap in="ink" in2="grain" scale="1.6"/>
        </filter>
    </defs>
    <g filter="url(#{{ $id }}-gastado)">
        <circle cx="50" cy="50" r="47" fill="none" stroke="currentColor" stroke-width="2.5"/>
        <circle cx="50" cy="50" r="29" fill="none" stroke="currentColor" stroke-width="1.2"/>
        <text font-family="IBM Plex Mono, monospace" font-size="9.5" font-weight="500" letter-spacing="1.6" fill="currentColor"><textPath href="#{{ $id }}-aro">{{ mb_strtoupper(__('zBooks · approved member · zBooks ·')) }}</textPath></text>
        <text x="50" y="47" text-anchor="middle" font-family="IBM Plex Mono, monospace" font-size="9" font-weight="500" fill="currentColor">{{ mb_strtoupper(rtrim($user->created_at->isoFormat('MMM'), '.')) }}</text>
        <text x="50" y="60" text-anchor="middle" font-family="IBM Plex Mono, monospace" font-size="12" font-weight="500" fill="currentColor">{{ $user->created_at->year }}</text>
    </g>
</svg>
