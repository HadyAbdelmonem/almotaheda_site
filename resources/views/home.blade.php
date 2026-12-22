@extends('layouts.app')

@section('content')
    @php $wa = \App\Support\StoreContact::whatsapp(); $phone = \App\Support\StoreContact::phone(); @endphp
    {{-- The hero reads the owner's banner list: one slide per banner,
         ten seconds each, the same travel as the rest of the page. With
         no banner at all it falls back to the fixed hero copy. --}}
    @if($heroBanners->isEmpty())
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
        </section>
    @endif

    {{-- Banner slider (roadmap 2.5): the admin's own hero banners, on the
         new surface. First slide eager, autoplay only at full motion with a
         pause control; the caption sits at the reading edge with a navy
         gradient so the photo stays the subject. --}}
    @if($heroBanners->isNotEmpty())
        <section data-hero class="ds-slider ds-slider--hero" @if($heroBanners->count() === 1) data-single @endif wire:ignore>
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
        {{-- Catalogue counts (design .stats): real numbers from the
             database, never typed in by hand. --}}
        @if(($stats['products'] ?? 0) > 0)
            <section class="ds-stats" aria-label="أرقام المتجر">
                <div class="ds-stats__in">
                    <div class="ds-stat"><b>{{ number_format($stats['products']) }}</b><span>صنف في الكتالوج</span></div>
                    <div class="ds-stat"><b>{{ number_format($stats['brands']) }}</b><span>ماركة</span></div>
                    <div class="ds-stat"><b>{{ number_format($stats['categories'] ?? 0) }}</b><span>أقسام</span></div>
                    <div class="ds-stat"><b>{{ number_format($stats['branches'] ?? 1) }}</b><span>فرع في القاهرة</span></div>
                </div>
            </section>
        @endif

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

        {{-- Brand strip: the supplied logos, scrolling by themselves, each
             fitted inside a fixed card (owner, 22 Dec 2026). MK's file has a
             white background baked in, so it sits on a white plate.
             Placed above the categories grid: the owner wants the brands near
             the top of the homepage, before the sections. --}}
        @php
            // The strip is the admin's own list: every active brand, in the
            // admin's order. A brand shows its uploaded logo; until one is
            // uploaded it keeps the logo file that ships with the site, and
            // a brand that has neither shows its name as a wordmark.
            $brandLogos = config('brand-logos', []);
            $stripBrands = $brands->values();
        @endphp
        @if($stripBrands->isNotEmpty())
            <section aria-label="{{ __('store.brands') }}">
                <x-section-title :title="__('store.brands_we_deal_with')"
                                 :href="route('brands.index')" :link-text="__('store.all_brands')" />
                <x-electric.wire orientation="h" :pulse="true" class="mb-1 opacity-70" />
                <div class="ds-brands__view">
                    <div class="ds-brands__track">
                        @foreach([0, 1] as $half)
                            {{-- Two identical halves: the track slides by exactly
                                 half its width, so the loop has no seam. --}}
                            <div class="ds-brands__half" @if($half === 1) aria-hidden="true" @endif>
                                @foreach($stripBrands as $brand)
                                    @php
                                        $files = $brandLogos[strtoupper(trim($brand->name))] ?? [];
                                        $uploaded = $brand->hasMedia('logo') ? $brand->getFirstMediaUrl('logo') : null;
                                        $logoUrl = $uploaded ?: (empty($files['light']) ? null : asset('img/brands/'.$files['light']));
                                        $darkUrl = (! $uploaded && ! empty($files['dark'])) ? asset('img/brands/'.$files['dark']) : null;
                                    @endphp
                                    <a href="{{ route('brands.show', $brand->slug) }}" wire:navigate
                                       class="ds-brand {{ strtoupper(trim($brand->name)) === 'MK' ? 'ds-brand--plate' : '' }} {{ $darkUrl ? 'ds-brand--swap' : '' }}"
                                       @if($half === 1) tabindex="-1" @endif>
                                        @if($logoUrl && $darkUrl)
                                            {{-- Two inks for two themes, painted as a background
                                                 so the browser only fetches the one on screen. --}}
                                            <span class="ds-brand__swap-img" role="img" aria-label="{{ $half === 0 ? $brand->name : '' }}"
                                                  style="--brand-logo-light: url('{{ $logoUrl }}'); --brand-logo-dark: url('{{ $darkUrl }}');"></span>
                                        @elseif($logoUrl)
                                            <img src="{{ $logoUrl }}" alt="{{ $half === 0 ? $brand->name : '' }}"
                                                 class="ds-brand__img" loading="lazy" decoding="async">
                                        @else
                                            <span class="ds-brand__word">{{ $brand->name }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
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

        {{-- One branch, full stock (design .net): where the showroom is,
             how the order is collected and how it is paid for. --}}
        <section class="ds-net" id="net" aria-label="فرع واحد، ومخزون كامل">
            <div class="ds-net__in">
                <p class="ds-net__lbl">الشبكة</p>
                <h2>فرع واحد، ومخزون كامل</h2>
                <p class="ds-net__sub">معرض الصفا في القاهرة، التجمع الخامس. تختار من الكتالوج، وتستلم من الفرع بعد تأكيد الطلب على واتساب.</p>
                <div class="ds-net__grid">
                    <div class="ds-net__card">
                        <i>الفرع</i>
                        <b>القاهرة، التجمع الخامس</b>
                        <span>محل الصفا — فرع واحد، والاستلام منه.</span>
                    </div>
                    <div class="ds-net__card">
                        <i>الاستلام</i>
                        <b>من الفرع</b>
                        <span>بعد تأكيد الطلب على واتساب <a class="ds-net__tel" href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a>.</span>
                    </div>
                    <div class="ds-net__card">
                        <i>الدفع</i>
                        <b>عند الاستلام أو تحويل فوري (إنستاباي / فودافون كاش)</b>
                        <span>السعر اللي في الكتالوج هو السعر اللي بتدفعه.</span>
                    </div>
                </div>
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
            <p class="ds-serve__line">معرض واحد في القاهرة — التجمع الخامس، بنوصل لـ٢٧ محافظة، وتقدر تستلم من الفرع.</p>
        </section>

        {{-- Browse the catalogue (design .catsec): three covers, one per
             section, each linking to its own page. --}}
        @if($categories->isNotEmpty())
            <section class="ds-catsec" aria-label="اتفرج على الكتالوج">
                <div class="ds-catsec__head">
                    <div>
                        <p class="ds-net__lbl">الكتالوج</p>
                        <h2 class="ds-catsec__h2">اتفرج على الكتالوج</h2>
                    </div>
                    <a class="ds-catsec__all" href="{{ route('products.index') }}" wire:navigate>كل الأصناف ›</a>
                </div>
                <div class="ds-covs">
                    @foreach($categories->take(3) as $category)
                        @php $covPhoto = $category->getFirstMediaUrl('image'); @endphp
                        <a class="ds-cov" href="{{ route('categories.show', $category->slug) }}" wire:navigate>
                            <div class="ds-cov__art">
                                @if($covPhoto)
                                    <img src="{{ $covPhoto }}" alt="" width="450" height="450" loading="lazy" decoding="async">
                                @else
                                    <x-placeholder-image :icon="$category->effectiveIcon()" :name="$category->name" :category="$category"
                                                         tone="neutral" class="h-2/3 w-2/3" />
                                @endif
                            </div>
                            <div class="ds-cov__in">
                                <h3>{{ $category->name }}</h3>
                                @if(filled($category->meta_description))
                                    <p>{{ $category->meta_description }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- One quote for the whole project (design .trade): the wholesale
             ask, with the request form and WhatsApp side by side. --}}
        <section class="ds-trade" id="trade" aria-label="عرض سعر واحد لمشروعك كله">
            <div class="ds-trade__in">
                <div>
                    <p class="ds-trade__lbl">جملة</p>
                    <h2>عرض سعر واحد لمشروعك كله</h2>
                    <p>ابعت المقايسة على واتساب، ونرد بعرض سعر مكتوب على الكميات.</p>
                    <ul class="ds-trade__list">
                        <li>أسعار جملة على الكميات</li>
                        <li>عرض سعر مكتوب للمشروع</li>
                        <li>الاستلام من الفرع في التجمع الخامس</li>
                    </ul>
                </div>
                <div class="ds-trade__cta">
                    <x-whatsapp-button :message="__('store.whatsapp_wholesale_message')" label="ابعت المقايسة" />
                    <a class="ds-btn ds-trade__link" href="{{ url('/wholesale') }}" wire:navigate style="background:transparent;border:1px solid rgba(255,255,255,.55);color:#fff">طلبات الجملة</a>
                </div>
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

    </div>
@endsection
