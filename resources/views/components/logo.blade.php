@props([
    'variant' => 'light',
    'showSubtitle' => true,
    'subtitle' => 'Gestión de Turnos',
    'hideTextOnCollapse' => false,
])

@php
    $isDark = $variant === 'dark';
    $markFill = $isDark ? '#FFFFFF' : '#111827';
    $titleClass = $isDark ? 'text-white' : 'text-[#111827]';
    $subtitleClass = $isDark ? 'text-gray-400' : 'text-gray-500';
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-2.5 min-w-0']) }}>
    <svg class="w-8 h-8 sm:w-9 sm:h-9 shrink-0" viewBox="0 0 200 200" role="img" aria-label="Fluxxo logo">
        <path fill="{{ $markFill }}" fill-rule="evenodd" d="M36 36H164V164H124V84Q124 76 116 76H84Q76 76 76 84V164H36Z"/>
        <rect x="12" y="108" width="176" height="20" fill="#10B981"/>
        <rect x="168" y="108" width="20" height="20" fill="#7C3AED"/>
    </svg>
    <div class="leading-tight min-w-0" @if ($hideTextOnCollapse) data-sidebar-label @endif>
        <span class="block text-base sm:text-lg font-bold tracking-wider truncate {{ $titleClass }}">FLUXXO</span>
        @if ($showSubtitle)
            <span class="{{ $hideTextOnCollapse ? 'block' : 'hidden sm:block' }} text-[11px] font-medium truncate {{ $subtitleClass }}">
                {{ $subtitle }}
            </span>
        @endif
    </div>
</div>
