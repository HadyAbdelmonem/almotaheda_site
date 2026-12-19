@props(['product'])
{{-- Product card (design/v1): photograph first, then brand, name, model code,
     price and stock, with one quiet action. Whole card is a link except the
     controls. Variant products link out to pick a variant. --}}
@php
    $card = \App\Support\ProductDisplay::cardPricing($product);
    $pricing = $card['pricing'];
    $state = \App\Support\ProductDisplay::stockState($product, null);
    $imageUrl = \App\Support\ProductDisplay::primaryImageUrl($product, 'thumb');
    $url = route('products.show', $product->slug);
@endphp
<article {{ $attributes->merge(['class' => 'sf-product']) }} wire:key="product-card-{{ $product->id }}">
    <span class="absolute end-2 top-2 z-10">
        <livewire:wishlist-button :product-id="$product->id" :key="'wishlist-'.$product->id" />
    </span>
    <a href="{{ $url }}" wire:navigate class="block" aria-label="{{ $product->name }}">
        <div class="sf-product__media" data-fly-source>
            @if($imageUrl)
                @php $cardMedia = $product->getFirstMedia('gallery'); @endphp
                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" width="400" height="400" loading="lazy"
                     @if($cardMedia) srcset="{{ $cardMedia->getUrl('thumb') }} 400w, {{ $cardMedia->getUrl('medium') }} 800w, {{ $cardMedia->getUrl('large') }} 1200w" sizes="(max-width: 767px) 50vw, (max-width: 1279px) 33vw, 240px" @endif>
            @else
                <x-placeholder-image :product="$product" class="h-full w-full" />
            @endif
            @if($pricing['discount_percent'])
                <span class="sf-product__flag"><x-sale-badge :percent="$pricing['discount_percent']" /></span>
            @endif
        </div>
        <div class="sf-product__body">
            @if($product->brand)
                <span class="sf-product__brand">{{ $product->brand->name }}</span>
            @endif
            <h3 class="sf-product__name">{{ $product->name }}</h3>
            @if($product->model_code)
                <span class="sf-product__code">{{ $product->model_code }}</span>
            @endif
            <x-price :pricing="$pricing" :product="$product" :starts-from="$card['starts_from']" />
            <x-stock-badge :state="$state" />
        </div>
    </a>
    <div class="sf-product__action">
        @if($state === 'out')
            <x-btn variant="quiet" size="sm" class="w-full" disabled>{{ __('store.out_of_stock') }}</x-btn>
        @elseif($product->has_variants)
            <x-btn :href="$url" variant="quiet" size="sm" class="w-full">{{ __('store.choose_variant') }}</x-btn>
        @else
            <livewire:add-to-cart-button :product-id="$product->id" :key="'add-to-cart-'.$product->id" />
        @endif
    </div>
</article>
