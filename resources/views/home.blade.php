@extends('layouts.app')

@section('content')
    @php
        $wa = preg_replace('/\D/', '', (string) setting('whatsapp_number', '201033808633'));
        $storeName = setting('store_name', __('store.name'));
        $tagline = setting('store_tagline', 'للأدوات الكهربائية');
        $heroPhoto = $heroBanners->first()?->image_desktop
            ? \App\Models\Banner::imageUrl($heroBanners->first()->image_desktop)
            : asset('img/bulbs.jpg');
    @endphp

    {{-- Hero: one photograph, one promise, two ways to act. --}}
    <section class="sf-hero">
        <div class="sf-shell">
            <div class="sf-hero__grid">
                <div>
                    <span class="sf-hero__eyebrow">
                        <x-icons.zap :size="15" />
                        كل احتياجاتك الكهربائية في مكان واحد
                    </span>
                    <h1 class="sf-hero__title">
                        {{ $storeName }}<br>
                        <em>{{ $tagline }}</em>
                    </h1>
                    <p class="sf-hero__lede">
                        أسلاك، لمبات، قواطع، أدوات وعدد — ماركات معروفة وأسعار واضحة.
                        اطلب أونلاين واستلم لحد باب البيت.
                    </p>
                    <div class="sf-hero__actions">
                        <a href="{{ url('/search') }}" wire:navigate class="sf-btn sf-btn--primary">تسوق دلوقتي</a>
                        @if($wa)
                            <a href="https://wa.me/{{ $wa }}" class="sf-btn sf-btn--ghost">اطلب على واتساب</a>
                        @endif
                    </div>
                    <div class="sf-hero__facts">
                        <div class="sf-hero__fact">
                            <strong>ماركات أصلية</strong>
                            <span>شنايدر · ABB · بوش · MK</span>
                        </div>
                        <div class="sf-hero__fact">
                            <strong>توصيل لكل المحافظات</strong>
                            <span>التكلفة بتتأكد قبل الشحن</span>
                        </div>
                        <div class="sf-hero__fact">
                            <strong>دفع عند الاستلام</strong>
                            <span>أو تحويل بنكي</span>
                        </div>
                    </div>
                </div>
                <div class="sf-hero__media">
                    <img src="{{ $heroPhoto }}" alt="{{ $storeName }}" width="1200" height="900" loading="eager" fetchpriority="high">
                    <span class="sf-hero__badge">
                        <x-icons.truck :size="16" />
                        شحن لكل المحافظات
                    </span>
                </div>
            </div>
        </div>
    </section>

    {{-- Banner slider: the owner's own launch and discount banners. --}}
    @if($heroBanners->isNotEmpty())
        <div class="sf-shell sf-section">
            <section data-hero wire:ignore aria-label="{{ __('store.promo') }}">
                <div class="swiper" data-hero-main dir="rtl">
                    <div class="swiper-wrapper">
                        @foreach($heroBanners as $i => $banner)
                            <div class="swiper-slide">
                                <a @if($banner->link_url) href="{{ $banner->link_url }}" @endif class="sf-banner">
                                    @if($banner->image_desktop)
                                        <img src="{{ \App\Models\Banner::imageUrl($banner->image_desktop) }}"
                                             alt="{{ $banner->title }}" width="1600" height="600"
                                             @if($i === 0) loading="eager" fetchpriority="high" @else loading="lazy" @endif>
                                    @else
                                        <x-placeholder-image :name="$banner->title" ratio="wide" class="absolute inset-0 h-full w-full" />
                                    @endif
                                    <span class="sf-banner__scrim"></span>
                                    <span class="sf-banner__content">
                                        <span class="sf-banner__title">{{ $banner->title }}</span>
                                        @if($banner->subtitle ?? null)
                                            <span class="sf-banner__text">{{ $banner->subtitle }}</span>
                                        @endif
                                        @if($banner->link_url)
                                            <span class="sf-banner__cta">{{ __('store.view_all') }}</span>
                                        @endif
                                    </span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-3 flex items-center justify-center gap-3">
                    <div data-hero-pagination class="swiper-pagination !static flex gap-1.5"></div>
                    <button type="button" data-hero-toggle data-state="paused"
                            data-label-play="{{ __('store.play_slides') }}" data-label-pause="{{ __('store.pause_slides') }}"
                            aria-label="{{ __('store.pause_slides') }}"
                            class="sf-icon-btn border border-line">
                        <span data-hero-toggle-icon aria-hidden="true">❚❚</span>
                    </button>
                </div>
            </section>
        </div>
    @endif

    {{-- Promises, in the order a buyer checks them. --}}
    <div class="sf-shell">
        <div class="sf-grid-tiles sf-stagger" data-reveal>
            @foreach([
                ['shield-check', 'ماركات معروفة', 'شنايدر · ABB · بوش · MK'],
                ['badge-check', 'منتجات أصلية', 'بضمان حسب المنتج'],
                ['truck', 'توصيل لكل المحافظات', 'التكلفة بتتأكد قبل الشحن'],
                ['receipt', 'دفع عند الاستلام', 'أو تحويل بنكي'],
            ] as [$cardIcon, $cardTitle, $cardText])
                <div class="sf-tile">
                    <span class="sf-tile__icon"><x-dynamic-component :component="'icons.'.$cardIcon" :size="22" /></span>
                    <div>
                        <div class="sf-tile__title">{{ $cardTitle }}</div>
                        <div class="sf-tile__text">{{ $cardText }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    @if($promoBanners->isNotEmpty())
        <div class="sf-shell sf-section">
            <section aria-label="{{ __('store.promo') }}">
                <div class="sf-grid-tiles">
                    @foreach($promoBanners as $banner)
                        <a @if($banner->link_url) href="{{ $banner->link_url }}" wire:navigate @endif class="sf-tile">
                            <span class="sf-tile__icon"><x-icons.zap :size="20" /></span>
                            <span class="sf-tile__title">{{ $banner->title }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    @endif

    @if($categories->isNotEmpty())
        <div class="sf-shell sf-section">
            <section aria-label="{{ __('store.all_categories') }}">
                <div class="sf-head">
                    <div>
                        <span class="sf-head__kicker">الأقسام</span>
                        <h2 class="sf-head__title">{{ __('store.shop_by_category') }}</h2>
                    </div>
                    <a href="{{ url('/search') }}" wire:navigate class="sf-head__link">{{ __('store.view_all') }}</a>
                </div>
                <div class="sf-grid-cats sf-stagger" data-reveal>
                    @foreach($categories as $category)
                        <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="sf-cat">
                            @if($category->effectiveIcon())
                                <span class="sf-cat__badge">
                                    <x-electric.tool-icon :name="$category->effectiveIcon()" animate="hover" :size="30" />
                                </span>
                            @endif
                            <span class="sf-cat__name">{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    @endif

    @if($brands->isNotEmpty())
        <div class="sf-shell sf-section">
            <section aria-label="{{ __('store.brands') }}">
                <div class="sf-head">
                    <div>
                        <span class="sf-head__kicker">وكلاء معتمدون</span>
                        <h2 class="sf-head__title">{{ __('store.brands') }}</h2>
                    </div>
                </div>
                <div class="swiper" data-brands-rail dir="rtl">
                    <div class="swiper-wrapper">
                        @foreach($brands as $brand)
                            <div class="swiper-slide">
                                <a href="{{ route('brands.show', $brand->slug) }}" wire:navigate class="sf-tile justify-center">
                                    @php $logo = $brand->getFirstMedia('logo'); @endphp
                                    @if($logo)
                                        <img src="{{ $logo->getUrl() }}" alt="{{ $brand->name }}" width="120" height="48" loading="lazy" class="max-h-12 object-contain">
                                    @else
                                        <span class="sf-tile__title">{{ $brand->name }}</span>
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
    @endif

    @if($bestSellers->isNotEmpty())
        <div class="sf-shell sf-section">
            <section aria-label="{{ __('store.best_sellers') }}">
                <div class="sf-head">
                    <div>
                        <span class="sf-head__kicker">الأكثر طلبًا</span>
                        <h2 class="sf-head__title">{{ __('store.best_sellers') }}</h2>
                    </div>
                    <a href="{{ url('/search') }}" wire:navigate class="sf-head__link">{{ __('store.view_all') }}</a>
                </div>
                <div class="sf-grid-products sf-stagger" data-reveal>
                    @foreach($bestSellers->take(5) as $product)
                        <div><x-product-card :product="$product" /></div>
                    @endforeach
                </div>
            </section>
        </div>
    @endif

    @if($newArrivals->isNotEmpty())
        <div class="sf-shell sf-section">
            <section aria-label="{{ __('store.new_arrivals') }}">
                <div class="sf-head">
                    <div>
                        <span class="sf-head__kicker">وصل حديثًا</span>
                        <h2 class="sf-head__title">{{ __('store.new_arrivals') }}</h2>
                    </div>
                    <a href="{{ url('/search') }}" wire:navigate class="sf-head__link">{{ __('store.view_all') }}</a>
                </div>
                <div class="sf-grid-products sf-stagger" data-reveal>
                    @foreach($newArrivals->take(5) as $product)
                        <div><x-product-card :product="$product" /></div>
                    @endforeach
                </div>
            </section>
        </div>
    @endif

    <div class="sf-shell sf-section">
        <x-trust-block />
    </div>

    {{-- Photo band: lighting, sold by a photograph. --}}
    <div class="sf-shell sf-section">
        <section class="sf-band" aria-label="عروض">
            <picture>
                <source srcset="{{ asset('img/bulbs.avif') }}" type="image/avif">
                <source srcset="{{ asset('img/bulbs.webp') }}" type="image/webp">
                <img src="{{ asset('img/bulbs.jpg') }}" alt="لمبات وإنارة" loading="lazy">
            </picture>
            <span class="sf-band__scrim"></span>
            <div class="sf-band__content">
                <h2 class="sf-band__title">إضاءة تفرّق في بيتك</h2>
                <p class="sf-band__text">لمبات LED موفرة، أباجورات وإنارة ديكور بأحسن الأسعار، مع توصيل لحد الباب.</p>
                <a href="{{ url('/search') }}" wire:navigate class="sf-btn sf-btn--primary mt-5">شوف العروض</a>
            </div>
        </section>
    </div>

    <div class="sf-shell sf-section">
        <section class="sf-panel sf-panel--ink" aria-label="{{ __('store.wholesale_title') }}">
            <div class="max-w-xl">
                <h2 class="sf-panel__title">{{ __('store.wholesale_banner_title') }}</h2>
                <p class="sf-panel__text">{{ __('store.wholesale_banner_text') }}</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <x-btn :href="url('/wholesale')">{{ __('store.send_request') }}</x-btn>
                    <x-whatsapp-button :message="__('store.whatsapp_wholesale_message')" :label="__('store.order_via_whatsapp')" />
                </div>
            </div>
        </section>
    </div>
@endsection
