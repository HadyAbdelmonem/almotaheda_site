<div class="ds mx-auto max-w-7xl px-4 py-6 pb-28 md:px-6 lg:pb-6">
    {{-- 1. Breadcrumbs --}}
    <x-breadcrumbs :items="array_filter([
        $product->category?->parent ? ['label' => $product->category->parent->name, 'url' => route('categories.show', $product->category->parent->slug)] : null,
        $product->category ? ['label' => $product->category->name, 'url' => route('categories.show', $product->category->slug)] : null,
        ['label' => $product->name],
    ])" />

    <div class="mt-6 grid gap-6 lg:grid-cols-2 lg:gap-10">
        {{-- 2. Gallery: Swiper Thumbs + Zoom inside wire:ignore (§11.9).
             Primary image is eager + fetchpriority=high and never animated in (§9 LCP). --}}
        <div wire:ignore data-gallery class="overflow-hidden rounded-2xl border border-wire bg-white">
            @php
                $slides = collect();
                if ($variantImage) {
                    $slides->push(['url' => $variantImage, 'thumb' => $variantImage, 'alt' => $variant?->name ?? $product->name]);
                }
                foreach ($gallery as $media) {
                    $slides->push(['url' => $media->getUrl('large'), 'thumb' => $media->getUrl('thumb'), 'alt' => $media->getCustomProperty('alt') ?: $product->name, 'srcset' => $media->getUrl('medium').' 800w, '.$media->getUrl('large').' 1200w']);
                }
            @endphp
            @if($slides->isNotEmpty())
                <div class="swiper" data-gallery-main dir="rtl">
                    <div class="swiper-wrapper">
                        @foreach($slides as $i => $slide)
                            <div class="swiper-slide">
                                <div class="swiper-zoom-container">
                                    <img src="{{ $slide['url'] }}" alt="{{ $slide['alt'] }}" width="1200" height="1200"
                                         @isset($slide['srcset']) srcset="{{ $slide['srcset'] }}" sizes="(max-width: 1023px) 100vw, 600px" @endisset
                                         @if($i === 0) fetchpriority="high" loading="eager" @else loading="lazy" @endif
                                         class="aspect-square w-full bg-white object-contain p-8 md:p-10">
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if($slides->count() > 1)
                        {{-- Edge navigation arrows (owner request 2026-11-27): light gray
                             semi-transparent rectangles, thin white chevrons, vertically
                             centred on the gallery edges; loop mode cycles infinitely.
                             Prev sits at the inline-start edge (right in RTL), next at
                             the inline-end edge (left in RTL). --}}
                        <button type="button" data-gallery-prev aria-label="الصورة السابقة"
                                class="absolute start-0 top-1/2 z-10 flex h-16 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-sm bg-neutral-300/60 text-white transition-colors hover:bg-neutral-400/70">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                        </button>
                        <button type="button" data-gallery-next aria-label="الصورة التالية"
                                class="absolute end-0 top-1/2 z-10 flex h-16 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-sm bg-neutral-300/60 text-white transition-colors hover:bg-neutral-400/70">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                        </button>
                    @endif
                    <div class="swiper-pagination" data-gallery-pagination></div>
                </div>
                @if($slides->count() > 1)
                    <div class="swiper px-3 pb-3" data-gallery-thumbs dir="rtl">
                        <div class="swiper-wrapper">
                            @foreach($slides as $slide)
                                <div class="swiper-slide w-20 cursor-pointer">
                                    <img src="{{ $slide['thumb'] }}" alt="" width="400" height="400" loading="lazy"
                                         class="aspect-square w-full rounded-lg bg-white object-contain p-1 ring-2 ring-transparent [.swiper-slide-thumb-active_&]:ring-primary">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <x-placeholder-image :product="$product" tone="neutral" class="w-full" />
            @endif
        </div>

        {{-- Buy box --}}
        {{-- Buy box: no surface panel. The design's product page sets the
             name, price, quantity and CTAs straight on the page and separates
             them with hairlines, so this column carries hairlines instead of
             a card. --}}
        <div class="lg:pt-1">
            {{-- 3. Name, brand, model --}}
            <h1 class="text-[24px] font-extrabold leading-[1.55] text-ink sm:text-[28px] md:text-[32px] md:leading-[1.6]">{{ $product->name }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] text-muted">
                @if($product->brand)
                    <a href="{{ route('brands.show', $product->brand->slug) }}" wire:navigate class="font-semibold text-link hover:underline">{{ $product->brand->name }}</a>
                    @if($product->brand->is_authorized_dealer)
                        <span class="inline-flex items-center gap-1 rounded-full border border-wire px-2 py-0.5 text-[11px] font-bold text-success">
                            <x-icons.badge-check :size="13" />{{ __('store.authorized_dealer') }}
                        </span>
                    @endif
                @endif
                @if($product->model_code)
                    <span>{{ __('store.model_code') }}: <span dir="ltr" class="font-semibold tabular-nums">{{ $product->model_code }}</span></span>
                @endif
            </div>


            {{-- Inquiry card (design .enq): a bulk / project question, not an
                 order. It sits under the name exactly where the design puts
                 it, and it is deliberately a different intent from the order
                 button lower down: different wording, different colour, and a
                 message that asks for availability and price instead of
                 sending a quantity and a price back to the shop. --}}
            @php $inquiryNumber = \App\Support\StoreContact::whatsapp(); @endphp
            @if($inquiryNumber !== '')
                @php
                    $inquiryLines = [
                        __('store.whatsapp_inquiry_message', ['product' => $product->name]),
                        __('store.model_code').': '.$product->model_code,
                        route('products.show', $product),
                    ];
                @endphp
                <div class="pdp-enq">
                    <h2>{{ __('store.inquiry_title') }}</h2>
                    <p>{{ __('store.inquiry_body') }}</p>
                    <a class="pdp-enq__btn" href="https://wa.me/{{ $inquiryNumber }}?text={{ urlencode(implode("\n", $inquiryLines)) }}" target="_blank" rel="noopener">{{ __('store.inquiry_cta') }}</a>
                </div>
            @endif
            @if($reviews->isNotEmpty())
                <div class="mt-3"><x-rating-stars :rating="$averageRating" :count="$reviews->count()" /></div>
            @endif

            {{-- 4. Price block + availability --}}
            <div class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-wire pt-5" wire:key="price-{{ $variantId ?? 'base' }}-{{ $quantity }}">
                <span class="motion-any:transition-opacity" @if(!$startsFrom) x-data x-init="$el.classList.add('animate-fade-in')" @endif>
                    <x-price :pricing="$pricing" :product="$product" :starts-from="$startsFrom" size="lg" />
                </span>
                @if($pricing['discount_percent'])
                    <x-sale-badge :percent="$pricing['discount_percent']" />
                @endif
                <x-stock-badge :state="$stockState" />
            </div>
            @if($variant)
                <p class="mt-1 text-[13px] text-muted">{{ __('store.sku') }}: <span dir="ltr" class="tabular-nums">{{ $variant->sku }}</span></p>
            @endif

            {{-- 5. Variant picker (M41) --}}
            @if($product->has_variants && $product->variants->isNotEmpty())
                <fieldset class="mt-5">
                    <legend class="mb-2 text-[13px] font-bold text-muted">{{ __('store.choose_variant') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach($product->variants as $option)
                            <button type="button" wire:click="selectVariant({{ $option->id }})"
                                    aria-pressed="{{ $variantId === $option->id ? 'true' : 'false' }}"
                                    class="min-h-11 rounded-full border px-4 text-sm font-semibold motion-any:transition-transform motion-any:active:scale-95 {{ $variantId === $option->id ? 'border-primary bg-primary/10 text-ink' : 'border-wire bg-white text-body' }}">
                                {{ $option->name }}
                            </button>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            {{-- 8. Quantity stepper, unit and running total, beside the quiet
                 save/compare controls (design: .pdpfav + .qtyrow). The
                 stepper is pointless when there is nothing to buy, so an
                 out-of-stock product shows only the two quiet controls. --}}
            <div class="mt-5 flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-1 rounded-sm border border-wire px-1">
                    <livewire:wishlist-button :product-id="$product->id" :key="'wish-'.$product->id" />
                    <livewire:compare-button :product-id="$product->id" :key="'cmp-'.$product->id" />
                </div>
                @if($stockState !== 'out')
                <div class="inline-flex items-center rounded-sm border border-wire" role="group" aria-label="{{ __('store.quantity') }}">
                    <button type="button" wire:click="decrement" class="flex min-h-[51px] min-w-11 items-center justify-center text-xl font-bold" aria-label="−">−</button>
                    <input type="text" inputmode="decimal" wire:model.lazy="quantity" aria-label="{{ __('store.quantity') }}"
                           class="min-h-[51px] w-16 border-x border-wire text-center font-bold tabular-nums">
                    <button type="button" wire:click="increment" class="flex min-h-[51px] min-w-11 items-center justify-center text-xl font-bold" aria-label="+">+</button>
                </div>
                <span class="text-sm font-semibold text-muted">{{ unit_label($product->unit_code) }}</span>
                <span class="text-sm text-muted">{{ __('store.total') }}: <span class="font-extrabold tabular-nums text-ink">{{ \App\Support\Money::format($lineTotal) }}</span></span>
                @endif
            </div>

            <div class="mt-4 flex flex-col gap-2 sm:flex-row" data-fly-source>
                {{-- Add-to-cart (Phase 5A): server-validated via CartService;
                     cart-added/fly-to-cart fire only after success (M43). --}}
                <x-btn id="main-buy-button" class="flex-1" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart" :disabled="$stockState === 'out'">
                    {{ $stockState === 'out' ? __('store.out_of_stock') : __('store.add_to_cart') }}
                </x-btn>
                <x-whatsapp-button :message="$whatsAppMessage" :label="$stockState === 'out' ? __('store.ask_availability') : __('store.order_via_whatsapp')" class="flex-1" />
            </div>

            {{-- 10. Shipping note (M45), quiet hairline row rather than a dark
                 bar: the design keeps this column free of heavy blocks. --}}
            <x-free-shipping-strip class="mt-4" quiet />

            {{-- 11. Delivery estimate --}}
            <p class="mt-3 flex items-center gap-2 text-[13px] text-muted">
                <x-icons.truck :size="18" aria-hidden="true" />
                {{ setting('delivery_estimate_text', 'التوصيل خلال 2–5 أيام عمل') }}
            </p>

            {{-- 12. Spec row (design: .specrow): the facts a buyer checks
                 first, in one hairline box. --}}
            <div class="mt-5 flex flex-wrap gap-x-8 gap-y-3 rounded-sm border border-wire px-4 py-3.5">
                @if($product->model_code)
                    <div class="flex flex-col gap-0.5">
                        <span class="text-[11px] font-semibold tracking-wide text-muted">{{ __('store.model_code') }}</span>
                        <b dir="ltr" class="text-[15px] font-extrabold tabular-nums text-ink">{{ $product->model_code }}</b>
                    </div>
                @endif
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-semibold tracking-wide text-muted">{{ __('store.price') }}</span>
                    <b class="text-[15px] font-extrabold tabular-nums text-ink">{{ \App\Support\Money::format($pricing['unit_price']) }}</b>
                </div>
                <div class="flex flex-col gap-0.5">
                    <span class="text-[11px] font-semibold tracking-wide text-muted">{{ __('store.unit') }}</span>
                    <b class="text-[15px] font-extrabold text-ink">{{ unit_label($product->unit_code) }}</b>
                </div>
            </div>
        </div>
    </div>

    {{-- 6. Technical attributes + descriptive specs. When the category has no
         structured attributes, the product's own specs ARE the table (hiding
         them behind an accordion would hide the only specs there are); the
         accordion only appears for the remainder beside a real table. --}}
    @if($technicalSpecs->isNotEmpty() || $extraSpecs->isNotEmpty())
        <section class="mt-10 border-t border-wire pt-6">
            <x-section-title :title="__('store.specifications')" />
            @php $visibleSpecs = $technicalSpecs->isNotEmpty() ? $technicalSpecs : $extraSpecs; @endphp
            <dl class="divide-y divide-wire">
                @foreach($visibleSpecs as $spec)
                    <div class="flex items-center justify-between gap-4 py-2.5">
                        <dt class="font-semibold text-muted">{{ $spec['label'] }}</dt>
                        <dd class="font-bold text-ink">{{ $spec['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            @if($technicalSpecs->isNotEmpty() && $extraSpecs->isNotEmpty())
                <details class="mt-4 border-t border-wire pt-3">
                    <summary class="flex min-h-11 cursor-pointer items-center justify-between gap-3 font-bold text-ink">
                        <span>{{ __('store.extra_specs') }}</span>
                        <span class="text-lg leading-none text-muted" aria-hidden="true">+</span>
                    </summary>
                    <dl class="mt-1 divide-y divide-wire">
                        @foreach($extraSpecs as $spec)
                            <div class="flex items-center justify-between gap-4 py-2.5">
                                <dt class="font-semibold text-muted">{{ $spec['label'] ?? '' }}</dt>
                                <dd class="font-bold text-ink">{{ $spec['value'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            @endif
        </section>
    @endif

    {{-- 7. Quantity tiers (M42) --}}
    @if($tiers->isNotEmpty())
        <section class="mt-10 border-t border-wire pt-6">
            <x-section-title :title="__('store.buy_more_save')" />
            <div class="overflow-x-auto">
                <table class="w-full min-w-[420px] text-start">
                    <thead>
                        <tr class="text-sm text-muted">
                            <th class="py-2 text-start font-semibold">{{ __('store.tier_min_qty') }}</th>
                            <th class="py-2 text-start font-semibold">{{ __('store.tier_discount') }}</th>
                            <th class="py-2 text-start font-semibold">{{ __('store.tier_unit_price') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tiers as $tier)
                            <tr class="{{ $tier['active'] ? 'bg-primary/15 font-bold' : '' }} border-t border-wire">
                                <td class="border-s-4 py-2.5 tabular-nums {{ $tier['active'] ? 'border-primary ps-2' : 'border-transparent' }}">
                                    {{ \App\Support\ProductDisplay::formatQuantity($tier['min_qty']) }} {{ unit_label($product->unit_code) }}
                                </td>
                                <td class="py-2.5 tabular-nums">{{ rtrim(rtrim($tier['discount_percent'], '0'), '.') }}%</td>
                                <td class="py-2.5 tabular-nums">{{ \App\Support\Money::format($tier['unit_price']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- 12. Description + why-us --}}
    @php
        // Descriptions come from the admin rich-text editor as HTML. They go
        // through the same allow-list sanitizer the policy pages use: it keeps
        // the formatting tags and strips scripts, event handlers and unsafe
        // URLs. Plain strip_tags() used to keep onclick="..." and style="..."
        // on every tag it allowed (audit, 21 Dec 2026). An empty <p></p> (the
        // editor default) still counts as no description at all.
        $safeDescription = trim(\App\Support\HtmlSanitizer::clean((string) $product->description));
        $safeDescription = trim(preg_replace('#<p>(\s|&nbsp;|<br\s*/?>)*</p>#u', '', $safeDescription));
    @endphp
    @if($safeDescription !== '')
        <section class="mt-10 border-t border-wire pt-6">
            <x-section-title :title="__('store.description')" />
            <div class="prose-store leading-[1.7] text-body">{!! $safeDescription !!}</div>
        </section>
    @endif

    <x-trust-block class="mt-10" />

    {{-- 14. Reviews: approved only --}}
    <section class="mt-10">
        <x-section-title :title="__('store.customer_reviews')" />
        @if($reviews->isEmpty())
            <p class="rounded-sm border border-wire p-5 text-muted">{{ __('store.no_reviews_yet') }}</p>
        @else
            <div class="grid gap-3 md:grid-cols-2">
                @foreach($reviews as $review)
                    <article class="rounded-sm border border-wire p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-ink">{{ $review->user?->name }}</span>
                            <x-rating-stars :rating="$review->rating" />
                        </div>
                        @if($review->is_verified_purchase)
                            <span class="mt-1 inline-block rounded-full bg-success/10 px-2 py-0.5 text-xs font-bold text-success">{{ __('store.verified_purchase') }}</span>
                        @endif
                        @if($review->comment)
                            <p class="mt-2 leading-[1.7] text-body">{{ $review->comment }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
        {{-- Review submission (Phase 7): auth only, pending moderation. --}}
        <livewire:review-form :product-id="$product->id" :key="'review-form-'.$product->id" />
    </section>

    {{-- 13. Related products --}}
    @if($related->isNotEmpty())
        <section class="mt-10">
            <x-section-title :title="__('store.related_products')" />
            <div class="ds-cards grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4 xl:gap-8">
                @foreach($related as $item)
                    <x-product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- 15. Mobile sticky buy bar (M44) --}}
    <div data-sticky-bar data-sticky-target="#main-buy-button"
         class="fixed inset-x-0 bottom-0 z-40 flex items-center gap-3 border-t border-wire bg-white px-4 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] lg:hidden">
        <span class="font-extrabold tabular-nums text-ink">{{ \App\Support\Money::format($pricing['unit_price']) }}</span>
        <x-btn class="flex-1" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart" :disabled="$stockState === 'out'">{{ $stockState === 'out' ? __('store.out_of_stock') : __('store.add_to_cart') }}</x-btn>
    </div>
</div>
