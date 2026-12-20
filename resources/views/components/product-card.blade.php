@props(['product'])
{{-- Product card (roadmap 1.6). Layout follows the design demo's card
     (/design/adnext, .card in style.css): image window with a hairline,
     brand, name, price, a spec line, the compare and wishlist glyphs in a
     row, then one full-width outline button.
     Two behaviours are deliberately left as they were, pending the owner's
     decision: the out-of-stock state and quick add-to-cart. Both live in one
     place each (.pcard__stock and .pcard__foot) so they can be swapped
     without touching the rest of the card. --}}
@php
    $card = \App\Support\ProductDisplay::cardPricing($product);
    $pricing = $card['pricing'];
    $state = \App\Support\ProductDisplay::stockState($product, null);
    $imageUrl = \App\Support\ProductDisplay::primaryImageUrl($product, 'thumb');
    $url = route('products.show', $product->slug);
    // The design's spec line: the product's own spec values joined with a
    // middle dot. Nothing is invented — a product with no specs has no line.
    $cardSpecs = collect($product->specs ?? [])
        ->filter(fn ($spec) => is_array($spec) && trim((string) ($spec['value'] ?? '')) !== '')
        ->map(fn ($spec) => trim((string) $spec['value']))
        ->unique()
        ->take(3)
        ->implode(' · ');
@endphp
<article {{ $attributes->merge(['class' => 'pcard']) }} wire:key="product-card-{{ $product->id }}">
    {{-- The whole card opens the product page; the tools row and the foot sit
         above this layer so their buttons keep their own clicks. --}}
    <a href="{{ $url }}" wire:navigate class="pcard__hit" tabindex="-1" aria-hidden="true"></a>
    <div class="pcard__ph">
        <a href="{{ $url }}" wire:navigate class="block" aria-label="{{ $product->name }}" data-fly-source>
            @if($imageUrl)
                @php $cardMedia = $product->getFirstMedia('gallery'); @endphp
                <img src="{{ $imageUrl }}" alt="{{ $product->name }}" width="400" height="400" loading="lazy"
                     @if($cardMedia) srcset="{{ $cardMedia->getUrl('thumb') }} 400w, {{ $cardMedia->getUrl('medium') }} 800w, {{ $cardMedia->getUrl('large') }} 1200w" sizes="(max-width: 640px) 44vw, (max-width: 1100px) 30vw, 286px" @endif
                     class="pcard__img">
            @else
                <x-placeholder-image :product="$product" tone="neutral" class="w-full rounded-[8px]" />
            @endif
        </a>
        @if($pricing['discount_percent'])
            <span class="pcard__sale"><x-sale-badge :percent="$pricing['discount_percent']" /></span>
        @endif
    </div>
    <div class="pcard__in">
        {{-- Always rendered: the brand line keeps its height when a product
             has no brand, so names and prices stay level across a row. --}}
        <p class="pcard__brand" dir="ltr">{{ $product->brand?->name }}</p>
        <h3 class="pcard__name"><a href="{{ $url }}" wire:navigate>{{ $product->name }}</a></h3>
        <div class="pcard__price">
            <x-price :pricing="$pricing" :product="$product" :starts-from="$card['starts_from']" :show-per-unit="false" />
        </div>
        @if($cardSpecs !== '')
            <p class="pcard__meta">{{ $cardSpecs }}</p>
        @endif
        <div class="pcard__stock"><x-stock-badge :state="$state" /></div>
    </div>
    <div class="pcard__tools">
        <livewire:wishlist-button :product-id="$product->id" :key="'wishlist-'.$product->id" />
        <livewire:compare-button :product-id="$product->id" :key="'compare-'.$product->id" />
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
