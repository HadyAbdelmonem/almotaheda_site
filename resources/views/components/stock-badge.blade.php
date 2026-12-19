@props(['state' => 'in', 'text' => null])
{{-- Stock state (design/v1): a dot and a word, no filled pill. --}}
@php
    $defaults = ['in' => __('store.in_stock'), 'low' => __('store.low_stock'), 'out' => __('store.out_of_stock')];
@endphp
<span {{ $attributes->merge(['class' => 'sf-stock sf-stock--'.$state]) }}>
    <span class="sf-stock__dot" aria-hidden="true"></span>
    {{ $text ?? ($defaults[$state] ?? $defaults['in']) }}
</span>
