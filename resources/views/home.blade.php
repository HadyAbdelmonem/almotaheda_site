@extends('layouts.app')

@section('content')
    @php $wa = preg_replace('/\D/','',(string) setting('whatsapp_number','201033808633')); @endphp
    <section class="ds-hero">
        <div class="ds-hero__bg" aria-hidden="true"></div>
        <div class="ds-hero__in">
            <div class="ds-hero__copy">
                <p class="ds-hero__eyebrow">الصفا · توريدات كهربائية</p>
                <h1>كهرباء تُبنى صح<br>من أول سلك</h1>
                <p class="ds-hero__lede">أسلاك وقواطع وإنارة وعدد — بالماركة والكود والمواصفة، من معرض واحد في القاهرة.</p>
                <div class="ds-hero__cta">
                    <a class="ds-hero__btn ds-hero__btn--gold" href="{{ url('/search') }}" wire:navigate>تصفح الكتالوج</a>
                    @if($wa)<a class="ds-hero__btn ds-hero__btn--line" href="https://wa.me/{{ $wa }}">اتكلم مع الفريق</a>@endif
                </div>
            </div>
        </div>
        @if($bestSellers->isNotEmpty())
            <aside class="ds-hero__panel">
                <span class="ds-hero__tag">مختارات الصفا</span>
                <div class="ds-hero__grid">
                    @foreach($bestSellers->take(4) as $pick)
                        @php $pickImg = \App\Support\ProductDisplay::primaryImageUrl($pick, 'thumb'); @endphp
                        <a href="{{ route('products.show', $pick->slug) }}" wire:navigate aria-label="{{ $pick->name }}">
                            @if($pickImg)
                                <img src="{{ $pickImg }}" alt="{{ $pick->name }}" width="160" height="160" loading="eager">
                            @else
                                <x-placeholder-image :product="$pick" tone="neutral" class="h-full w-full rounded-[10px]" />
                            @endif
                        </a>
                    @endforeach
                </div>
            </aside>
        @endif
    </section>
    @if(($stats['products'] ?? 0) > 0)
        <section class="ds-stats">
            <div class="ds-stats__in">
                <div class="ds-stat"><b dir="ltr">{{ number_format($stats['products']) }}</b><span>صنف في الكتالوج</span></div>
                <div class="ds-stat"><b dir="ltr">{{ number_format($stats['brands']) }}</b><span>ماركة</span></div>
                <div class="ds-stat"><b dir="ltr">{{ number_format($categories->count()) }}</b><span>قسم</span></div>
                <div class="ds-stat"><b dir="ltr">{{ number_format($stats['branches']) }}</b><span>فرع في القاهرة</span></div>
            </div>
        </section>
    @endif

    <div class="mx-auto max-w-7xl px-4 pt-5 md:px-6">
        {{-- Trust strip: real selling points, no invented numbers. --}}
        <div class="relative z-10 mt-6 grid grid-cols-2 gap-3 px-3 md:grid-cols-4 md:px-10" data-reveal>
            @foreach([
                ['shield-check', 'ماركات معروفة', 'شنايدر · ABB · بوش · MK'],
                ['badge-check', 'منتجات أصلية', 'بضمان حسب المنتج'],
                ['truck', 'توصيل لكل المحافظات', 'التكلفة بتتأكد قبل الشحن'],
                ['receipt', 'دفع عند الاستلام', 'أو تحويل بنكي'],
            ] as [$cardIcon, $cardTitle, $cardText])
                <div class="stat-card flex flex-col items-center gap-2 text-center">
                    <span class="stat-ico"><x-dynamic-component :component="'icons.'.$cardIcon" :size="22" /></span>
                    <div class="text-base font-extrabold leading-tight text-ink">{{ $cardTitle }}</div>
                    <div class="text-xs font-semibold leading-tight text-muted">{{ $cardText }}</div>
                </div>
            @endforeach
        </div>
    </div>
    {{-- Homepage (spec §6.5/§10.6). Sections appear in the fixed order
         and hide automatically when their data is empty. --}}

    {{-- M20 hero slider: first slide eager + fetchpriority high, never
         revealed; autoplay (10s) only at full motion with a pause/play
         control. On mobile the controls sit at the top corner so they
         never overlap the slide caption. --}}
    @if($heroBanners->isNotEmpty())
        <section data-hero class="mx-auto mt-10 max-w-7xl px-4 md:px-6" wire:ignore>
            <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-ink shadow-xl">
                {{-- M21 (Phase 9B): decorative circuit overlay, desktop
                     only, fades in after window load (home.js), purely
                     decorative and hidden from assistive tech. --}}
                <x-electric.circuit variant="banner" :pulses="2" data-hero-ambient
                                    class="pointer-events-none absolute inset-0 z-[5] hidden opacity-0 transition-opacity duration-700 md:block" />
                <div class="swiper" data-hero-main dir="rtl">
                    <div class="swiper-wrapper">
                        @foreach($heroBanners as $i => $banner)
                            <div class="swiper-slide">
                                <div class="relative flex aspect-[4/3] items-end overflow-hidden md:aspect-[16/6]">
                                    @if($banner->image_desktop)
                                        <img src="{{ \App\Models\Banner::imageUrl($banner->image_desktop) }}" alt="{{ $banner->title }}"
                                             width="1600" height="600"
                                             @if($i === 0) loading="eager" fetchpriority="high" @else loading="lazy" @endif
                                             class="absolute inset-0 h-full w-full object-cover">
                                    @else
                                        <x-placeholder-image :name="$banner->title" ratio="wide" class="absolute inset-0 h-full w-full" />
                                    @endif
                                    <div class="relative w-full bg-ink/70 p-5 md:p-8">
                                        <h2 class="text-2xl font-extrabold text-white md:text-4xl">{{ $banner->title }}</h2>
                                        @if($banner->link_url)
                                            <x-btn :href="$banner->link_url" class="mt-4">{{ __('store.view_all') }}</x-btn>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="absolute end-4 top-3 z-10 flex items-center gap-3 md:bottom-4 md:top-auto">
                    <div data-hero-pagination class="swiper-pagination !static flex gap-1.5"></div>
                    <button type="button" data-hero-toggle data-state="paused"
                            data-label-play="{{ __('store.play_slides') }}" data-label-pause="{{ __('store.pause_slides') }}"
                            aria-label="{{ __('store.pause_slides') }}"
                            class="flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-sm text-white">
                        <span data-hero-toggle-icon aria-hidden="true">❚❚</span>
                    </button>
                </div>
            </div>
        </section>
    @endif

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-10 md:px-6">
        {{-- Promo tiles (banners position=promo): 3 columns desktop,
             horizontal scroll-snap on mobile (M22). --}}
        @if($promoBanners->isNotEmpty())
            <section aria-label="{{ __('store.promo') }}">
                <div class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-2 md:grid md:grid-cols-3 md:overflow-visible" x-reveal.stagger>
                    @foreach($promoBanners as $banner)
                        <a @if($banner->link_url) href="{{ $banner->link_url }}" wire:navigate @endif
                           class="group relative block w-[78%] shrink-0 snap-start overflow-hidden rounded-xl bg-ink p-5 text-white motion-any:transition-transform motion-any:duration-200 hover:-translate-y-1 md:w-auto">
                            <x-electric.circuit variant="banner" :pulses="1" class="absolute inset-0 opacity-60" />
                            <span class="relative flex items-center gap-2 text-lg font-extrabold">
                                <x-icons.zap :size="20" class="text-primary" /> {{ $banner->title }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Category grid (roadmap 2.3): a photo tile per section, its name
             underneath, and the section's own description when the catalogue
             carries one. A section without an uploaded photo gets the neutral
             placeholder rather than a stock image we do not own. --}}
        @if($categories->isNotEmpty())
            <section aria-label="{{ __('store.all_categories') }}">
                <x-section-title :title="__('store.shop_by_category')"
                                 :href="url('/search')" :link-text="__('store.all_categories')" />
                <div class="ds-cats__grid" x-reveal.stagger>
                    @foreach($categories as $category)
                        @php $catPhoto = $category->getFirstMediaUrl('image'); @endphp
                        <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="ds-cat">
                            <span class="ds-cat__ph">
                                @if($catPhoto)
                                    <img src="{{ $catPhoto }}" alt="{{ $category->name }}" loading="lazy" decoding="async">
                                @else
                                    <x-placeholder-image :icon="$category->effectiveIcon()" :name="$category->name"
                                                         tone="neutral" class="h-full w-full" />
                                @endif
                            </span>
                            <span class="ds-cat__cap">
                                <h3>{{ $category->name }}</h3>
                                @if(filled($category->meta_description))
                                    <p>{{ $category->meta_description }}</p>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Brands rail (owner pass, 2026-11-23): Swiper with 5s autoplay
             at full motion only, looping when there are enough brands;
             manual swipe always works and autoplay resumes afterwards.
             M25 (Phase 9B): logos sit on a thin wire rail with a single
             pulse while visible (E01, ambient + x-live). --}}
        @if($brands->isNotEmpty())
            <section aria-label="{{ __('store.brands') }}">
                <x-section-title :title="__('store.brands_we_deal_with')"
                                 :href="route('brands.index')" :link-text="__('store.all_brands')" />
                <x-electric.wire orientation="h" :pulse="true" class="mb-1 opacity-70" />
                <div class="swiper" data-brands-rail dir="rtl">
                    <div class="swiper-wrapper">
                        @foreach($brands as $brand)
                            <div class="swiper-slide">
                                <a href="{{ route('brands.show', $brand->slug) }}" wire:navigate
                                   class="flex min-h-16 w-36 items-center justify-center rounded-xl bg-surface px-4 shadow-sm">
                                    @php $logo = $brand->getFirstMedia('logo'); @endphp
                                    @if($logo)
                                        <img src="{{ $logo->getUrl() }}" alt="{{ $brand->name }}" width="120" height="48" loading="lazy" class="max-h-12 object-contain md:grayscale md:hover:grayscale-0">
                                    @else
                                        <span class="font-extrabold text-ink">{{ $brand->name }}</span>
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Best sellers (owner fix, 2026-11-27): a plain grid identical
             to New Arrivals below — the owner found the carousel row
             misaligned/clipped next to the clean grid, so both product
             sections now share the exact same layout and card size. --}}
        @if($bestSellers->isNotEmpty())
            <section aria-label="{{ __('store.best_sellers') }}">
                <x-section-title :title="__('store.best_sellers')" />
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5" x-reveal.stagger>
                    @foreach($bestSellers->take(5) as $product)
                        <div><x-product-card :product="$product" /></div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- New arrivals grid. --}}
        @if($newArrivals->isNotEmpty())
            <section aria-label="{{ __('store.new_arrivals') }}">
                <x-section-title :title="__('store.new_arrivals')" />
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5" x-reveal.stagger>
                    @foreach($newArrivals->take(5) as $product)
                        <div><x-product-card :product="$product" /></div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Why us (settings-driven blocks) + wholesale banner (M27/M28). --}}
        <x-trust-block />

        <section class="band px-6 py-14 md:px-14 md:py-20" aria-label="عروض">
            <picture>
                <source srcset="{{ asset('img/bulbs.avif') }}" type="image/avif">
                <source srcset="{{ asset('img/bulbs.webp') }}" type="image/webp">
                <img src="{{ asset('img/bulbs.jpg') }}" alt="" class="band-img" data-parallax>
            </picture>
            <div class="max-w-xl" data-reveal>
                <h2 class="text-3xl font-extrabold md:text-5xl">إضاءة تفرّق في بيتك</h2>
                <p class="mt-3 text-lg leading-8 text-white/85">لمبات LED موفرة، أباجورات وإنارة ديكور بأحسن الأسعار، مع توصيل لحد الباب.</p>
                <a href="{{ url('/search') }}" wire:navigate class="btn-sheen relative mt-6 inline-flex min-h-12 items-center overflow-hidden rounded-xl bg-primary px-7 text-lg font-bold text-ink transition-transform hover:-translate-y-1">شوف العروض</a>
            </div>
        </section>

        <section class="relative overflow-hidden rounded-xl bg-ink p-6 text-white md:p-10" aria-label="{{ __('store.wholesale_title') }}">
            <x-electric.circuit variant="banner" :pulses="3" class="absolute inset-0 opacity-70" />
            <div class="relative max-w-xl">
                <h2 class="text-2xl font-extrabold">{{ __('store.wholesale_banner_title') }}</h2>
                <p class="mt-2 leading-8 text-white/80">{{ __('store.wholesale_banner_text') }}</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-btn :href="url('/wholesale')">{{ __('store.send_request') }}</x-btn>
                    <x-whatsapp-button :message="__('store.whatsapp_wholesale_message')" :label="__('store.order_via_whatsapp')" />
                </div>
            </div>
        </section>
    </div>
@endsection
