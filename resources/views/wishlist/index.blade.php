@extends('layouts.app')

@section('content')
<div class="ds mx-auto max-w-6xl px-4 pb-16 pt-8">
    <p class="ds-lbl mt-6">محفوظاتك</p>
    <h1 class="mt-2 text-[32px] font-extrabold leading-[1.2] text-ink">{{ __('store.my_wishlist') }}</h1>
    <div class="mt-4 border-b border-[#e5e6e2]"></div>

    @if($products->isEmpty())
        <div class="mt-8 border border-[#e5e6e2] bg-white p-10">
            <x-electric.scene name="empty-wishlist">
                <p class="text-xl font-extrabold text-ink">{{ __('store.empty_wishlist') }}</p>
                <p class="text-[15px] text-[#6b7280]">{{ __('store.empty_wishlist_hint') }}</p>
                <a href="{{ route('products.index') }}" wire:navigate class="ds-btn ds-btn--gold mt-1">{{ __('store.browse_catalog') }}</a>
            </x-electric.scene>
        </div>
    @else
        <p class="mt-4 text-sm text-body">
            محفوظ على الجهاز ده لمدة ٣٠ يوم.
            <a href="{{ route('login') }}" wire:navigate class="font-bold text-link hover:underline">سجّل دخولك</a>
            وهننقلهم لحسابك.
        </p>
        <div class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4 xl:gap-8">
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
