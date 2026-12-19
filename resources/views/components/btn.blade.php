@props(['variant' => 'primary', 'size' => 'md', 'loading' => false, 'href' => null, 'type' => 'button'])
{{-- Button (design/v1): one shape, four weights. Solid amber is reserved for the
     hero and the wholesale panel; the card and toolbar actions use ink or quiet. --}}
@php
    $variants = [
        'primary' => 'sf-btn--primary',
        'ink' => 'sf-btn--ink',
        'outline' => 'sf-btn--line',
        'quiet' => 'sf-btn--quiet',
        'ghost' => 'sf-btn--ghost',
    ];
    $base = trim('sf-btn '.($variants[$variant] ?? $variants['primary']).($size === 'sm' ? ' sf-btn--sm' : ''));
@endphp
@if($href)
    <a href="{{ $href }}" wire:navigate {{ $attributes->merge(['class' => $base]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" @disabled($loading) {{ $attributes->merge(['class' => $base]) }}>
        @if($loading)<x-electric.bolt-loader :size="18" />@endif
        {{ $slot }}
    </button>
@endif
