@props(['product'])
{{-- Product card (roadmap 1.6): image window, brand, name, code, price,
     stock and one action. Used by the home rows, category and search
     listings, the wishlist and the related row on a product page.
     Compare is Phase 8, so there is no compare control here.
     Add-to-cart is wired to the real cart; variant products link to the
     product page to pick a variant first. --}}
@php
    $card = \App\Support\ProductDisplay::cardPricing($product);
    $pricing = $card['pricing'];
    $state = \App\Support\ProductDisplay::stockState($product, null);
    $imageUrl = \App\Support\ProductDisplay::primaryImageUrl($product, 'thumb');
    $url = route('products.show', $product->slug);
@endphp
<article {{ $attributes->merge(['class' => 'pcard']) }} wire:key="product-card-{{ $product->id }}">
    <div class="pcard__ph">
        <a href="{{ $url }}" wire:navigate class="block" aria-label="{{ $product->name }}" data-fly-source>
            @if($imageUrl)
                @php $cardMedia = $product->getFirstMedia('gallery'); @endphp
                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" width="400" height="400" loading="lazy"
                     @if($cardMedia) srcset="{{ $cardMedia->getUrl('thumb') }} 400w, {{ $cardMedia->getUrl('medium') }} 800w, {{ $cardMedia->getUrl('large') }} 1200w" sizes="(max-width: 767px) 44vw, (max-width: 1279px) 30vw, 240px" @endif
                     class="pcard__img">
            @else
                <x-placeholder-image :product="$product" tone="neutral" class="w-full rounded-[8px]" />
            @endif
        </a>
        @if($pricing['discount_percent'])
            <span class="pcard__sale"><x-sale-badge :percent="$pricing['discount_percent']" /></span>
        @endif
        <span class="pcard__fav"><livewire:wishlist-button :product-id="$product->id" :key="'wishlist-'.$product->id" /></span>
        <span class="pcard__cmp"><livewire:compare-button :product-id="$product->id" :key="'compare-'.$product->id" /></span>
    </div>
    <div class="pcard__in">
        @if($product->brand)
            <p class="pcard__brand" dir="ltr">{{ $product->brand->name }}</p>
        @endif
        <h3 class="pcard__name"><a href="{{ $url }}" wire:navigate>{{ $product->name }}</a></h3>
        @if($product->model_code)
            <p class="pcard__code" dir="ltr">{{ $product->model_code }}</p>
        @endif
        <div class="pcard__price">
            <x-price :pricing="$pricing" :product="$product" :starts-from="$card['starts_from']" />
        </div>
        <div class="pcard__stock"><x-stock-badge :state="$state" /></div>
    </div>
    <div class="pcard__foot">
        @if($state === 'out')
            <button type="button" class="pcard__btn" disabled>{{ __('store.out_of_stock') }}</button>
        @elseif($product->has_variants)
            <a href="{{ $url }}" wire:navigate class="pcard__btn">{{ __('store.choose_variant') }}</a>
        @else
            <livewire:add-to-cart-button :product-id="$product->id" :key="'add-to-cart-'.$product->id" />
        @endif
    </div>
</article>
