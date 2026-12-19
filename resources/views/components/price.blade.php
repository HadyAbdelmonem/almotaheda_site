@props(['pricing', 'product', 'startsFrom' => false])
{{-- Price (design/v1): the amount is the loudest thing in the card. --}}
@php
    $per = \App\Support\ProductDisplay::perUnitLabel($product);
@endphp
<span {{ $attributes->merge(['class' => 'sf-product__price']) }}>
    @if($startsFrom)
        <span class="sf-product__unit">{{ __('store.starts_from') }}</span>
    @endif
    <span class="sf-product__amount">{{ \App\Support\Money::format($pricing['unit_price']) }}</span>
    @if($pricing['sale_applied'] || ($pricing['tier_discount_percent'] ?? null))
        <span class="sf-product__unit line-through">{{ \App\Support\Money::format($pricing['regular']) }}</span>
    @endif
    @if($per)
        <span class="sf-product__unit">{{ $per }}</span>
    @endif
</span>
