@props(['product' => null, 'icon' => null, 'name' => '', 'ratio' => 'square'])
{{-- Placeholder (design/v1): the palette's own paper tone and a faint icon.
     One language for every missing photo — never a tint per product. --}}
@php
    $iconKey = $icon ?? $product?->category?->effectiveIcon() ?? 'zap';
    if (! array_key_exists($iconKey, config('icons'))) {
        $iconKey = 'zap';
    }
@endphp
<div {{ $attributes->merge(['class' => 'sf-ph '.($ratio === 'square' ? '' : 'sf-ph--wide')]) }}
     role="img" aria-label="{{ $name ?: $product?->name }}">
    <x-electric.tool-icon :name="$iconKey" animate="none" :size="64" class="sf-ph__icon" />
</div>
