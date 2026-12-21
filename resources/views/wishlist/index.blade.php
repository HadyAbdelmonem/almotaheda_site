@extends('layouts.app')

@section('content')
<div class="ds ds-page">
    <p class="ds-lbl mt-4">محفوظاتك</p>
    <h1 class="mt-2 text-[26px] font-extrabold leading-[1.2] text-ink md:text-[34px]">{{ __('store.my_wishlist') }}</h1>
    <div class="mt-4 border-b border-wire"></div>

    @if($products->isEmpty())
        <div class="ds-panel mt-8">
            <div class="ds-state">
                <span class="ds-state__ico">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.5-7-9.5A3.9 3.9 0 0 1 12 7a3.9 3.9 0 0 1 7 3.5C19 15.5 12 20 12 20z"/></svg>
                </span>
                <h2>{{ __('store.empty_wishlist') }}</h2>
                <p>{{ __('store.empty_wishlist_hint') }}</p>
                <div class="ds-state__cta">
                    <a href="{{ route('products.index') }}" wire:navigate class="ds-btn ds-btn--gold">{{ __('store.browse_catalog') }}</a>
                </div>
            </div>
        </div>
    @else
        <p class="mt-4 text-sm text-body">
            محفوظ على الجهاز ده لمدة ٣٠ يوم.
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-link hover:underline">سجّل دخولك</a>
            وهننقلهم لحسابك.
        </p>
        <div class="ds-cards mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4 xl:gap-8">
            @foreach($products as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    @endif
</div>

<script>
// The heart on a card removes the product from the cookie list; this page
// lists that list, so it re-reads it instead of leaving the removed card.
document.addEventListener('wishlist-updated', () => window.location.reload());
</script>
@endsection
