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
                    <a class="ds-hero__btn ds-hero__btn--gold" href="{{ route('products.index') }}" wire:navigate>تصفح الكتالوج</a>
                    @if($wa)<a class="ds-hero__btn ds-hero__btn--line" href="https://wa.me/{{ $wa }}">اتكلم مع الفريق</a>@endif
                </div>
            </div>
        </div>
        @if($bestSellers->isNotEmpty())
            <aside class="ds-hero__panel">
                <span class="ds-hero__tag">مختارات الصفا</span>
                <div class="ds-hero__grid">
                    {{-- Four picks, one per stand-in photo, so the panel reads as
                         four different products rather than four of the same. --}}
                    @php
                        $photo = fn ($p) => \App\Support\ProductDisplay::categoryPhotoUrl($p?->category);
                        // The panel reads as one set: light, plain-background product
                        // shots first, and four different ones. Pool is the products
                        // the page already has; no extra query.
                        $heroBanned = ['wall-socket.webp', 'multimeter.webp', 'bug-zapper.webp', 'industrial-fan.webp', 'exhaust-fan.webp', 'cutting-disc.webp'];
                        $heroPrefer = ['circuit-breaker.webp', 'socket-and-switch.webp', 'light-switch.webp', 'led-bulb.webp', 'led-ceiling-light.webp', 'distribution-board.webp', 'drill.webp'];
                        $heroRank = function ($p) use ($photo, $heroPrefer) {
                            $file = basename((string) $photo($p));
                            $i = array_search($file, $heroPrefer, true);

                            return $i === false ? 99 : $i;
                        };
                        $heroPool = $bestSellers->concat($newArrivals ?? collect())->unique('id')
                            ->filter(fn ($p) => $photo($p) !== null && ! in_array(basename($photo($p)), $heroBanned, true));
                        $heroPicks = $heroPool->sortBy($heroRank)->unique($photo)->take(4);
                        if ($heroPicks->count() < 4) {
                            // One query, only when the page's own products cannot
                            // fill the panel with four light shots.
                            $prefCats = collect(config('category-photos', []))
                                ->filter(fn ($file) => in_array($file, $heroPrefer, true))
                                ->keys()->all();
                            $extra = \App\Models\Product::query()
                                ->where('is_active', true)
                                ->whereHas('category', fn ($q) => $q->whereIn('name', $prefCats))
                                ->orderByDesc('id')
                                ->limit(60)
                                ->get()
                                ->filter(fn ($p) => $photo($p) !== null && ! in_array(basename($photo($p)), $heroBanned, true))
                                ->reject(fn ($p) => $heroPicks->contains('id', $p->id))
                                ->sortBy($heroRank)
                                ->unique($photo)
                                ->take(4 - $heroPicks->count());
                            $heroPicks = $heroPicks->concat($extra);
                        }
                    @endphp
                    @foreach($heroPicks as $pick)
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
                ['shield-check', 'ماركات معروفة', $brands->take(4)->pluck('name')->implode(' · ')],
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

    {{-- Banner slider (roadmap 2.5): the admin's own hero banners, on the
         new surface. First slide eager, autoplay only at full motion with a
         pause control; the caption sits at the reading edge with a navy
         gradient so the photo stays the subject. --}}
    @if($heroBanners->isNotEmpty())
        <section data-hero class="ds-slider" wire:ignore>
            <div class="swiper" data-hero-main dir="rtl">
                <div class="swiper-wrapper">
                    @foreach($heroBanners as $i => $banner)
                        <div class="swiper-slide">
                            <div class="ds-slider__slide {{ $banner->image_desktop ? '' : 'ds-slider__slide--plain' }}">
                                @if($banner->image_desktop)
                                    <img src="{{ \App\Models\Banner::imageUrl($banner->image_desktop) }}" alt="{{ $banner->title }}"
                                         width="1600" height="600"
                                         @if($i === 0) loading="eager" fetchpriority="high" @else loading="lazy" @endif
                                         class="ds-slider__img">
                                @endif
                                <div class="ds-slider__cap">
                                    <h2>{{ $banner->title }}</h2>
                                    @if($banner->link_url)
                                        <a class="ds-slider__btn" href="{{ $banner->link_url }}" wire:navigate>{{ __('store.view_all') }}</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="ds-slider__ctl">
                <div data-hero-pagination class="ds-slider__dots"></div>
                <button type="button" data-hero-toggle data-state="paused"
                        data-label-play="{{ __('store.play_slides') }}" data-label-pause="{{ __('store.pause_slides') }}"
                        aria-label="{{ __('store.pause_slides') }}" class="ds-slider__pause">
                    <span data-hero-toggle-icon aria-hidden="true">❚❚</span>
                </button>
            </div>
        </section>
    @endif

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-10 md:px-6">
        {{-- Promo tiles (banners position=promo, roadmap 2.5): three white
             cards on the new surface, horizontal scroll-snap on mobile. --}}
        @if($promoBanners->isNotEmpty())
            <section aria-label="{{ __('store.promo') }}">
                <div class="ds-promo" x-reveal.stagger>
                    @foreach($promoBanners as $banner)
                        <a @if($banner->link_url) href="{{ $banner->link_url }}" wire:navigate @endif class="ds-promo__tile">
                            <span class="ds-promo__kicker">{{ __('store.promo') }}</span>
                            <span class="ds-promo__title">{{ $banner->title }}</span>
                            @if($banner->link_url)
                                <span class="ds-promo__go">{{ __('store.view_all') }} <span aria-hidden="true">›</span></span>
                            @endif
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
                                 :href="route('products.index')" :link-text="__('store.all_categories')" />
                <div class="ds-cats__grid" x-reveal.stagger>
                    @foreach($categories as $category)
                        @php $catPhoto = $category->getFirstMediaUrl('image'); @endphp
                        <a href="{{ route('categories.show', $category->slug) }}" wire:navigate class="ds-cat">
                            <span class="ds-cat__ph">
                                @if($catPhoto)
                                    <img src="{{ $catPhoto }}" alt="{{ $category->name }}" loading="lazy" decoding="async">
                                @else
                                    <x-placeholder-image :icon="$category->effectiveIcon()" :name="$category->name" :category="$category"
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

        {{-- Brand strip: the supplied logos, scrolling by themselves, each
             sized by height with its width following. MK's file has a white
             background baked in, so it sits on a white plate. --}}
        @php
            $brandLogos = config('brand-logos', []);
            $stripBrands = $brands->filter(fn ($b) => isset($brandLogos[strtoupper(trim($b->name))]))->values();
        @endphp
        @if($stripBrands->isNotEmpty())
            <section aria-label="{{ __('store.brands') }}">
                <x-section-title :title="__('store.brands_we_deal_with')"
                                 :href="route('brands.index')" :link-text="__('store.all_brands')" />
                <x-electric.wire orientation="h" :pulse="true" class="mb-1 opacity-70" />
                <div class="ds-brands__view">
                    <div class="ds-brands__track">
                        @foreach([0, 1, 2, 3] as $pass)
                            @foreach($stripBrands as $brand)
                                @php $files = $brandLogos[strtoupper(trim($brand->name))]; @endphp
                                <a href="{{ route('brands.show', $brand->slug) }}" wire:navigate
                                   class="ds-brand {{ strtoupper(trim($brand->name)) === 'MK' ? 'ds-brand--plate' : '' }}"
                                   @if($pass > 1) aria-hidden="true" tabindex="-1" @endif>
                                    <img src="{{ asset('img/brands/'.$files['light']) }}" alt="{{ $pass === 0 ? $brand->name : '' }}"
                                         class="ds-brand__img" loading="eager" decoding="async">
                                    @if(! empty($files['dark']))
                                        <img src="{{ asset('img/brands/'.$files['dark']) }}" alt=""
                                             class="ds-brand__img ds-brand__img--dark" loading="eager" decoding="async">
                                    @endif
                                </a>
                            @endforeach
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
                {{-- Endless loop: two identical halves, the track shifts by
                     exactly half its width, so the seam never shows. --}}
                <div class="ds-pmarq">
                    <div class="ds-pmarq__track">
                        @foreach([0, 1] as $half)
                            <div class="ds-pmarq__half" @if($half === 1) inert @endif>
                                @foreach($bestSellers->take(10) as $product)
                                    <div class="ds-pmarq__item" wire:key="bs-{{ $half }}-{{ $product->id }}">
                                        <x-product-card :product="$product" />
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- New arrivals grid. --}}
        @if($newArrivals->isNotEmpty())
            <section aria-label="{{ __('store.new_arrivals') }}">
                <x-section-title :title="__('store.new_arrivals')" />
                <div class="ds-pmarq">
                    <div class="ds-pmarq__track">
                        @foreach([0, 1] as $half)
                            <div class="ds-pmarq__half" @if($half === 1) inert @endif>
                                @foreach($newArrivals->take(10) as $product)
                                    <div class="ds-pmarq__item" wire:key="na-{{ $half }}-{{ $product->id }}">
                                        <x-product-card :product="$product" />
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- Why us (settings-driven blocks) + wholesale banner (M27/M28). --}}
        <x-trust-block />

        <section class="ds-band" aria-label="عروض">
            <picture>
                <source srcset="{{ asset('img/bulbs.avif') }}" type="image/avif">
                <source srcset="{{ asset('img/bulbs.webp') }}" type="image/webp">
                <img src="{{ asset('img/bulbs.jpg') }}" alt="" class="ds-band__img" data-parallax>
            </picture>
            <div class="ds-band__in" data-reveal>
                <h2>إضاءة تفرّق في بيتك</h2>
                <p>لمبات LED موفرة، أباجورات وإنارة ديكور بأحسن الأسعار، مع توصيل لحد الباب.</p>
                <a href="{{ route('products.index') }}" wire:navigate class="ds-band__btn">شوف العروض</a>
            </div>
        </section>

        {{-- Who we sell to (roadmap 2.11). Two cards only: the shop's own
             copy names contractors, projects and electricians. It never
             mentions selling to shops or distributors, so that card does
             not exist here. --}}
        <section aria-label="لمين بنبيع">
            <x-section-title title="لمين بنبيع" :href="url('/wholesale')" link-text="طلبات الجملة" />
            <div class="ds-serve">
                <div class="ds-serve__card">
                    <h3>مقاولون ومشاريع</h3>
                    <p>أسعار خاصة للكميات والمشاريع، وفاتورة رسمية مع كل طلب.</p>
                </div>
                <div class="ds-serve__card">
                    <h3>كهربائيون</h3>
                    <p>ابعت طلبك وهنرد عليك بعرض سعر، ومتابعة على واتساب من أول الطلب لحد التسليم.</p>
                </div>
            </div>
            <p class="ds-serve__line">معرض واحد في القاهرة — التجمع الخامس، وبنوصل لكل محافظات مصر.</p>
        </section>

        {{-- Email signup (roadmap 2.10): the address only, with one line
             saying what it is for. --}}
        <section class="ds-signup" aria-label="النشرة البريدية">
            <div class="ds-signup__in">
                <div>
                    <h2>جديد الصفا على بريدك</h2>
                    <p>سيب إيميلك ونبعتلك لما ينزل صنف جديد أو عرض على ماركة من اللي بنوردها. مش أكتر من كده.</p>
                </div>
                <livewire:newsletter-signup />
            </div>
        </section>

        {{-- FAQ (roadmap 2.9): the questions from the shop's own FAQ page. --}}
        @if(!empty($faqs))
            <section aria-label="الأسئلة الشائعة">
                <x-section-title title="الأسئلة الشائعة" :href="url('/pages/faq')" link-text="كل الأسئلة" />
                <div class="ds-faq">
                    @foreach($faqs as $faq)
                        <details>
                            <summary>{{ $faq['question'] }}</summary>
                            <div class="ds-faq__a">{!! \App\Support\HtmlSanitizer::clean($faq['answer']) !!}</div>
                        </details>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="ds-wholesale" aria-label="{{ __('store.wholesale_title') }}">
            <x-electric.circuit variant="banner" :pulses="3" class="absolute inset-0 opacity-20" />
            <div class="ds-wholesale__in">
                <h2>{{ __('store.wholesale_banner_title') }}</h2>
                <p>{{ __('store.wholesale_banner_text') }}</p>
                <div class="ds-wholesale__cta">
                    <x-btn :href="url('/wholesale')">{{ __('store.send_request') }}</x-btn>
                    <x-whatsapp-button :message="__('store.whatsapp_wholesale_message')" :label="__('store.order_via_whatsapp')" />
                </div>
            </div>
        </section>
    </div>
@endsection
