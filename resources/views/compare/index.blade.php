@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-6 md:px-6">
    <x-breadcrumbs :items="[['label' => __('store.compare')]]" />
    <h1 class="mt-3 text-[28px] font-extrabold leading-[1.35] text-ink">{{ __('store.compare') }}</h1>

    @if($products->isEmpty())
        <div class="mt-6 rounded-xl bg-surface p-8 text-center shadow-sm">
            <p class="text-lg font-bold text-ink">{{ __('store.compare_empty') }}</p>
            <p class="mt-1 text-muted">{{ __('store.compare_empty_hint') }}</p>
            <a href="{{ route('products.index') }}" wire:navigate class="mt-4 inline-flex min-h-11 items-center rounded-lg bg-primary px-5 font-bold text-ink">{{ __('store.all_products') }}</a>
        </div>
    @else
        <p class="mt-2 text-sm text-muted">{{ __('store.compare_count', ['count' => $products->count()]) }}</p>

        {{-- Wide table on purpose: four products side by side need the room, and
             the first column stays put while the rest scrolls. --}}
        {{-- The wide table must scroll inside this box, never widen the page:
             on a phone an unbounded min-width widens the layout viewport
             itself (measured: 494px page on a 390px device). --}}
        <div class="mt-4 w-full max-w-full overflow-x-auto rounded-xl bg-surface shadow-sm"
             style="max-width: calc(100vw - 2rem)">
            <table class="w-full border-collapse text-start md:min-w-[640px]">
                <thead>
                    <tr>
                        <th class="w-32 border-b border-wire p-3 text-start text-sm font-bold text-muted">{{ __('store.product') }}</th>
                        @foreach($products as $product)
                            <th class="border-b border-s border-wire p-3 align-top">
                                <div class="flex flex-col items-center gap-2 text-center">
                                    @php $thumb = \App\Support\ProductDisplay::primaryImageUrl($product, 'thumb'); @endphp
                                    @if($thumb)
                                        <img src="{{ $thumb }}" alt="" width="120" height="120" loading="lazy" class="h-[120px] w-[120px] rounded-lg bg-white object-contain">
                                    @else
                                        <x-placeholder-image :product="$product" tone="neutral" class="h-[120px] w-[120px] rounded-lg [&_svg]:h-10 [&_svg]:w-10" />
                                    @endif
                                    <a href="{{ route('products.show', $product->slug) }}" wire:navigate class="font-bold text-ink hover:text-link">{{ $product->name }}</a>
                                    <livewire:compare-button :product-id="$product->id" :key="'cmp-page-'.$product->id" />
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th class="border-b border-wire p-3 text-start text-sm font-bold text-muted">{{ __('store.brand') }}</th>
                        @foreach($products as $product)
                            <td class="border-b border-s border-wire p-3 text-center text-sm font-semibold text-ink">
                                {{ $product->brand?->name ?? '—' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="border-b border-wire p-3 text-start text-sm font-bold text-muted">{{ __('store.price') }}</th>
                        @foreach($products as $product)
                            @php $card = \App\Support\ProductDisplay::cardPricing($product); @endphp
                            <td class="border-b border-s border-wire p-3 text-center">
                                <x-price :pricing="$card['pricing']" :product="$product" :starts-from="$card['starts_from'] ?? false" />
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="border-b border-wire p-3 text-start text-sm font-bold text-muted">{{ __('store.availability') }}</th>
                        @foreach($products as $product)
                            <td class="border-b border-s border-wire p-3 text-center">
                                <x-stock-badge :state="\App\Support\ProductDisplay::stockState($product)" />
                            </td>
                        @endforeach
                    </tr>
                    @foreach($specLabels as $label)
                        <tr>
                            <th class="border-b border-wire p-3 text-start text-sm font-bold text-muted">{{ $label }}</th>
                            @foreach($products as $product)
                                <td class="border-b border-s border-wire p-3 text-center text-sm text-body">
                                    {{ $specRows[$product->id][$label] ?? '—' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th class="p-3"></th>
                        @foreach($products as $product)
                            <td class="border-s border-wire p-3 text-center">
                                @if(\App\Support\ProductDisplay::stockState($product) === 'out')
                                    {{-- The stock row above already says غير متوفر; saying it
                                         twice in the same column reads like a bug. --}}
                                    <span class="text-sm text-muted">—</span>
                                @else
                                    <livewire:add-to-cart-button :product-id="$product->id" :key="'cmp-cart-'.$product->id" />
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
