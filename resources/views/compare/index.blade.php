@extends('layouts.app')

@section('content')
<div class="ds ds-page">
    <x-breadcrumbs :items="[['label' => __('store.compare')]]" />
    <p class="ds-lbl mt-4">{{ __("store.compare") }}</p>
    <h1 class="mt-2 text-[26px] font-extrabold leading-[1.2] text-ink md:text-[34px]">{{ __('store.compare') }}</h1>

    <div class="mt-4 border-b border-wire"></div>

    @if($products->isEmpty())
        <div class="ds-panel mt-8">
            <div class="ds-state">
                <span class="ds-state__ico"><x-icons.plug-socket :size="34" /></span>
                <h2>{{ __('store.compare_empty') }}</h2>
                <p>{{ __('store.compare_empty_hint') }}</p>
                <div class="ds-state__cta">
                    <a href="{{ route('products.index') }}" wire:navigate class="ds-btn ds-btn--gold">{{ __('store.browse_catalog') }}</a>
                </div>
            </div>
        </div>
    @else
        {{-- Arabic counts 1 and 2 differently; "1 منتجات" reads like a typo. --}}
        @php $cmpCount = $products->count(); @endphp
        <p class="mt-3 text-sm font-semibold text-[#6b7280]">{{ $cmpCount === 1 ? __('store.compare_count_one') : ($cmpCount === 2 ? __('store.compare_count_two') : __('store.compare_count', ['count' => $cmpCount])) }}</p>

        {{-- Wide table on purpose: four products side by side need the room, and
             the first column stays put while the rest scrolls. --}}
        {{-- The wide table must scroll inside this box, never widen the page:
             on a phone an unbounded min-width widens the layout viewport
             itself (measured: 494px page on a 390px device). --}}
        <div class="ds-cmpwrap mt-6 w-full max-w-full overflow-x-auto rounded-[16px] border border-wire"
             style="max-width: calc(100vw - 2rem)">
            <table class="ds-cmp w-full border-collapse text-start" style="--cmp-cols: {{ $products->count() }}">
                <thead>
                    <tr>
                        <th class="w-32 border-b border-[#e5e6e2] p-3 text-start text-sm font-bold text-[#6b7280]">{{ __('store.product') }}</th>
                        @foreach($products as $product)
                            <th class="border-b border-s border-[#e5e6e2] p-3 align-top">
                                <div class="flex flex-col items-center gap-2 text-center">
                                    @php $thumb = \App\Support\ProductDisplay::primaryImageUrl($product, 'thumb'); @endphp
                                    @if($thumb)
                                        <img src="{{ $thumb }}" alt="" width="120" height="120" loading="lazy" class="h-[120px] w-[120px] border border-[#e5e6e2] bg-white object-contain p-2">
                                    @else
                                        <x-placeholder-image :product="$product" tone="neutral" class="h-[120px] w-[120px] border border-[#e5e6e2] [&_svg]:h-10 [&_svg]:w-10" />
                                    @endif
                                    <a href="{{ route('products.show', $product) }}" wire:navigate class="text-[15px] font-bold text-ink hover:text-[#c49a45]">{{ $product->name }}</a>
                                    <livewire:compare-button :product-id="$product->id" :key="'cmp-page-'.$product->id" />
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th class="border-b border-[#e5e6e2] p-3 text-start text-sm font-bold text-[#6b7280]">{{ __('store.brand') }}</th>
                        @foreach($products as $product)
                            <td class="border-b border-s border-[#e5e6e2] p-3 text-center text-sm font-semibold text-ink">
                                {{ $product->brand?->name ?? '—' }}
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="border-b border-[#e5e6e2] p-3 text-start text-sm font-bold text-[#6b7280]">{{ __('store.price') }}</th>
                        @foreach($products as $product)
                            @php $card = \App\Support\ProductDisplay::cardPricing($product); @endphp
                            <td class="border-b border-s border-[#e5e6e2] p-3 text-center">
                                <x-price :pricing="$card['pricing']" :product="$product" :starts-from="$card['starts_from'] ?? false" />
                            </td>
                        @endforeach
                    </tr>
                    <tr>
                        <th class="border-b border-[#e5e6e2] p-3 text-start text-sm font-bold text-[#6b7280]">{{ __('store.availability') }}</th>
                        @foreach($products as $product)
                            <td class="border-b border-s border-[#e5e6e2] p-3 text-center">
                                <x-stock-badge :state="\App\Support\ProductDisplay::stockState($product)" />
                            </td>
                        @endforeach
                    </tr>
                    @foreach($specLabels as $label)
                        <tr>
                            <th class="border-b border-[#e5e6e2] p-3 text-start text-sm font-bold text-[#6b7280]">{{ $label }}</th>
                            @foreach($products as $product)
                                <td class="border-b border-s border-[#e5e6e2] p-3 text-center text-sm text-body">
                                    {{ $specRows[$product->id][$label] ?? '—' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr>
                        <th class="p-3"></th>
                        @foreach($products as $product)
                            <td class="border-s border-[#e5e6e2] p-3 text-center">
                                @if(\App\Support\ProductDisplay::stockState($product) === 'out')
                                    {{-- The stock row above already says غير متوفر; saying it
                                         twice in the same column reads like a bug. --}}
                                    <span class="text-sm text-[#6b7280]">—</span>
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

<script>
// Each column carries its own toggle; when one is pressed the product leaves
// the compare list, and this page is rendered from that list. Re-read it, or the
// removed column stays on screen under a count that no longer matches, and the
// empty state only appears after a manual reload.
document.addEventListener('compare-updated', () => window.location.reload());
</script>
@endsection
